<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\Timetable;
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

    /** @return array{tenant: Tenant, school: School, user: User} */
    private function createSchoolAdmin(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Attendance and timetable test',
            'slug' => 'attendance-timetable-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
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
