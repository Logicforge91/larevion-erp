<?php

namespace Tests\Feature;

use App\Application\Shared\Kernel\CommandBus;
use App\Application\Shared\Kernel\QueryBus;
use App\Application\Support\Commands\AddSupportTicketReplyCommand;
use App\Application\Support\Commands\AssignSupportTicketCommand;
use App\Application\Support\Commands\CreateSupportTicketCommand;
use App\Application\Support\Commands\ResolveSupportTicketCommand;
use App\Application\Support\Queries\GetSupportTicketQuery;
use App\Application\Support\Queries\ListSupportTicketsQuery;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Support\ValueObjects\TicketCategory;
use App\Domain\Support\ValueObjects\TicketPriority;
use App\Models\School;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupportModuleTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;

    private School $school;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Support Module Tenant',
            'slug' => 'support-module-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'support-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = User::forceCreate([
            'name' => 'School Admin',
            'email' => 'support-admin@example.test',
            'password' => 'password',
            'role' => 'school_admin',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->teacher = User::forceCreate([
            'name' => 'Meena Teacher',
            'email' => 'support-teacher@example.test',
            'password' => 'password',
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
    }

    private function createTicketViaDomain(): void
    {
        app(CommandBus::class)->dispatch(new CreateSupportTicketCommand(
            tenantId: (string) $this->tenant->id,
            schoolId: (string) $this->school->id,
            requesterId: (string) $this->teacher->id,
            assigneeId: null,
            subject: 'Cannot sign in to staff portal',
            description: 'SSO login fails with a server error.',
            category: new TicketCategory(TicketCategory::TECHNICAL),
            priority: new TicketPriority(TicketPriority::HIGH),
            metadata: [],
        ));
    }

    public function test_ticket_lifecycle_via_command_bus(): void
    {
        $this->createTicketViaDomain();

        $this->assertDatabaseHas('support_tickets', [
            'subject' => 'Cannot sign in to staff portal',
            'status' => 'open',
            'school_id' => $this->school->id,
            'tenant_id' => $this->tenant->id,
        ]);

        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertNotEmpty($ticket->ticket_number);

        $dto = app(QueryBus::class)->ask(new GetSupportTicketQuery(
            ticketId: (string) $ticket->id,
            tenantId: (string) $this->tenant->id,
        ));
        $this->assertSame('Cannot sign in to staff portal', $dto->subject);
        $this->assertSame('open', $dto->status);
        $this->assertSame((string) $ticket->id, $dto->id);

        app(CommandBus::class)->dispatch(new AssignSupportTicketCommand(
            ticketId: (string) $ticket->id,
            tenantId: (string) $this->tenant->id,
            assigneeId: (string) $this->admin->id,
        ));
        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'assignee_id' => $this->admin->id,
            'status' => 'in_progress',
        ]);

        app(CommandBus::class)->dispatch(new AddSupportTicketReplyCommand(
            ticketId: (string) $ticket->id,
            tenantId: (string) $this->tenant->id,
            authorId: (string) $this->admin->id,
            body: 'We are investigating the SSO outage.',
            isInternal: false,
        ));
        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'author_id' => $this->admin->id,
            'body' => 'We are investigating the SSO outage.',
        ]);
        $this->assertNotNull(SupportTicket::query()->findOrFail($ticket->id)->last_reply_at);

        app(CommandBus::class)->dispatch(new ResolveSupportTicketCommand(
            ticketId: (string) $ticket->id,
            tenantId: (string) $this->tenant->id,
            resolutionNotes: 'Reset SSO credentials for both accounts.',
        ));
        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'resolved',
            'resolution_notes' => 'Reset SSO credentials for both accounts.',
        ]);
        $this->assertNotNull(SupportTicket::query()->findOrFail($ticket->id)->resolved_at);

        $open = app(QueryBus::class)->ask(new ListSupportTicketsQuery(
            tenantId: (string) $this->tenant->id,
            openOnly: true,
        ));
        $this->assertCount(0, $open);

        $all = app(QueryBus::class)->ask(new ListSupportTicketsQuery(
            tenantId: (string) $this->tenant->id,
        ));
        $this->assertCount(1, $all);
        $this->assertSame('resolved', $all[0]->status);
    }

    public function test_cross_tenant_access_is_rejected(): void
    {
        $this->createTicketViaDomain();
        $ticket = SupportTicket::query()->firstOrFail();

        $otherTenant = Tenant::create([
            'name' => 'Other Tenant',
            'slug' => 'support-other-tenant',
            'status' => 'active',
        ]);

        $this->expectException(\DomainException::class);

        app(QueryBus::class)->ask(new GetSupportTicketQuery(
            ticketId: (string) $ticket->id,
            tenantId: (string) $otherTenant->id,
        ));
    }

    public function test_reply_on_unknown_ticket_throws_not_found(): void
    {
        $this->expectException(EntityNotFoundException::class);

        app(CommandBus::class)->dispatch(new AddSupportTicketReplyCommand(
            ticketId: '999999',
            tenantId: (string) $this->tenant->id,
            authorId: (string) $this->admin->id,
            body: 'Anyone there?',
            isInternal: false,
        ));
    }
}
