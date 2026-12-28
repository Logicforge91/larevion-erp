<?php

namespace Tests\Feature;

use App\Events\AssignmentSubmitted;
use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class LmsLearnerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_review_and_submit_a_published_assignment(): void
    {
        [$student, $assignment] = $this->workspace();
        Event::fake([AssignmentSubmitted::class]);
        $this->withoutMiddleware();
        $this->allowLearnerLmsAccess();

        $this->actingAs($student)
            ->get(route('student.lms.assignments.index'))
            ->assertOk()
            ->assertSee($assignment->title)
            ->assertSee('Open assignment');

        $this->actingAs($student)
            ->get(route('student.lms.assignments.show', ['assignment' => $assignment->id]))
            ->assertOk()
            ->assertSee('Submit your work')
            ->assertSee($assignment->instructions);

        $this->actingAs($student)
            ->post(route('student.lms.assignments.submit', ['assignment' => $assignment->id]), [
                'content' => 'My completed algebra solution.',
            ])
            ->assertRedirect(route('student.lms.assignments.show', ['assignment' => $assignment->id]))
            ->assertSessionHas('status', 'Assignment submitted successfully.');

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->studentProfile->id,
            'content' => 'My completed algebra solution.',
            'status' => 'submitted',
            'attempt' => 1,
        ]);
    }

    public function test_assignment_submission_requires_written_work_or_an_attachment(): void
    {
        [$student, $assignment] = $this->workspace();
        $this->withoutMiddleware();
        $this->allowLearnerLmsAccess();

        $this->actingAs($student)
            ->post(route('student.lms.assignments.submit', ['assignment' => $assignment->id]), [])
            ->assertSessionHasErrors('content');

        $this->assertDatabaseCount('assignment_submissions', 0);
    }

    public function test_non_student_accounts_cannot_use_learner_lms_routes(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);
        $this->withoutMiddleware();

        $this->actingAs($teacher)
            ->get(route('student.lms.assignments.index'))
            ->assertForbidden();
    }

    /** @return array{0: User, 1: Assignment} */
    private function workspace(): array
    {
        $tenant = Tenant::factory()->create();
        $school = School::forceCreate([
            'name' => 'LMS Academy',
            'slug' => 'lms-academy-'.$tenant->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);

        $student = User::factory()->create([
            'name' => 'LMS Learner',
            'email' => 'learner-'.$tenant->id.'@example.test',
            'role' => 'student',
            'school_id' => $school->id,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $student->id,
            'role' => 'student',
            'status' => 'active',
        ]);

        $teacher = User::factory()->create([
            'name' => 'LMS Teacher',
            'email' => 'teacher-'.$tenant->id.'@example.test',
            'role' => 'teacher',
            'school_id' => $school->id,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $year = AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-05-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        $academicClass = AcademicClass::forceCreate([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Class 8',
            'code' => 'CLS-8-'.$tenant->id,
            'capacity' => 40,
            'is_active' => true,
        ]);
        $subject = Subject::forceCreate([
            'school_id' => $school->id,
            'code' => 'MATH-'.$tenant->id,
            'name' => 'Mathematics',
            'type' => 'core',
            'maximum_marks' => 100,
            'is_active' => true,
        ]);
        Student::forceCreate([
            'school_id' => $school->id,
            'user_id' => $student->id,
            'academic_year_id' => $year->id,
            'admission_number' => 'ADM-'.$tenant->id,
            'first_name' => 'LMS',
            'last_name' => 'Learner',
            'date_of_birth' => '2012-01-01',
            'gender' => 'male',
            'admission_date' => '2026-06-01',
            'class_name' => $academicClass->name,
            'section' => 'A',
            'roll_number' => 1,
            'status' => 'active',
        ]);
        $assignment = Assignment::factory()
            ->forSchool($school)
            ->forAcademicContext($year, $academicClass, $subject)
            ->createdBy($teacher)
            ->create([
                'title' => 'Algebra homework',
                'description' => 'Solve the assigned equations.',
                'instructions' => 'Show every step of your solution.',
                'status' => 'published',
                'assigned_at' => now()->subDay(),
                'published_by' => $teacher->id,
                'published_at' => now()->subDay(),
            ]);

        return [$student->fresh(['studentProfile']), $assignment];
    }

    private function allowLearnerLmsAccess(): void
    {
        $this->app->instance(PermissionService::class, Mockery::mock(PermissionService::class, function ($mock): void {
            $mock->shouldReceive('allowsAnyScope')->andReturnTrue();
        }));
    }
}
