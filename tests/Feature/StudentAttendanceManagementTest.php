<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\AttendancePolicy;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\StudentAbsenceNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentAttendanceManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_class_teacher_can_submit_p_a_l_attendance_and_notify_guardian_after_submission(): void
    {
        Notification::fake();
        $fixture = $this->createFixture();

        $response = $this->actingAs($fixture['teacher'])->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2027-01-04',
            'class_name' => 'Class 5',
            'section' => 'A',
            'period' => 'full-day',
            'records' => [
                ['student_id' => $fixture['students'][0]->id, 'status' => 'P'],
                ['student_id' => $fixture['students'][1]->id, 'status' => 'A'],
                ['student_id' => $fixture['students'][2]->id, 'status' => 'L'],
            ],
        ])->assertCreated();

        Notification::assertNothingSent();
        $sessionId = $response->json('data.session.id');

        $this->assertDatabaseHas('student_attendance', ['student_id' => $fixture['students'][0]->id, 'status' => 'PRESENT']);
        $this->assertDatabaseHas('student_attendance', ['student_id' => $fixture['students'][1]->id, 'status' => 'ABSENT']);
        $this->assertDatabaseHas('student_attendance', ['student_id' => $fixture['students'][2]->id, 'status' => 'ON_LEAVE']);

        $this->actingAs($fixture['admin'])
            ->getJson('/api/v1/attendance/dashboard?date=2027-01-04')
            ->assertOk()
            ->assertJsonPath('data.records', 0);

        $this->actingAs($fixture['teacher'])
            ->postJson('/api/v1/attendance/sessions/'.$sessionId.'/submit')
            ->assertOk()
            ->assertJsonPath('data.workflow_status', 'submitted');

        Notification::assertSentOnDemandTimes(StudentAbsenceNotification::class, 1);
        $this->assertDatabaseHas('attendance_notification_logs', [
            'school_id' => $fixture['school']->id,
            'recipient' => 'parent@example.test',
            'status' => 'queued',
        ]);

        $this->actingAs($fixture['admin'])
            ->getJson('/api/v1/attendance/dashboard?date=2027-01-04')
            ->assertOk()
            ->assertJsonPath('data.present', 1)
            ->assertJsonPath('data.absent', 1)
            ->assertJsonPath('data.leave', 1);
    }

    public function test_submitting_a_session_twice_does_not_duplicate_absence_notifications(): void
    {
        Notification::fake();
        $fixture = $this->createFixture();

        $sessionId = $this->actingAs($fixture['teacher'])->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2027-01-04',
            'class_name' => 'Class 5',
            'section' => 'A',
            'records' => [['student_id' => $fixture['students'][1]->id, 'status' => 'A']],
        ])->json('data.session.id');

        $this->actingAs($fixture['teacher'])->postJson('/api/v1/attendance/sessions/'.$sessionId.'/submit')->assertOk();
        $this->actingAs($fixture['teacher'])->postJson('/api/v1/attendance/sessions/'.$sessionId.'/submit')->assertUnprocessable();

        Notification::assertSentOnDemandTimes(StudentAbsenceNotification::class, 1);
        $this->assertDatabaseCount('attendance_notification_logs', 1);
    }

    public function test_teacher_cannot_submit_another_teachers_attendance_session(): void
    {
        $fixture = $this->createFixture();
        $otherTeacher = $this->createMember($fixture['tenant'], $fixture['school'], 'teacher');

        $sessionId = $this->actingAs($fixture['admin'])->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2027-01-04',
            'class_name' => 'Class 5',
            'section' => 'A',
            'period' => 'full-day',
            'records' => [['student_id' => $fixture['students'][0]->id, 'status' => 'P']],
        ])->json('data.session.id');

        $this->actingAs($otherTeacher)
            ->postJson('/api/v1/attendance/sessions/'.$sessionId.'/submit')
            ->assertForbidden();
    }

    /**
     * @return array{tenant: Tenant, school: School, admin: User, teacher: User, students: array<int, Student>}
     */
    private function createFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Student attendance tenant',
            'slug' => 'student-attendance-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $plan->features()->updateOrCreate(['feature' => 'attendance'], ['enabled' => true]);
        Subscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);
        $admin = $this->createMember($tenant, $school, 'school_admin');
        $teacher = $this->createMember($tenant, $school, 'teacher');
        $year = AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        $class = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Class 5',
            'code' => 'C5',
            'is_active' => true,
        ]);
        $section = AcademicSection::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'name' => 'A',
            'class_teacher_id' => $teacher->id,
        ]);
        $subject = Subject::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'code' => 'MAT',
            'name' => 'Mathematics',
            'is_active' => true,
        ]);
        SubjectAllocation::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'periods_per_week' => 5,
        ]);
        AttendancePolicy::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'working_days' => [1, 2, 3, 4, 5],
            'holidays' => [],
        ]);
        $students = collect(range(1, 3))->map(fn (int $number): Student => Student::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'admission_number' => 'STU-00'.$number,
            'first_name' => 'Student',
            'last_name' => '00'.$number,
            'class_name' => 'Class 5',
            'section' => 'A',
            'status' => 'active',
        ]))->all();
        $guardian = Guardian::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Parent One',
            'email' => 'parent@example.test',
        ]);
        StudentGuardian::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'student_id' => $students[1]->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'parent',
            'authorized_for_portal' => true,
            'receives_academic_notices' => true,
        ]);

        return compact('tenant', 'school', 'admin', 'teacher', 'section', 'students');
    }

    private function createMember(Tenant $tenant, School $school, string $role): User
    {
        $user = User::factory()->create(['school_id' => $school->id, 'role' => $role]);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }
}
