<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_school_admin_can_create_a_teacher_and_assign_subjects_and_class_responsibilities(): void
    {
        $workspace = $this->createWorkspace();

        $teacher = $this->actingAs($workspace['admin'])->postJson('/api/v1/teachers', [
            'name' => 'Teacher A',
            'email' => 'teacher-a-'.$workspace['school']->id.'@example.test',
            'password' => 'TeacherPassword123',
            'password_confirmation' => 'TeacherPassword123',
            'employee_number' => 'EMP-001',
            'designation' => 'Mathematics Teacher',
            'employment_type' => 'full_time',
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('teacher_profiles', [
            'teacher_id' => $teacher['id'],
            'school_id' => $workspace['school']->id,
            'employee_number' => 'EMP-001',
        ]);

        $this->actingAs($workspace['admin'])->postJson('/api/v1/teacher-assignments', [
            'academic_class_id' => $workspace['classFive']->id,
            'subject_id' => $workspace['mathematics']->id,
            'teacher_id' => $teacher['id'],
            'periods_per_week' => 5,
        ])->assertCreated();

        foreach ([$workspace['sectionFiveA']->id, $workspace['sectionFiveB']->id] as $sectionId) {
            $this->actingAs($workspace['admin'])->postJson('/api/v1/teacher-assignments', [
                'academic_class_id' => $workspace['classFive']->id,
                'academic_section_id' => $sectionId,
                'teacher_id' => $teacher['id'],
            ])->assertCreated();
        }

        $classes = $this->actingAs($workspace['admin'])
            ->getJson('/api/v1/teacher/classes?teacher_id='.$teacher['id'])
            ->assertOk()
            ->json('data.classes');

        $this->assertCount(1, $classes);
        $this->assertSame('Class 5', $classes[0]['name']);
        $this->assertSame(['A', 'B'], collect($classes[0]['sections'])->pluck('name')->sort()->values()->all());
        $this->assertSame('Mathematics', $classes[0]['subjects'][0]['name']);
    }

    public function test_teacher_operations_require_the_assigned_class_and_subject(): void
    {
        $workspace = $this->createWorkspace();
        $mathTeacher = $workspace['mathTeacher'];
        $studentSix = $workspace['studentSix'];

        $this->actingAs($mathTeacher)->postJson('/api/v1/lesson-plans', [
            'academic_year_id' => $workspace['academicYear']->id,
            'academic_class_id' => $workspace['classSix']->id,
            'subject_id' => $workspace['science']->id,
            'title' => 'Unauthorised science lesson',
            'plan_date' => '2027-01-12',
        ])->assertForbidden();

        $this->actingAs($mathTeacher)->postJson('/api/v1/assignments', [
            'academic_year_id' => $workspace['academicYear']->id,
            'academic_class_id' => $workspace['classSix']->id,
            'academic_section_id' => $workspace['sectionSixB']->id,
            'subject_id' => $workspace['science']->id,
            'title' => 'Unauthorised science homework',
            'due_at' => '2027-02-01 10:00:00',
        ])->assertForbidden();

        $this->actingAs($mathTeacher)->post('/api/v1/study-materials', [
            'academic_year_id' => $workspace['academicYear']->id,
            'academic_class_id' => $workspace['classSix']->id,
            'academic_section_id' => $workspace['sectionSixB']->id,
            'subject_id' => $workspace['science']->id,
            'title' => 'Unauthorised science material',
            'file' => UploadedFile::fake()->create('science.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        $this->actingAs($mathTeacher)->postJson('/api/v1/attendance/students/bulk', [
            'date' => '2027-01-12',
            'class_name' => 'Class 6',
            'section' => 'B',
            'subject_id' => $workspace['science']->id,
            'records' => [['student_id' => $studentSix->id, 'status' => 'PRESENT']],
        ])->assertForbidden();

        $exam = $this->actingAs($workspace['admin'])->postJson('/api/v1/exams', [
            'academic_year_id' => $workspace['academicYear']->id,
            'name' => 'Class 6 science test',
            'code' => 'SCI-6-TEST',
            'starts_on' => '2027-01-15',
            'ends_on' => '2027-01-15',
            'subjects' => [[
                'subject_id' => $workspace['science']->id,
                'academic_class_id' => $workspace['classSix']->id,
                'academic_section_id' => $workspace['sectionSixB']->id,
                'maximum_marks' => 100,
                'minimum_marks' => 40,
            ]],
        ])->assertCreated()->json('data');
        $examSubject = $exam['subjects'][0];
        $assessment = $examSubject['assessments'][0];

        $this->actingAs($mathTeacher)->postJson('/api/v1/exams/'.$exam['id'].'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject['id'],
                'exam_assessment_id' => $assessment['id'],
                'student_id' => $studentSix->id,
                'marks' => 85,
                'status' => 'entered',
            ]],
        ])->assertForbidden();

        $this->actingAs($mathTeacher)->postJson('/api/v1/lesson-plans', [
            'academic_year_id' => $workspace['academicYear']->id,
            'academic_class_id' => $workspace['classFive']->id,
            'academic_section_id' => $workspace['sectionFiveA']->id,
            'subject_id' => $workspace['mathematics']->id,
            'title' => 'Authorised mathematics lesson',
            'plan_date' => '2027-01-12',
        ])->assertCreated();

        $this->actingAs($mathTeacher)->postJson('/api/v1/attendance/leaves', [
            'employee_id' => $mathTeacher->id,
            'starts_on' => '2027-01-20',
            'ends_on' => '2027-01-21',
            'leave_type' => 'personal',
            'reason' => 'Personal leave',
        ])->assertCreated();
    }

    /**
     * @return array{tenant: Tenant, school: School, academicYear: AcademicYear, classFive: AcademicClass, classSix: AcademicClass, sectionFiveA: AcademicSection, sectionFiveB: AcademicSection, sectionSixB: AcademicSection, mathematics: Subject, science: Subject, studentFive: Student, studentSix: Student, admin: User, mathTeacher: User, scienceTeacher: User}
     */
    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Teacher management tenant '.Str::random(5),
            'slug' => 'teacher-management-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        foreach (['attendance', 'assignments', 'examinations', 'lms'] as $feature) {
            $plan->features()->updateOrCreate(['feature' => $feature], ['enabled' => true]);
        }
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
        $mathTeacher = $this->createMember($tenant, $school, 'teacher');
        $scienceTeacher = $this->createMember($tenant, $school, 'teacher');
        $academicYear = AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        $classFive = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Class 5',
            'code' => 'C5',
            'capacity' => 40,
        ]);
        $classSix = AcademicClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Class 6',
            'code' => 'C6',
            'capacity' => 40,
        ]);
        $sectionFiveA = AcademicSection::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_class_id' => $classFive->id, 'name' => 'A']);
        $sectionFiveB = AcademicSection::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_class_id' => $classFive->id, 'name' => 'B']);
        $sectionSixB = AcademicSection::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_class_id' => $classSix->id, 'name' => 'B']);
        $mathematics = Subject::withoutGlobalScopes()->create(['school_id' => $school->id, 'code' => 'MAT', 'name' => 'Mathematics', 'maximum_marks' => 100]);
        $science = Subject::withoutGlobalScopes()->create(['school_id' => $school->id, 'code' => 'SCI', 'name' => 'Science', 'maximum_marks' => 100]);
        SubjectAllocation::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_class_id' => $classFive->id, 'subject_id' => $mathematics->id, 'teacher_id' => $mathTeacher->id, 'periods_per_week' => 5]);
        SubjectAllocation::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_class_id' => $classSix->id, 'subject_id' => $science->id, 'teacher_id' => $scienceTeacher->id, 'periods_per_week' => 5]);
        $studentFive = Student::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'admission_number' => 'STU-5-'.Str::upper(Str::random(5)), 'first_name' => 'Asha', 'last_name' => 'Rao', 'class_name' => 'Class 5', 'section' => 'A', 'status' => 'active']);
        $studentSix = Student::withoutGlobalScopes()->create(['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'admission_number' => 'STU-6-'.Str::upper(Str::random(5)), 'first_name' => 'Ravi', 'last_name' => 'Rao', 'class_name' => 'Class 6', 'section' => 'B', 'status' => 'active']);

        return compact('tenant', 'school', 'academicYear', 'classFive', 'classSix', 'sectionFiveA', 'sectionFiveB', 'sectionSixB', 'mathematics', 'science', 'studentFive', 'studentSix', 'admin', 'mathTeacher', 'scienceTeacher');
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
