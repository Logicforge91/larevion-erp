<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\StudentAbsenceNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_student_attendance_is_idempotent_and_notifies_guardian_for_absence(): void
    {
        Notification::fake();
        [$tenant, $school, $user] = $this->createWorkspace();
        $student = $school->students()->create([
            'admission_number' => 'ST-001',
            'first_name' => 'Asha',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'guardian_email' => 'parent@example.test',
        ]);
        $payload = [
            'date' => '2026-12-07',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'period' => 'full-day',
            'records' => [['student_id' => $student->id, 'status' => 'ABSENT']],
        ];

        $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', $payload)->assertCreated();
        $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', $payload)->assertCreated();

        $this->assertDatabaseCount('attendance_sessions', 1);
        $this->assertDatabaseCount('student_attendance', 1);
        $this->assertDatabaseHas('student_attendance', ['tenant_id' => $tenant->id, 'student_id' => $student->id, 'status' => 'ABSENT']);
        $this->assertDatabaseCount('attendance_notification_logs', 1);
        Notification::assertSentOnDemand(StudentAbsenceNotification::class);
    }

    public function test_summary_uses_working_days_and_excludes_approved_leave(): void
    {
        [$tenant, $school, $user] = $this->createWorkspace();
        $student = $school->students()->create(['admission_number' => 'ST-002', 'first_name' => 'Mira', 'class_name' => 'Grade 5', 'section' => 'A']);
        DB::table('attendance_policies')->insert([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'working_days' => json_encode([1, 2]),
            'holidays' => json_encode([]),
            'late_counts_as_present' => true,
            'half_day_credit' => 0.5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('leave_applications')->insert([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $student->id,
            'starts_on' => '2026-12-08',
            'ends_on' => '2026-12-08',
            'leave_type' => 'personal',
            'reason' => 'Family appointment',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2026-12-07',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'records' => [['student_id' => $student->id, 'status' => 'PRESENT']],
        ])->assertCreated();

        $this->actingAs($user)->getJson('/api/v1/attendance/students/'.$student->id.'/summary?from=2026-12-07&to=2026-12-08')
            ->assertOk()
            ->assertJsonPath('data.working_days', 2)
            ->assertJsonPath('data.approved_leave_days', 1)
            ->assertJsonPath('data.eligible_days', 1)
            ->assertJsonPath('data.percentage', 100);
    }

    public function test_database_enforces_student_attendance_uniqueness(): void
    {
        [$tenant, $school, $user] = $this->createWorkspace();
        $student = $school->students()->create(['admission_number' => 'ST-004', 'first_name' => 'Ravi', 'class_name' => 'Grade 5', 'section' => 'A']);
        $response = $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2026-12-07',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'records' => [['student_id' => $student->id, 'status' => 'PRESENT']],
        ])->assertCreated();
        $sessionId = $response->json('data.session.id');

        $this->expectException(QueryException::class);
        DB::table('student_attendance')->insert([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $student->id,
            'attendance_session_id' => $sessionId,
            'status' => 'ABSENT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_student_attendance_summary_does_not_cross_tenant_boundaries(): void
    {
        [, $school, $user] = $this->createWorkspace();
        [, $otherSchool] = $this->createWorkspace();
        $student = $otherSchool->students()->create(['admission_number' => 'ST-005', 'first_name' => 'Tara', 'class_name' => 'Grade 5', 'section' => 'A']);

        $this->actingAs($user)->getJson('/api/v1/attendance/students/'.$student->id.'/summary?from=2026-12-07&to=2026-12-08')->assertNotFound();
    }

    public function test_locked_session_rejects_further_bulk_attendance(): void
    {
        [$tenant, $school, $user] = $this->createWorkspace();
        $student = $school->students()->create(['admission_number' => 'ST-003', 'first_name' => 'Nila', 'class_name' => 'Grade 5', 'section' => 'A']);
        $response = $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2026-12-07',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'records' => [['student_id' => $student->id, 'status' => 'PRESENT']],
        ])->assertCreated();
        $sessionId = $response->json('data.session.id');

        $this->actingAs($user)->postJson('/api/v1/attendance/sessions/'.$sessionId.'/submit')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/attendance/sessions/'.$sessionId.'/approve')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/attendance/sessions/'.$sessionId.'/lock')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2026-12-07',
            'class_name' => 'Grade 5',
            'section' => 'A',
            'records' => [['student_id' => $student->id, 'status' => 'ABSENT']],
        ])->assertUnprocessable();
        $this->assertDatabaseHas('student_attendance', ['student_id' => $student->id, 'status' => 'PRESENT']);
    }

    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Attendance Workspace', 'slug' => 'attendance-'.fake()->unique()->slug(), 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Attendance School', 'slug' => 'attendance-'.fake()->unique()->slug(), 'status' => 'active']);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_admin', 'status' => 'active']);
        DB::table('subscriptions')->insert([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => DB::table('subscription_plans')->where('code', 'starter')->value('id'),
            'billing_interval' => 'monthly',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$tenant, $school, $user];
    }
}
