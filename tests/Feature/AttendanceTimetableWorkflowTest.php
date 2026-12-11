<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicYear;
use App\Models\AttendancePolicy;
use App\Models\Period;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TeacherSubstitution;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\TimetableService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceTimetableWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_bulk_attendance_updates_the_existing_student_session_record(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $student = Student::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'admission_number' => 'ST-001',
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'class_name' => 'Grade 8',
            'section' => 'A',
            'status' => 'active',
        ]);
        $payload = [
            'date' => '2027-01-04',
            'class_name' => 'Grade 8',
            'section' => 'A',
            'period' => 'full-day',
            'records' => [['student_id' => $student->id, 'status' => 'PRESENT']],
        ];

        $this->actingAs($admin)->postJson('/api/v1/attendance/students/bulk', $payload)->assertCreated();
        $this->actingAs($admin)->postJson('/api/v1/attendance/students/bulk', $payload)->assertCreated();

        $this->assertDatabaseCount('attendance_sessions', 1);
        $this->assertDatabaseCount('student_attendance', 1);
        $this->assertDatabaseHas('student_attendance', ['student_id' => $student->id, 'status' => 'PRESENT']);
    }

    public function test_timetable_conflicts_are_rejected_before_publication(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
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
            'name' => 'Grade 8',
            'code' => 'G8',
            'is_active' => true,
        ]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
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
            'periods_per_week' => 1,
        ]);
        $period = Period::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'period_number' => 1,
            'starts_at' => '08:00',
            'ends_at' => '09:00',
            'is_active' => true,
            'is_break' => false,
        ]);
        $timetable = Timetable::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 8 draft',
            'status' => 'draft',
        ]);
        app(TenantContext::class)->set($tenant);

        try {
            $this->expectException(ValidationException::class);
            app(TimetableService::class)->replaceEntries($timetable, [
                [
                    'academic_class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'period_id' => $period->id,
                    'day_of_week' => 1,
                ],
                [
                    'academic_class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'period_id' => $period->id,
                    'day_of_week' => 1,
                ],
            ], $admin);
        } finally {
            app(TenantContext::class)->clear();
        }
    }

    public function test_school_admin_can_select_a_teacher_and_see_configured_working_days(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher A']);
        $year = $this->createAcademicYear($school);
        $class = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5',
            'code' => 'G5',
            'is_active' => true,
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
            'periods_per_week' => 1,
        ]);
        $period = Period::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'period_number' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'is_active' => true,
            'is_break' => false,
        ]);
        $timetable = Timetable::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5 published timetable',
            'status' => 'published',
            'published_at' => now(),
        ]);
        TimetableEntry::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'timetable_id' => $timetable->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'period_id' => $period->id,
            'day_of_week' => 6,
            'entry_type' => 'lesson',
        ]);
        AttendancePolicy::withoutGlobalScopes()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'working_days' => [1, 2, 3, 4, 5, 6],
            'holidays' => [],
        ]);

        $response = $this->actingAs($admin)->get(route('school-admin.timetable.teacher'));

        $response
            ->assertOk()
            ->assertSee('name="teacher_id"', false)
            ->assertSee('value="'.$teacher->id.'" selected', false)
            ->assertSee('Mathematics')
            ->assertSee('>Sat</strong>', false)
            ->assertDontSee('>Sun</strong>', false);
    }

    public function test_substitute_assignment_rejects_an_existing_substitution_in_an_overlapping_period(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $year = $this->createAcademicYear($school);
        $class = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5',
            'code' => 'G5',
            'is_active' => true,
        ]);
        $subject = Subject::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'code' => 'MAT',
            'name' => 'Mathematics',
            'is_active' => true,
        ]);
        $originalTeacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $otherTeacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $substituteTeacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $firstPeriod = Period::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'period_number' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'is_active' => true,
            'is_break' => false,
        ]);
        $overlappingPeriod = Period::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Period 2',
            'period_number' => 2,
            'starts_at' => '09:30',
            'ends_at' => '10:30',
            'is_active' => true,
            'is_break' => false,
        ]);
        $timetable = Timetable::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5 published timetable',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $targetEntry = TimetableEntry::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'timetable_id' => $timetable->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $originalTeacher->id,
            'period_id' => $firstPeriod->id,
            'day_of_week' => 1,
            'entry_type' => 'lesson',
        ]);
        $otherEntry = TimetableEntry::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'timetable_id' => $timetable->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $otherTeacher->id,
            'period_id' => $overlappingPeriod->id,
            'day_of_week' => 1,
            'entry_type' => 'lesson',
        ]);
        TeacherSubstitution::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'timetable_entry_id' => $otherEntry->id,
            'original_teacher_id' => $otherTeacher->id,
            'substitute_teacher_id' => $substituteTeacher->id,
            'substitution_date' => '2027-01-04',
            'status' => 'assigned',
            'assigned_by' => $admin->id,
        ]);

        $this->actingAs($admin)->postJson('/api/v1/teacher-substitutions', [
            'timetable_entry_id' => $targetEntry->id,
            'substitute_teacher_id' => $substituteTeacher->id,
            'substitution_date' => '2027-01-04',
        ])->assertConflict();

        $this->assertDatabaseCount('teacher_substitutions', 1);
    }

    public function test_substitute_assignment_rejects_an_academic_holiday(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $year = $this->createAcademicYear($school);
        $class = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5',
            'code' => 'G5',
            'is_active' => true,
        ]);
        $subject = Subject::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'code' => 'MAT',
            'name' => 'Mathematics',
            'is_active' => true,
        ]);
        $originalTeacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $substituteTeacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $period = Period::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'period_number' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'is_active' => true,
            'is_break' => false,
        ]);
        $timetable = Timetable::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 5 published timetable',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $entry = TimetableEntry::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'timetable_id' => $timetable->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $originalTeacher->id,
            'period_id' => $period->id,
            'day_of_week' => 1,
            'entry_type' => 'lesson',
        ]);
        AcademicHoliday::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Founders Day',
            'starts_on' => '2027-01-04',
            'ends_on' => '2027-01-04',
            'type' => 'holiday',
        ]);

        $this->actingAs($admin)->postJson('/api/v1/teacher-substitutions', [
            'timetable_entry_id' => $entry->id,
            'substitute_teacher_id' => $substituteTeacher->id,
            'substitution_date' => '2027-01-04',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('teacher_substitutions', 0);
    }

    private function createAcademicYear(School $school): AcademicYear
    {
        return AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
            'status' => 'open',
        ]);
    }

    /** @return array{tenant: Tenant, school: School, user: User} */
    private function createSchoolAdmin(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Attendance and timetable test',
            'slug' => 'attendance-timetable-'.Str::lower(Str::random(10)),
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
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        return compact('tenant', 'school', 'user');
    }
}
