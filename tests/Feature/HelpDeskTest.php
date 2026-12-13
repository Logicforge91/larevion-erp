<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Help desk gap-fill on the platform SupportTicket: school-scoped tickets
 * with per-school numbers, assignment, status lifecycle with resolution
 * notes, threaded replies (internal notes included) and file attachments
 * replace generic WorkspaceRecord JSON. help-desk.view pre-exists;
 * create/update/delete from 2026_12_13_162300 (school_admin/principal).
 */
class HelpDeskTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Help Desk Test Tenant',
            'slug' => 'helpdesk-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hd-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hd-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
    }

    private function userFor(string $role, string $email, string $name, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function createTicket(array $overrides = []): array
    {
        return $this->actingAs($this->admin)
            ->postJson('/api/v1/help-desk/tickets', array_merge([
                'subject' => 'Login issue for staff portal',
                'description' => 'Two teachers cannot sign in since this morning.',
                'category' => 'it',
                'priority' => 'high',
                'requester_id' => $this->teacher->id,
            ], $overrides))
            ->assertCreated()
            ->json('data');
    }

    public function test_ticket_creation_numbers_sequentially_and_scopes_to_school(): void
    {
        $first = $this->createTicket();
        $second = $this->createTicket(['subject' => 'Bus route question']);

        $this->assertSame('TKT-'.now()->year.'-0001', $first['ticket_number']);
        $this->assertSame('TKT-'.now()->year.'-0002', $second['ticket_number']);
        $this->assertSame(SupportTicket::STATUS_OPEN, $first['status']);
        $this->assertSame($this->school->id, $first['school_id']);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/help-desk/tickets?status=open')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->actingAs($this->admin)
            ->getJson('/api/v1/help-desk/tickets?priority=low')
            ->assertOk()
            ->assertJsonCount(0, 'data.data');

        $this->actingAs($this->admin)
            ->getJson("/api/v1/help-desk/tickets/{$first['id']}")
            ->assertOk()
            ->assertJsonPath('data.subject', 'Login issue for staff portal')
            ->assertJsonPath('data.requester.name', 'Meena Teacher');
    }

    public function test_ticket_lifecycle_resolution_requires_notes_and_reopen_rules(): void
    {
        $ticket = $this->createTicket();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/assign", ['assignee_id' => $this->teacher->id])
            ->assertOk()
            ->assertJsonPath('data.assignee_id', $this->teacher->id);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/help-desk/tickets/{$ticket['id']}", ['priority' => 'urgent', 'subject' => 'Urgent: staff cannot log in'])
            ->assertOk()
            ->assertJsonPath('data.priority', 'urgent');

        // Resolving requires notes.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", ['status' => SupportTicket::STATUS_RESOLVED])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", ['status' => SupportTicket::STATUS_IN_PROGRESS])
            ->assertOk()
            ->assertJsonPath('data.status', SupportTicket::STATUS_IN_PROGRESS);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", [
                'status' => SupportTicket::STATUS_RESOLVED,
                'resolution_notes' => 'Reset SSO credentials for both accounts.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', SupportTicket::STATUS_RESOLVED)
            ->assertJsonPath('data.resolved_at', fn ($value) => $value !== null);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", ['status' => SupportTicket::STATUS_CLOSED])
            ->assertOk()
            ->assertJsonPath('data.closed_at', fn ($value) => $value !== null);

        // Closed tickets are immutable until reopened.
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/help-desk/tickets/{$ticket['id']}", ['subject' => 'Changed'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies", ['body' => 'Anyone there?'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", ['status' => SupportTicket::STATUS_OPEN])
            ->assertOk()
            ->assertJsonPath('data.status', SupportTicket::STATUS_OPEN)
            ->assertJsonPath('data.closed_at', null)
            ->assertJsonPath('data.resolved_at', null);
    }

    public function test_replies_thread_internal_notes_and_reopen_resolved_tickets(): void
    {
        $ticket = $this->createTicket();

        $reply = $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies", [
                'body' => 'We are investigating the SSO outage.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_internal', false)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies", [
                'body' => 'Escalated to platform team internally.',
                'is_internal' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_internal', true);

        $this->actingAs($this->admin)
            ->getJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies")
            ->assertOk()
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.data.0.id', $reply['id']);

        $fresh = SupportTicket::query()->whereKey($ticket['id'])->firstOrFail();
        $this->assertNotNull($fresh->last_reply_at);

        // A reply on a resolved ticket moves it back to in progress.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/status", [
                'status' => SupportTicket::STATUS_RESOLVED,
                'resolution_notes' => 'Fixed.',
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies", ['body' => 'Still seeing the error.'])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->getJson("/api/v1/help-desk/tickets/{$ticket['id']}")
            ->assertOk()
            ->assertJsonPath('data.status', SupportTicket::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.resolved_at', null);
    }

    public function test_attachment_upload_storage_and_wrong_ticket_reply_rejected(): void
    {
        Storage::fake('public');
        $ticket = $this->createTicket();
        $other = $this->createTicket(['subject' => 'Other ticket']);

        $otherReply = SupportTicketReply::forceCreate([
            'support_ticket_id' => $other['id'],
            'author_id' => $this->admin->id,
            'body' => 'Reply on the other ticket',
        ]);

        $this->actingAs($this->admin)
            ->post("/api/v1/help-desk/tickets/{$ticket['id']}/attachments", [
                'file' => UploadedFile::fake()->create('screenshot.png', 120, 'image/png'),
                'support_ticket_reply_id' => $otherReply->id,
            ])
            ->assertUnprocessable();

        $attachment = $this->actingAs($this->admin)
            ->post("/api/v1/help-desk/tickets/{$ticket['id']}/attachments", [
                'file' => UploadedFile::fake()->create('error-log.txt', 64, 'text/plain'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.file_name', 'error-log.txt')
            ->json('data');

        Storage::disk('public')->assertExists($attachment['file_path']);
        $this->assertSame($ticket['id'], $attachment['support_ticket_id']);

        $this->actingAs($this->admin)
            ->getJson("/api/v1/help-desk/tickets/{$ticket['id']}/attachments")
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }

    public function test_delete_ticket_removes_replies_and_stored_files(): void
    {
        Storage::fake('public');
        $ticket = $this->createTicket();

        $attachment = $this->actingAs($this->admin)
            ->post("/api/v1/help-desk/tickets/{$ticket['id']}/attachments", [
                'file' => UploadedFile::fake()->create('notes.txt', 32, 'text/plain'),
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/replies", ['body' => 'A reply'])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/help-desk/tickets/{$ticket['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        Storage::disk('public')->assertMissing($attachment['file_path']);
        $this->assertSame(0, SupportTicketReply::query()->count());
        $this->assertSame(0, SupportTicketAttachment::query()->count());
    }

    public function test_cross_school_ticket_and_users_are_rejected(): void
    {
        $otherUser = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);
        $ticket = $this->createTicket();

        $otherTicket = SupportTicket::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->otherSchool->id,
            'ticket_number' => 'TKT-'.now()->year.'-0001',
            'requester_id' => $otherUser->id,
            'subject' => 'Other school ticket',
            'description' => 'Not yours',
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/help-desk/tickets/{$otherTicket->id}", ['subject' => 'Hijacked'])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/help-desk/tickets', [
                'subject' => 'Cross requester',
                'description' => 'Nope',
                'requester_id' => $otherUser->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$ticket['id']}/assign", ['assignee_id' => $otherUser->id])
            ->assertUnprocessable();
    }

    public function test_teacher_cannot_create_tickets(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/help-desk/tickets', [
                'subject' => 'Nope',
                'description' => 'Nope',
            ])
            ->assertForbidden();
    }

    public function test_help_desk_screens_render_real_data_and_generic_records_are_closed(): void
    {
        $ticket = SupportTicket::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'ticket_number' => 'TKT-'.now()->year.'-0007',
            'requester_id' => $this->teacher->id,
            'assignee_id' => $this->admin->id,
            'subject' => 'Printer on third floor is jammed',
            'description' => 'Paper jam near tray two.',
            'category' => 'facilities',
            'priority' => 'normal',
            'status' => SupportTicket::STATUS_IN_PROGRESS,
            'resolution_notes' => 'Cleared jam and ordered service visit.',
            'resolved_at' => now(),
        ]);
        SupportTicketReply::forceCreate([
            'support_ticket_id' => $ticket->id,
            'author_id' => $this->admin->id,
            'body' => 'Technician dispatched to the third floor.',
        ]);
        SupportTicketAttachment::forceCreate([
            'support_ticket_id' => $ticket->id,
            'uploaded_by' => $this->teacher->id,
            'file_name' => 'printer-photo.jpg',
            'file_path' => 'ticket-attachments/'.$ticket->id.'/printer-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 2048,
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'help-desk', 'screen' => 'tickets']))
            ->assertOk()
            ->assertSee('Printer on third floor is jammed')
            ->assertSee('TKT-'.now()->year.'-0007');

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'help-desk', 'screen' => 'create-ticket']))
            ->assertOk()
            ->assertSee(route('school-admin.help-desk.tickets.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'help-desk', 'screen' => 'replies']))
            ->assertOk()
            ->assertSee('Technician dispatched to the third floor.');

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'help-desk', 'screen' => 'attachments']))
            ->assertOk()
            ->assertSee('printer-photo.jpg');

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'help-desk', 'screen' => 'resolution']))
            ->assertOk()
            ->assertSee('Cleared jam and ordered service visit.');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'help-desk', 'screen' => 'tickets']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_open_urgent_unassigned_and_replies(): void
    {
        $urgent = $this->createTicket(['priority' => 'urgent']);
        $this->createTicket(['subject' => 'Second ticket', 'priority' => 'low', 'assignee_id' => $this->teacher->id]);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$urgent['id']}/replies", ['body' => 'On it.'])
            ->assertCreated();

        $resolved = $this->createTicket(['subject' => 'Third ticket']);
        $this->actingAs($this->admin)
            ->postJson("/api/v1/help-desk/tickets/{$resolved['id']}/status", [
                'status' => SupportTicket::STATUS_RESOLVED,
                'resolution_notes' => 'Done.',
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/api/v1/help-desk/dashboard')
            ->assertOk()
            ->assertJsonPath('data.tickets_total', 3)
            ->assertJsonPath('data.tickets_open', 2)
            ->assertJsonPath('data.tickets_urgent_open', 1)
            ->assertJsonPath('data.tickets_unassigned', 1)
            ->assertJsonPath('data.tickets_resolved_today', 1)
            ->assertJsonPath('data.replies_total', 1);
    }
}
