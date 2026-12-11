<?php

namespace Tests\Feature;

use App\Jobs\SendAssignmentEvaluatedNotifications;
use App\Jobs\SendAssignmentPublishedNotifications;
use App\Jobs\SendAssignmentSubmittedNotification;
use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\Assignment;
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
use App\Notifications\AssignmentWorkflowNotification;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_moves_through_the_complete_workflow_and_notifies_verified_recipients(): void
    {
        $workspace = $this->workspace();
        Notification::fake();

        $created = $this->actingAs($workspace['teacher'])->post('/api/v1/assignments', [
            'academic_year_id' => $workspace['year']->id,
            'academic_class_id' => $workspace['class']->id,
            'academic_section_id' => $workspace['section']->id,
            'subject_id' => $workspace['subject']->id,
            'title' => 'Fractions practice',
            'instructions' => 'Complete the attached worksheet.',
            'due_at' => now()->addDays(3)->toDateTimeString(),
            'max_marks' => 20,
            'attachments' => [UploadedFile::fake()->create('fractions.pdf', 20, 'application/pdf')],
        ])->assertCreated();
        $assignmentId = $created->json('data.id');

        $this->assertDatabaseHas('assignments', ['id' => $assignmentId, 'status' => 'draft']);
        $this->assertDatabaseHas('assignment_attachments', ['assignment_id' => $assignmentId, 'original_name' => 'fractions.pdf', 'submission_id' => null]);

        $this->actingAs($workspace['teacher'])
            ->postJson('/api/v1/assignments/'.$assignmentId.'/publish')
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        (new SendAssignmentPublishedNotifications($assignmentId, $workspace['tenant']->id))->handle();
        Notification::assertSentTo($workspace['studentUser'], AssignmentWorkflowNotification::class, fn (AssignmentWorkflowNotification $notification): bool => $notification->status === 'published');
        Notification::assertSentTo($workspace['parent'], AssignmentWorkflowNotification::class, fn (AssignmentWorkflowNotification $notification): bool => $notification->status === 'published');

        $this->actingAs($workspace['studentUser'])
            ->postJson('/api/v1/assignments/'.$assignmentId.'/submit', ['content' => 'My completed worksheet.'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');
        $submissionId = Assignment::query()->findOrFail($assignmentId)->submissions()->value('id');

        (new SendAssignmentSubmittedNotification($submissionId, $workspace['tenant']->id))->handle();
        Notification::assertSentTo($workspace['teacher'], AssignmentWorkflowNotification::class, fn (AssignmentWorkflowNotification $notification): bool => $notification->status === 'submitted');

        $this->actingAs($workspace['teacher'])
            ->patchJson('/api/v1/submissions/'.$submissionId.'/evaluation', [
                'marks' => 16,
                'feedback' => 'Good work. Please show the final step next time.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');
        $this->assertDatabaseHas('assignment_submissions', ['id' => $submissionId, 'status' => 'evaluated']);

        $this->actingAs($workspace['teacher'])
            ->patchJson('/api/v1/submissions/'.$submissionId.'/evaluation', [
                'marks' => 18,
                'feedback' => 'Excellent work.',
                'publish_feedback' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'published');
        $this->assertDatabaseHas('assignment_submissions', ['id' => $submissionId, 'status' => 'completed']);

        $evaluationId = Assignment::query()->findOrFail($assignmentId)->evaluations()->value('id');
        (new SendAssignmentEvaluatedNotifications($evaluationId, $workspace['tenant']->id))->handle();
        Notification::assertSentTo($workspace['studentUser'], AssignmentWorkflowNotification::class, fn (AssignmentWorkflowNotification $notification): bool => $notification->status === 'completed');
        Notification::assertSentTo($workspace['parent'], AssignmentWorkflowNotification::class, fn (AssignmentWorkflowNotification $notification): bool => $notification->status === 'completed');

        $this->actingAs($workspace['parent'])
            ->getJson('/api/v1/assignments?student_id='.$workspace['student']->id)
            ->assertOk()
            ->assertJsonPath('data.data.0.workflow_status', 'completed');
    }

    public function test_parent_cannot_read_assignment_status_for_an_unverified_student_link(): void
    {
        $workspace = $this->workspace();
        $unlinkedStudent = Student::query()->create([
            'school_id' => $workspace['school']->id,
            'academic_year_id' => $workspace['year']->id,
            'admission_number' => 'STU-UNLINKED',
            'first_name' => 'Other',
            'last_name' => 'Student',
            'class_name' => 'Class 5',
            'section' => 'A',
            'status' => 'active',
        ]);
        $assignment = Assignment::factory()
            ->forSchool($workspace['school'])
            ->forAcademicContext($workspace['year'], $workspace['class'], $workspace['subject'], $workspace['section'])
            ->createdBy($workspace['teacher'])
            ->state(['teacher_id' => $workspace['teacher']->id, 'status' => 'published'])
            ->create();

        $this->actingAs($workspace['parent'])
            ->getJson('/api/v1/assignments/'.$assignment->id.'?student_id='.$unlinkedStudent->id)
            ->assertNotFound();
    }

    /**
     * @return array{tenant: Tenant, school: School, year: AcademicYear, class: AcademicClass, section: AcademicSection, subject: Subject, teacher: User, studentUser: User, student: Student, parent: User}
     */
    private function workspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Assignment tenant '.Str::random(5),
            'slug' => 'assignment-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);

        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $plan->features()->updateOrCreate(['feature' => 'assignments'], ['enabled' => true]);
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

        $teacher = $this->member($tenant, $school, 'teacher');
        $studentUser = $this->member($tenant, $school, 'student');
        $parent = $this->member($tenant, $school, 'parent');
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2027–2028',
            'starts_on' => '2027-04-01',
            'ends_on' => '2028-03-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        $class = AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Class 5',
            'code' => 'C5',
            'capacity' => 40,
        ]);
        $section = AcademicSection::query()->create(['school_id' => $school->id, 'academic_class_id' => $class->id, 'name' => 'A']);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'MAT', 'name' => 'Mathematics', 'maximum_marks' => 100]);
        SubjectAllocation::query()->create([
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'periods_per_week' => 5,
        ]);
        $student = Student::query()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'academic_year_id' => $year->id,
            'admission_number' => 'STU-'.Str::upper(Str::random(8)),
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'class_name' => 'Class 5',
            'section' => 'A',
            'status' => 'active',
        ]);
        $guardian = Guardian::query()->create(['school_id' => $school->id, 'user_id' => $parent->id, 'name' => $parent->name, 'email' => $parent->email]);
        StudentGuardian::query()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'Parent',
            'authorized_for_portal' => true,
            'receives_academic_notices' => true,
        ]);

        return compact('tenant', 'school', 'year', 'class', 'section', 'subject', 'teacher', 'studentUser', 'student', 'parent');
    }

    private function member(Tenant $tenant, School $school, string $role): User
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
