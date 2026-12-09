<?php

namespace Tests\Feature;

use App\Events\AssignmentEvaluated;
use App\Events\AssignmentPublished;
use App\Events\AssignmentSubmitted;
use App\Jobs\ProcessAssignmentAttachment;
use App\Jobs\SendAssignmentDeadlineReminder;
use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentAttachment;
use App\Models\School;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_lifecycle_publishes_submission_and_feedback_with_events(): void
    {
        $this->travelTo('2026-01-01 08:00:00');
        [$tenant, $school, $admin] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $studentUser = $this->createMember($tenant, $school, 'student');
        $student = $school->students()->create([
            'user_id' => $studentUser->id,
            'academic_year_id' => $year->id,
            'admission_number' => 'HW-001',
            'first_name' => 'Asha',
            'class_name' => $academicClass->name,
            'section' => null,
        ]);
        Event::fake([AssignmentPublished::class, AssignmentSubmitted::class, AssignmentEvaluated::class]);
        Queue::fake([SendAssignmentDeadlineReminder::class]);

        $createResponse = $this->actingAs($admin)->postJson('/api/v1/assignments', $this->assignmentPayload($year, $academicClass, $subject));

        $createResponse->assertCreated()->assertJsonPath('data.status', 'draft');
        $assignment = Assignment::query()->findOrFail($createResponse->json('data.id'));
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'draft', 'school_id' => $school->id]);

        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/publish')->assertOk();
        Event::assertDispatched(AssignmentPublished::class, fn (AssignmentPublished $event): bool => $event->assignment->is($assignment->refresh()));
        Queue::assertPushed(SendAssignmentDeadlineReminder::class, fn (SendAssignmentDeadlineReminder $job): bool => $job->assignmentId === $assignment->id);

        $this->actingAs($studentUser)->getJson('/api/v1/assignments?student_id='.$student->id)->assertOk()->assertJsonPath('data.total', 1);
        $submissionResponse = $this->actingAs($studentUser)->postJson('/api/v1/assignments/'.$assignment->id.'/submit', [
            'content' => 'My completed work',
        ]);
        $submissionResponse->assertCreated();
        $this->assertDatabaseHas('assignment_submissions', ['assignment_id' => $assignment->id, 'student_id' => $student->id, 'status' => 'submitted']);
        Event::assertDispatched(AssignmentSubmitted::class);

        $submissionId = $submissionResponse->json('data.id');
        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/evaluate', [
            'submission_id' => $submissionId,
            'marks' => 8,
            'feedback' => 'Private review',
        ])->assertOk();
        $privateResponse = $this->actingAs($studentUser)->getJson('/api/v1/assignments/'.$assignment->id.'?student_id='.$student->id);
        $privateResponse->assertOk()->assertJsonPath('data.submissions.0.evaluation', null);

        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/evaluate', [
            'submission_id' => $submissionId,
            'marks' => 9,
            'feedback' => 'Great work',
            'publish_feedback' => true,
        ])->assertOk();
        Event::assertDispatched(AssignmentEvaluated::class);

        $publicResponse = $this->actingAs($studentUser)->getJson('/api/v1/assignments/'.$assignment->id.'?student_id='.$student->id);
        $publicResponse->assertOk()->assertJsonPath('data.submissions.0.evaluation.feedback', 'Great work')->assertJsonPath('data.submissions.0.evaluation.marks', '9.00');
        $this->assertDatabaseHas('assignment_evaluations', ['submission_id' => $submissionId, 'status' => 'published', 'marks' => 9.00]);
    }

    public function test_submission_returns_unprocessable_when_deadline_has_passed_without_late_access(): void
    {
        $this->travelTo('2026-01-20 08:00:00');
        [$tenant, $school, $admin] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $studentUser = $this->createMember($tenant, $school, 'student');
        $student = $school->students()->create([
            'user_id' => $studentUser->id,
            'academic_year_id' => $year->id,
            'admission_number' => 'HW-002',
            'first_name' => 'Mira',
            'class_name' => $academicClass->name,
        ]);
        Queue::fake([SendAssignmentDeadlineReminder::class]);
        $assignmentResponse = $this->actingAs($admin)->postJson('/api/v1/assignments', $this->assignmentPayload($year, $academicClass, $subject, ['due_at' => '2026-01-21 08:00:00']));
        $assignment = Assignment::query()->findOrFail($assignmentResponse->json('data.id'));
        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/publish')->assertOk();

        $this->travelTo('2026-01-22 08:00:00');
        $response = $this->actingAs($studentUser)->postJson('/api/v1/assignments/'.$assignment->id.'/submit', ['content' => 'Late work', 'student_id' => $student->id]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['submission']);
        $this->assertDatabaseMissing('assignment_submissions', ['assignment_id' => $assignment->id, 'student_id' => $student->id]);
    }

    public function test_marks_above_maximum_are_rejected_and_other_tenant_cannot_read_assignment(): void
    {
        $this->travelTo('2026-01-01 08:00:00');
        [$tenant, $school, $admin] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        $studentUser = $this->createMember($tenant, $school, 'student');
        $student = $school->students()->create(['user_id' => $studentUser->id, 'academic_year_id' => $year->id, 'admission_number' => 'HW-003', 'first_name' => 'Nila', 'class_name' => $academicClass->name]);
        $assignmentResponse = $this->actingAs($admin)->postJson('/api/v1/assignments', $this->assignmentPayload($year, $academicClass, $subject));
        $assignment = Assignment::query()->findOrFail($assignmentResponse->json('data.id'));
        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/publish')->assertOk();
        $submissionResponse = $this->actingAs($studentUser)->postJson('/api/v1/assignments/'.$assignment->id.'/submit', ['content' => 'Work', 'student_id' => $student->id]);

        $teacher = $this->createMember($tenant, $school, 'teacher');
        $this->actingAs($teacher)->postJson('/api/v1/assignments/'.$assignment->id.'/evaluate', ['submission_id' => $submissionResponse->json('data.id'), 'marks' => 5])->assertForbidden();
        $this->actingAs($admin)->postJson('/api/v1/assignments/'.$assignment->id.'/evaluate', ['submission_id' => $submissionResponse->json('data.id'), 'marks' => 101])->assertUnprocessable()->assertJsonValidationErrors(['marks']);

        [, , $otherAdmin] = $this->createWorkspace();
        $this->actingAs($otherAdmin)->getJson('/api/v1/assignments/'.$assignment->id)->assertNotFound();
        $this->assertDatabaseMissing('assignment_evaluations', ['submission_id' => $submissionResponse->json('data.id')]);
    }

    public function test_assignment_attachment_is_stored_queued_and_marked_ready_after_processing(): void
    {
        $this->travelTo('2026-01-01 08:00:00');
        Storage::fake('local');
        [$tenant, $school, $admin] = $this->createWorkspace();
        [$year, $academicClass, $subject] = $this->createAcademicContext($school);
        Queue::fake([ProcessAssignmentAttachment::class, SendAssignmentDeadlineReminder::class]);

        $response = $this->actingAs($admin)->post('/api/v1/assignments', $this->assignmentPayload($year, $academicClass, $subject, [
            'attachments' => [UploadedFile::fake()->create('worksheet.pdf', 20, 'application/pdf')],
        ]), ['Accept' => 'application/json']);

        $response->assertCreated();
        $attachmentId = $response->json('attachments.0.id');
        $attachment = AssignmentAttachment::query()->findOrFail($attachmentId);
        Storage::disk('local')->assertExists($attachment->path);
        Queue::assertPushed(ProcessAssignmentAttachment::class, fn (ProcessAssignmentAttachment $job): bool => $job->attachmentId === $attachment->id);

        app(ProcessAssignmentAttachment::class, ['attachmentId' => $attachment->id])->handle();

        $this->assertDatabaseHas('assignment_attachments', ['id' => $attachment->id, 'processing_status' => 'ready']);
    }

    /** @return array{0: AcademicYear, 1: AcademicClass, 2: Subject} */
    private function createAcademicContext(School $school): array
    {
        $year = $school->academicYears()->create(['name' => '2026/27', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $academicClass = $school->academicClasses()->create(['academic_year_id' => $year->id, 'name' => 'Grade 5', 'code' => 'G5', 'capacity' => 30, 'is_active' => true]);
        $subject = $school->subjects()->create(['code' => 'MAT', 'name' => 'Mathematics', 'type' => 'core', 'maximum_marks' => 100, 'is_active' => true]);

        return [$year, $academicClass, $subject];
    }

    /** @return array<string, mixed> */
    private function assignmentPayload(AcademicYear $year, AcademicClass $academicClass, Subject $subject, array $overrides = []): array
    {
        return array_merge([
            'academic_year_id' => $year->id,
            'academic_class_id' => $academicClass->id,
            'subject_id' => $subject->id,
            'title' => 'Mathematics worksheet',
            'description' => 'Complete the assigned questions.',
            'due_at' => '2026-01-10 12:00:00',
            'max_marks' => 10,
        ], $overrides);
    }

    /** @return array{0: Tenant, 1: School, 2: User} */
    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Assignment Workspace', 'slug' => 'assignment-'.fake()->unique()->slug(), 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Assignment School', 'slug' => 'assignment-'.fake()->unique()->slug(), 'status' => 'active']);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $admin->id, 'role' => 'school_admin', 'status' => 'active']);
        DB::table('subscriptions')->insert([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => DB::table('subscription_plans')->where('code', 'starter')->value('id'),
            'billing_interval' => 'monthly',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$tenant, $school, $admin];
    }

    private function createMember(Tenant $tenant, School $school, string $role): User
    {
        $user = User::factory()->create(['school_id' => $school->id, 'role' => $role]);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role, 'status' => 'active']);

        return $user;
    }
}
