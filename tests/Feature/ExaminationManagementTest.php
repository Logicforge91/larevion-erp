<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\ReportCard;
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
use Illuminate\Support\Str;
use Tests\TestCase;

class ExaminationManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_results_follow_the_verified_approval_publication_and_correction_workflow(): void
    {
        $workspace = $this->createWorkspace();
        $school = $workspace['school'];

        $examType = $this->actingAs($workspace['admin'])->postJson('/api/v1/exam-types', [
            'name' => 'Final examination',
            'code' => 'FINAL',
        ])->assertCreated()->json('data');

        $gradingSystem = $this->actingAs($workspace['admin'])->postJson('/api/v1/grading-systems', [
            'name' => 'Standard grading',
            'code' => 'STANDARD',
            'pass_percentage' => 40,
            'is_default' => true,
            'grades' => [
                ['minimum_percentage' => 0, 'maximum_percentage' => 39.99, 'grade' => 'F', 'result_status' => 'fail'],
                ['minimum_percentage' => 40, 'maximum_percentage' => 59.99, 'grade' => 'C', 'result_status' => 'pass'],
                ['minimum_percentage' => 60, 'maximum_percentage' => 79.99, 'grade' => 'B', 'result_status' => 'pass'],
                ['minimum_percentage' => 80, 'maximum_percentage' => 100, 'grade' => 'A', 'result_status' => 'pass'],
            ],
        ])->assertCreated()->json('data');

        $exam = $this->actingAs($workspace['admin'])->postJson('/api/v1/exams', [
            'academic_year_id' => $workspace['academicYear']->id,
            'exam_type_id' => $examType['id'],
            'grading_system_id' => $gradingSystem['id'],
            'name' => '2027 Final examination',
            'code' => 'FINAL-2027',
            'starts_on' => '2027-11-01',
            'ends_on' => '2027-11-05',
            'subjects' => [[
                'subject_id' => $workspace['subject']->id,
                'academic_class_id' => $workspace['academicClass']->id,
                'maximum_marks' => 100,
                'minimum_marks' => 40,
            ]],
        ])->assertCreated()->json('data');

        $examSubject = $exam['subjects'][0];
        $assessment = $examSubject['assessments'][0];

        $this->actingAs($workspace['admin'])->postJson('/api/v1/exams/'.$exam['id'].'/schedules', [
            'exam_subject_id' => $examSubject['id'],
            'exam_date' => '2027-11-02',
            'starts_at' => '09:00',
            'ends_at' => '11:00',
            'room' => 'Room 1',
        ])->assertCreated();

        $this->actingAs($workspace['teacher'])->postJson('/api/v1/exams/'.$exam['id'].'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject['id'],
                'exam_assessment_id' => $assessment['id'],
                'student_id' => $workspace['student']->id,
                'marks' => 85,
                'status' => 'entered',
            ]],
        ])->assertCreated();

        $this->actingAs($workspace['principal'])->postJson('/api/v1/exams/'.$exam['id'].'/marks/verify', [
            'status' => 'verified',
        ])->assertOk();

        $this->actingAs($workspace['principal'])->postJson('/api/v1/exams/'.$exam['id'].'/results/calculate')
            ->assertOk()
            ->assertJsonPath('data.0.percentage', '85.00')
            ->assertJsonPath('data.0.grade', 'A');

        $this->actingAs($workspace['teacher'])->postJson('/api/v1/exams/'.$exam['id'].'/results/approve')->assertForbidden();

        $this->actingAs($workspace['principal'])->postJson('/api/v1/exams/'.$exam['id'].'/results/approve')->assertOk();
        $this->actingAs($workspace['principal'])->postJson('/api/v1/exams/'.$exam['id'].'/results/publish')->assertOk();

        $this->actingAs($workspace['studentUser'])->getJson('/api/v1/students/'.$workspace['student']->id.'/results')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'published')
            ->assertJsonPath('data.0.grade', 'A');

        $reportCard = ReportCard::withoutGlobalScopes()->where('school_id', $school->id)->firstOrFail();
        $this->actingAs($workspace['studentUser'])->getJson('/api/v1/students/'.$workspace['student']->id.'/report-cards/'.$reportCard->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($workspace['admin'])->postJson('/api/v1/exams/'.$exam['id'].'/marks/bulk', [
            'correction_reason' => 'Corrected a transcription error after publication.',
            'marks' => [[
                'exam_subject_id' => $examSubject['id'],
                'exam_assessment_id' => $assessment['id'],
                'student_id' => $workspace['student']->id,
                'marks' => 90,
                'status' => 'entered',
            ]],
        ])->assertCreated();

        $this->assertDatabaseHas('student_results', [
            'exam_id' => $exam['id'],
            'student_id' => $workspace['student']->id,
            'status' => 'revised',
            'revision' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id,
            'action' => 'examination.result_revision_created',
        ]);
    }

    public function test_question_banks_can_seed_quizzes_but_are_not_student_content(): void
    {
        $workspace = $this->createWorkspace();
        $admin = $workspace['admin'];

        $bank = $this->actingAs($admin)->postJson('/api/v1/question-banks', [
            'name' => 'Algebra question bank',
            'code' => 'ALGEBRA-01',
            'subject_id' => $workspace['subject']->id,
            'academic_class_id' => $workspace['academicClass']->id,
            'questions' => [[
                'question_type' => 'single_choice',
                'prompt' => 'What is 2 + 2?',
                'marks' => 2,
                'options' => [
                    ['option_text' => '3', 'is_correct' => false],
                    ['option_text' => '4', 'is_correct' => true],
                ],
            ]],
        ])->assertCreated()->json('data');

        $questionId = $bank['questions'][0]['id'];
        $this->actingAs($admin)->postJson('/api/v1/quizzes', [
            'title' => 'Algebra quiz',
            'question_bank_question_ids' => [$questionId],
        ])->assertCreated()->assertJsonPath('data.questions.0.prompt', 'What is 2 + 2?');

        $this->actingAs($workspace['studentUser'])->getJson('/api/v1/question-banks/'.$bank['id'])->assertForbidden();
        $this->assertDatabaseHas('questions', [
            'id' => $questionId,
            'question_bank_id' => $bank['id'],
            'quiz_id' => null,
        ]);
    }

    /**
     * @return array{tenant: Tenant, school: School, academicYear: AcademicYear, academicClass: AcademicClass, subject: Subject, student: Student, studentUser: User, admin: User, teacher: User, principal: User}
     */
    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Examination test tenant '.Str::random(5),
            'slug' => 'examination-test-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $plan->features()->updateOrCreate(['feature' => 'examinations'], ['enabled' => true]);
        $plan->features()->updateOrCreate(['feature' => 'lms'], ['enabled' => true]);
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
        $principal = $this->createMember($tenant, $school, 'principal');
        $studentUser = $this->createMember($tenant, $school, 'student');
        $academicYear = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
        ]);
        $academicClass = AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Grade 8',
            'code' => 'G8',
            'capacity' => 30,
        ]);
        $subject = Subject::query()->create([
            'school_id' => $school->id,
            'code' => 'MAT',
            'name' => 'Mathematics',
            'maximum_marks' => 100,
        ]);
        SubjectAllocation::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'academic_class_id' => $academicClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'periods_per_week' => 5,
        ]);
        $student = Student::query()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'academic_year_id' => $academicYear->id,
            'admission_number' => 'STU-'.Str::upper(Str::random(6)),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'class_name' => 'Grade 8',
            'status' => 'active',
        ]);

        return compact('tenant', 'school', 'academicYear', 'academicClass', 'subject', 'student', 'studentUser', 'admin', 'teacher', 'principal');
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
