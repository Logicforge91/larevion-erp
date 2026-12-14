<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Communication gap-fill: announcements with audience recipient preview,
 * message templates, composed messages with per-recipient deliveries,
 * scheduled dispatch and inbox read tracking replace generic
 * WorkspaceRecord JSON. communication.view pre-exists;
 * create/update/delete from 2026_12_13_132247 (school_admin/principal/hr).
 */
class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private User $parent;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Communication Test Tenant',
            'slug' => 'communication-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'comm-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'comm-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
        $this->parent = $this->userFor('parent', 'parent@example.test', 'Parent User');
        $this->student = $this->studentFor(1, 'Asha Verma');
        $this->studentFor(2, 'Bala Krishnan');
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

    private function studentFor(int $n, string $name, ?School $school = null): Student
    {
        [$first, $last] = explode(' ', $name, 2);

        return Student::forceCreate([
            'school_id' => ($school ?? $this->school)->id,
            'admission_number' => 'ADM-C'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    public function test_announcement_draft_publish_archive_lifecycle(): void
    {
        $announcement = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/announcements', [
                'title' => 'Holiday notice',
                'body' => 'School closes on Monday.',
                'audience' => 'all',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', Announcement::STATUS_DRAFT)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/announcements/{$announcement['id']}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', Announcement::STATUS_PUBLISHED)
            ->assertJsonPath('data.published_at', fn ($value): bool => $value !== null);

        // Cannot publish twice.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/announcements/{$announcement['id']}/publish")
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/announcements/{$announcement['id']}/archive")
            ->assertOk()
            ->assertJsonPath('data.status', Announcement::STATUS_ARCHIVED);

        // Archived announcements cannot be edited.
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/communication/announcements/{$announcement['id']}", [
                'title' => 'Changed title',
            ])
            ->assertUnprocessable();
    }

    public function test_recipient_preview_counts_by_audience(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/communication/recipient-preview?audience=all')
            ->assertOk()
            ->assertJsonPath('data.students', 2)
            ->assertJsonPath('data.parents', 1)
            ->assertJsonPath('data.staff', 2)
            ->assertJsonPath('data.teachers', 1)
            ->assertJsonPath('data.total', 5);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/communication/recipient-preview?audience=teachers')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/communication/recipient-preview?audience=students')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_template_create_update_and_inactive_cannot_be_used(): void
    {
        $template = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/templates', [
                'name' => 'Fee reminder',
                'channel' => 'sms',
                'subject' => 'Fee due',
                'body' => 'Please pay fees by Friday.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/templates', [
                'name' => 'Fee reminder',
                'body' => 'Duplicate name body.',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/communication/templates/{$template['id']}", [
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'message_template_id' => $template['id'],
                'subject' => 'Fee due',
                'body' => 'Please pay fees by Friday.',
                'audience' => 'parents',
            ])
            ->assertUnprocessable();
    }

    public function test_send_message_generates_per_recipient_deliveries_and_inbox_read_flow(): void
    {
        $message = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'subject' => 'Staff briefing',
                'body' => 'Assembly moves to 8:30 tomorrow.',
                'channel' => 'in_app',
                'audience' => 'staff',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', CommunicationMessage::STATUS_DRAFT)
            ->json('data');

        $sent = $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/send")
            ->assertOk()
            ->assertJsonPath('data.status', CommunicationMessage::STATUS_SENT)
            ->assertJsonPath('data.recipient_count', 2)
            ->json('data');

        $this->assertSame(2, MessageDelivery::query()->where('communication_message_id', $message['id'])->count());
        $this->assertSame(2, MessageDelivery::query()->where('communication_message_id', $message['id'])->where('status', MessageDelivery::STATUS_SENT)->count());

        // Cannot send twice.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/send")
            ->assertUnprocessable();

        // Teacher inbox contains their delivery; marking read works once.
        $inbox = $this->actingAs($this->teacher)
            ->getJson('/api/v1/communication/inbox')
            ->assertOk()
            ->json('data.data');
        $this->assertCount(1, $inbox);
        $deliveryId = $inbox[0]['id'];

        $this->actingAs($this->teacher)
            ->postJson("/api/v1/communication/deliveries/{$deliveryId}/read")
            ->assertOk()
            ->assertJsonPath('data.status', MessageDelivery::STATUS_READ)
            ->assertJsonPath('data.read_at', fn ($value): bool => $value !== null);

        $this->actingAs($this->teacher)
            ->postJson("/api/v1/communication/deliveries/{$deliveryId}/read")
            ->assertUnprocessable();
    }

    public function test_email_delivery_without_address_is_recorded_failed(): void
    {
        $message = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'subject' => 'Student report cards',
                'body' => 'Report cards are ready.',
                'channel' => 'email',
                'audience' => 'students',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/send")
            ->assertOk()
            ->assertJsonPath('data.status', CommunicationMessage::STATUS_SENT)
            ->assertJsonPath('data.recipient_count', 2);

        $this->assertSame(2, MessageDelivery::query()->where('communication_message_id', $message['id'])->where('status', MessageDelivery::STATUS_FAILED)->count());
        $this->assertSame('Student email is not available.', MessageDelivery::query()->where('communication_message_id', $message['id'])->firstOrFail()->failure_reason);
    }

    public function test_scheduled_message_dispatch_and_cancel(): void
    {
        $message = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'subject' => 'Exam schedule',
                'body' => 'Exams begin next week.',
                'channel' => 'in_app',
                'audience' => 'teachers',
            ])
            ->assertCreated()
            ->json('data');

        // Past scheduling is rejected.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/schedule", [
                'scheduled_at' => now()->subHour()->toDateTimeString(),
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/schedule", [
                'scheduled_at' => now()->addHour()->toDateTimeString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.status', CommunicationMessage::STATUS_SCHEDULED);

        // Not due yet: dispatch sends nothing.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages/dispatch-due')
            ->assertOk()
            ->assertJsonPath('data.dispatched', 0);

        // Force the schedule into the past, then dispatch.
        CommunicationMessage::query()->whereKey($message['id'])->update(['scheduled_at' => now()->subMinute()]);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages/dispatch-due')
            ->assertOk()
            ->assertJsonPath('data.dispatched', 1);

        $this->assertSame(CommunicationMessage::STATUS_SENT, CommunicationMessage::query()->whereKey($message['id'])->firstOrFail()->status);
        $this->assertSame(1, MessageDelivery::query()->where('communication_message_id', $message['id'])->count());

        $second = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'subject' => 'Cancelled notice',
                'body' => 'Never mind.',
                'audience' => 'staff',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$second['id']}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', CommunicationMessage::STATUS_CANCELLED);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$second['id']}/send")
            ->assertUnprocessable();
    }

    public function test_cross_school_template_is_rejected(): void
    {
        $otherTemplate = MessageTemplate::forceCreate([
            'school_id' => $this->otherSchool->id,
            'name' => 'Other school template',
            'channel' => 'in_app',
            'body' => 'Other body.',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'message_template_id' => $otherTemplate->id,
                'subject' => 'Cross',
                'body' => 'Cross body.',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/communication/templates/{$otherTemplate->id}", [
                'name' => 'Hijacked',
            ])
            ->assertNotFound();
    }

    public function test_teacher_cannot_create_announcements(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/communication/announcements', [
                'title' => 'Nope notice',
                'body' => 'Nope.',
            ])
            ->assertForbidden();
    }

    public function test_communication_screens_render_real_data_and_generic_records_are_closed(): void
    {
        Announcement::forceCreate([
            'school_id' => $this->school->id,
            'title' => 'Sports day notice',
            'body' => 'Sports day on Friday.',
            'audience' => 'all',
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
            'created_by' => $this->admin->id,
        ]);
        MessageTemplate::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Welcome template',
            'channel' => 'email',
            'subject' => 'Welcome',
            'body' => 'Welcome to school.',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'communication', 'screen' => 'announcements']))
            ->assertOk()
            ->assertSee('Sports day notice')
            ->assertSee(route('school-admin.communication.announcements.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'communication', 'screen' => 'templates']))
            ->assertOk()
            ->assertSee('Welcome template');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'communication', 'screen' => 'announcements']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_deliveries(): void
    {
        Announcement::forceCreate([
            'school_id' => $this->school->id,
            'title' => 'Live notice',
            'body' => 'Live body.',
            'audience' => 'all',
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $message = $this->actingAs($this->admin)
            ->postJson('/api/v1/communication/messages', [
                'subject' => 'Dashboard check',
                'body' => 'Checking counts.',
                'channel' => 'in_app',
                'audience' => 'teachers',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/communication/messages/{$message['id']}/send")
            ->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/api/v1/communication/dashboard')
            ->assertOk()
            ->assertJsonPath('data.announcements_published', 1)
            ->assertJsonPath('data.messages_sent', 1)
            ->assertJsonPath('data.deliveries_sent', 1);
    }
}
