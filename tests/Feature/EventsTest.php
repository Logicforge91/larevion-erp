<?php

namespace Tests\Feature;

use App\Models\AcademicHoliday;
use App\Models\EventParticipant;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Events gap-fill: school events with publish/cancel/complete lifecycle,
 * participant registration + status/attendance marking, and the holidays
 * calendar on AcademicHoliday replace generic WorkspaceRecord JSON.
 * events.view pre-exists; create/update/delete from 2026_12_13_134409
 * (school_admin/principal).
 */
class EventsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Events Test Tenant',
            'slug' => 'events-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'ev-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'ev-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
        $this->student = $this->studentFor(1, 'Asha Verma');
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
            'admission_number' => 'ADM-E'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    private function createEvent(array $overrides = []): array
    {
        return $this->actingAs($this->admin)
            ->postJson('/api/v1/events/events', array_merge([
                'title' => 'Annual Sports Day',
                'category' => 'sports',
                'event_date' => now()->addWeek()->toDateString(),
                'location' => 'Main Ground',
                'organizer_user_id' => $this->teacher->id,
            ], $overrides))
            ->assertCreated()
            ->json('data');
    }

    public function test_event_lifecycle_draft_publish_complete_and_cancel_rules(): void
    {
        $event = $this->createEvent();
        $this->assertSame(SchoolEvent::STATUS_DRAFT, $event['status']);

        // Draft cannot be completed directly.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/complete")
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', SchoolEvent::STATUS_PUBLISHED);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/events/events/{$event['id']}", ['location' => 'Indoor Hall'])
            ->assertOk()
            ->assertJsonPath('data.location', 'Indoor Hall');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', SchoolEvent::STATUS_COMPLETED);

        $second = $this->createEvent(['title' => 'Cancelled Fair']);
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$second['id']}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', SchoolEvent::STATUS_CANCELLED);

        // Cancelled events cannot be updated or take participants.
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/events/events/{$second['id']}", ['title' => 'Revived'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$second['id']}/participants", [
                'participant_type' => 'student', 'student_id' => $this->student->id,
            ])
            ->assertUnprocessable();
    }

    public function test_event_time_range_validation(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/events/events', [
                'title' => 'Bad timing',
                'event_date' => now()->addDay()->toDateString(),
                'starts_at' => now()->addDay()->setTime(11, 0)->toDateTimeString(),
                'ends_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            ])
            ->assertUnprocessable();
    }

    public function test_participant_registration_duplicates_and_attendance_flow(): void
    {
        $event = $this->createEvent();

        $participant = $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'student',
                'student_id' => $this->student->id,
                'role' => 'performer',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', EventParticipant::STATUS_INVITED)
            ->json('data');

        // Duplicate registration rejected.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'student',
                'student_id' => $this->student->id,
            ])
            ->assertUnprocessable();

        // Invited cannot be marked attended directly.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/attendance", ['present' => true])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/status", [
                'status' => EventParticipant::STATUS_CONFIRMED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', EventParticipant::STATUS_CONFIRMED);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/attendance", ['present' => true])
            ->assertOk()
            ->assertJsonPath('data.status', EventParticipant::STATUS_ATTENDED);

        // Attendance correction is allowed.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/attendance", ['present' => false])
            ->assertOk()
            ->assertJsonPath('data.status', EventParticipant::STATUS_ABSENT);

        // Staff participants work too.
        $staff = $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'user',
                'user_id' => $this->teacher->id,
                'role' => 'organizer',
            ])
            ->assertCreated()
            ->assertJsonPath('data.participant_type', 'user')
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$staff['id']}/status", [
                'status' => EventParticipant::STATUS_CANCELLED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', EventParticipant::STATUS_CANCELLED);

        // Cancelled frees the slot for re-registration.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'user',
                'user_id' => $this->teacher->id,
                'role' => 'speaker',
            ])
            ->assertCreated();
    }

    public function test_holiday_crud_and_date_validation(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/events/holidays', [
                'name' => 'Bad range',
                'starts_on' => '2026-05-10',
                'ends_on' => '2026-05-09',
            ])
            ->assertUnprocessable();

        $holiday = $this->actingAs($this->admin)
            ->postJson('/api/v1/events/holidays', [
                'name' => 'Spring Break',
                'starts_on' => now()->addMonth()->toDateString(),
                'ends_on' => now()->addMonth()->addDays(4)->toDateString(),
                'type' => 'break',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Spring Break')
            ->json('data');

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/events/holidays/{$holiday['id']}", [
                'name' => 'Spring Break Extended',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Spring Break Extended');

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/events/holidays/{$holiday['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertSame(0, AcademicHoliday::query()->whereKey($holiday['id'])->count());
    }

    public function test_cross_school_participant_and_organizer_rejected(): void
    {
        $otherStudent = $this->studentFor(9, 'Other Student', $this->otherSchool);
        $otherUser = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);
        $event = $this->createEvent();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'student', 'student_id' => $otherStudent->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/events/events', [
                'title' => 'Cross organizer',
                'event_date' => now()->addDay()->toDateString(),
                'organizer_user_id' => $otherUser->id,
            ])
            ->assertUnprocessable();

        $otherEvent = SchoolEvent::forceCreate([
            'school_id' => $this->otherSchool->id,
            'title' => 'Other Event',
            'category' => 'academic',
            'event_date' => now()->addDay()->toDateString(),
            'status' => SchoolEvent::STATUS_DRAFT,
        ]);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/events/events/{$otherEvent->id}", ['title' => 'Hijacked'])
            ->assertNotFound();
    }

    public function test_teacher_cannot_create_events(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/events/events', [
                'title' => 'Nope Event',
                'event_date' => now()->addDay()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_events_screens_render_real_data_and_generic_records_are_closed(): void
    {
        SchoolEvent::forceCreate([
            'school_id' => $this->school->id,
            'title' => 'Science Exhibition',
            'category' => 'academic',
            'event_date' => now()->addWeek()->toDateString(),
            'status' => SchoolEvent::STATUS_PUBLISHED,
        ]);
        AcademicHoliday::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Founders Day',
            'starts_on' => now()->addDays(3)->toDateString(),
            'ends_on' => now()->addDays(3)->toDateString(),
            'type' => 'holiday',
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'events', 'screen' => 'create-event']))
            ->assertOk()
            ->assertSee('Science Exhibition')
            ->assertSee(route('school-admin.events.events.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'events', 'screen' => 'calendar']))
            ->assertOk()
            ->assertSee('Founders Day')
            ->assertSee('Science Exhibition');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'events', 'screen' => 'create-event']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_upcoming_events_and_attendance_rate(): void
    {
        $event = $this->createEvent();
        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/publish")
            ->assertOk();

        $participant = $this->actingAs($this->admin)
            ->postJson("/api/v1/events/events/{$event['id']}/participants", [
                'participant_type' => 'student', 'student_id' => $this->student->id,
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/status", [
                'status' => EventParticipant::STATUS_CONFIRMED,
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/events/participants/{$participant['id']}/attendance", ['present' => true])
            ->assertOk();

        AcademicHoliday::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Upcoming Holiday',
            'starts_on' => now()->addDays(5)->toDateString(),
            'ends_on' => now()->addDays(5)->toDateString(),
            'type' => 'holiday',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/events/dashboard')
            ->assertOk()
            ->assertJsonPath('data.events_upcoming', 1)
            ->assertJsonPath('data.participants_total', 1)
            ->assertJsonPath('data.holidays_upcoming', 1)
            ->assertJsonPath('data.attendance_rate', 100);
    }
}
