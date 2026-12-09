<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\GradingSystem;
use App\Models\Guardian;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExaminationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_are_verified_calculated_approved_published_and_private_before_publication(): void
    {
        [$tenant, $school, $user] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $gradingSystem = $this->createGradingSystem($school, $user);
        $student = $school->students()->create([
            'admission_number' => 'EX-001',
            'first_name' => 'Asha',
            'class_name' => 'Grade 5',
            'section' => 'A',
        ]);
        $parent = $this->createParent($tenant, $school, $student);

        $examResponse = $this->actingAs($user)->postJson('/api/v1/exams', $this->examPayload($year->id, $academicClass->id, $subject->id, $gradingSystem->id));
        $examResponse->assertCreated();
        $exam = Exam::query()->with('subjects.assessments')->findOrFail($examResponse->json('data.id'));
        $examSubject = $exam->subjects->first();
        $internal = $examSubject->assessments->firstWhere('code', 'internal');
        $final = $examSubject->assessments->firstWhere('code', 'final');

        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject->id,
                'exam_assessment_id' => $final->id,
                'student_id' => $student->id,
                'marks' => 51,
            ]],
        ])->assertCreated();
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject->id,
                'exam_assessment_id' => $internal->id,
                'student_id' => $student->id,
                'marks' => 34,
            ]],
        ])->assertCreated();

        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/verify')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/results/calculate')->assertOk();

        $this->actingAs($parent)->getJson('/api/v1/students/'.$student->id.'/results')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/results/approve')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/results/publish')->assertOk();

        $this->actingAs($parent)->getJson('/api/v1/students/'.$student->id.'/results')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('student_results', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'status' => 'published',
            'result_status' => 'pass',
            'percentage' => 85.00,
        ]);
        $this->assertDatabaseHas('report_cards', ['exam_id' => $exam->id, 'student_id' => $student->id, 'status' => 'published']);
        $reportCard = ReportCard::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->firstOrFail();
        $pdfResponse = $this->actingAs($parent)->get('/api/v1/students/'.$student->id.'/report-cards/'.$reportCard->id.'/pdf');
        $pdfResponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());

        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/bulk', [
            'correction_reason' => 'Verified script correction',
            'marks' => [[
                'exam_subject_id' => $examSubject->id,
                'exam_assessment_id' => $final->id,
                'student_id' => $student->id,
                'marks' => 50,
            ]],
        ])->assertCreated();
        $this->assertDatabaseHas('student_results', ['exam_id' => $exam->id, 'student_id' => $student->id, 'status' => 'revised', 'revision' => 1]);
        $this->assertDatabaseHas('report_cards', ['exam_id' => $exam->id, 'student_id' => $student->id, 'status' => 'superseded']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'examination.result_revision_created', 'entity_type' => 'App\\Models\\StudentResult']);
    }

    public function test_marks_cannot_exceed_maximum_and_missing_marks_are_not_treated_as_zero(): void
    {
        [$tenant, $school, $user] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $gradingSystem = $this->createGradingSystem($school, $user);
        $student = $school->students()->create(['admission_number' => 'EX-002', 'first_name' => 'Mira']);
        $examResponse = $this->actingAs($user)->postJson('/api/v1/exams', $this->examPayload($year->id, $academicClass->id, $subject->id, $gradingSystem->id));
        $exam = Exam::query()->with('subjects.assessments')->findOrFail($examResponse->json('data.id'));
        $examSubject = $exam->subjects->first();
        $internal = $examSubject->assessments->firstWhere('code', 'internal');

        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject->id,
                'exam_assessment_id' => $internal->id,
                'student_id' => $student->id,
                'marks' => 41,
            ]],
        ])->assertUnprocessable();

        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/bulk', [
            'marks' => [[
                'exam_subject_id' => $examSubject->id,
                'exam_assessment_id' => $internal->id,
                'student_id' => $student->id,
                'marks' => 32,
            ]],
        ])->assertCreated();
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/marks/verify')->assertOk();
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/results/calculate')->assertOk();

        $this->assertDatabaseHas('student_results', ['exam_id' => $exam->id, 'student_id' => $student->id, 'result_status' => 'pending', 'total_marks' => 32.00]);
        $this->assertDatabaseHas('result_items', ['result_status' => 'pending', 'marks' => 32.00]);
        $this->actingAs($user)->postJson('/api/v1/exams/'.$exam->id.'/results/approve')->assertUnprocessable();
    }

    public function test_exam_data_does_not_cross_tenant_boundaries_and_teacher_cannot_verify_marks(): void
    {
        [, $school, $user] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $gradingSystem = $this->createGradingSystem($school, $user);
        $response = $this->actingAs($user)->postJson('/api/v1/exams', $this->examPayload($year->id, $academicClass->id, $subject->id, $gradingSystem->id))->assertCreated();
        $examId = $response->json('data.id');

        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        TenantMembership::query()->create(['tenant_id' => $school->tenant_id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);
        $this->actingAs($teacher)->postJson('/api/v1/exams/'.$examId.'/marks/verify')->assertForbidden();

        [, , $otherUser] = $this->createWorkspace();
        $this->actingAs($otherUser)->getJson('/api/v1/exams/'.$examId.'/schedules')->assertNotFound();
    }

    /** @return array{0: AcademicYear, 1: AcademicClass, 2: Subject} */
    private function createAcademicContext(School $school): array
    {
        $year = $school->academicYears()->create(['name' => '2026/27', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $academicClass = $school->academicClasses()->create(['academic_year_id' => $year->id, 'name' => 'Grade 5', 'code' => 'G5', 'capacity' => 30, 'is_active' => true]);
        $subject = $school->subjects()->create(['code' => 'MAT', 'name' => 'Mathematics', 'type' => 'core', 'maximum_marks' => 100, 'is_active' => true]);

        return [$year, $academicClass, $subject];
    }

    private function createGradingSystem(School $school, User $user): object
    {
        $response = $this->actingAs($user)->postJson('/api/v1/grading-systems', [
            'name' => 'Standard',
            'code' => 'STD',
            'is_default' => true,
            'grades' => [
                ['minimum_percentage' => 0, 'maximum_percentage' => 39.99, 'grade' => 'F', 'grade_point' => 0, 'result_status' => 'fail'],
                ['minimum_percentage' => 40, 'maximum_percentage' => 59.99, 'grade' => 'C', 'grade_point' => 2, 'result_status' => 'pass'],
                ['minimum_percentage' => 60, 'maximum_percentage' => 79.99, 'grade' => 'B', 'grade_point' => 3, 'result_status' => 'pass'],
                ['minimum_percentage' => 80, 'maximum_percentage' => 100, 'grade' => 'A', 'grade_point' => 4, 'result_status' => 'pass'],
            ],
        ])->assertCreated();

        return GradingSystem::query()->findOrFail($response->json('data.id'));
    }

    /** @return array<string, mixed> */
    private function examPayload(int $yearId, int $classId, int $subjectId, int $gradingSystemId): array
    {
        return [
            'academic_year_id' => $yearId,
            'grading_system_id' => $gradingSystemId,
            'name' => 'Term 1 Examination',
            'code' => 'TERM-1',
            'starts_on' => '2026-06-01',
            'ends_on' => '2026-06-10',
            'subjects' => [[
                'subject_id' => $subjectId,
                'academic_class_id' => $classId,
                'maximum_marks' => 100,
                'minimum_marks' => 40,
                'assessments' => [
                    ['name' => 'Internal assessment', 'code' => 'internal', 'assessment_type' => 'internal', 'maximum_marks' => 40, 'minimum_marks' => 16, 'weightage' => 40],
                    ['name' => 'Final examination', 'code' => 'final', 'assessment_type' => 'external', 'maximum_marks' => 60, 'minimum_marks' => 24, 'weightage' => 60],
                ],
            ]],
        ];
    }

    /** @return array{0: Tenant, 1: School, 2: User} */
    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Examination Workspace', 'slug' => 'examination-'.fake()->unique()->slug(), 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Examination School', 'slug' => 'examination-'.fake()->unique()->slug(), 'status' => 'active']);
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

    private function createParent(Tenant $tenant, School $school, Student $student): User
    {
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $parent->id, 'role' => 'parent', 'status' => 'active']);
        $guardian = Guardian::query()->create(['school_id' => $school->id, 'user_id' => $parent->id, 'name' => 'Parent A', 'email' => $parent->email]);
        $student->guardians()->create(['school_id' => $school->id, 'guardian_id' => $guardian->id, 'relationship' => 'parent', 'authorized_for_portal' => true]);

        return $parent;
    }
}
