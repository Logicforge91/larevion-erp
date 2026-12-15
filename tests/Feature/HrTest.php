<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\School;
use App\Models\TeacherProfile;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HR extension gap-fill: designations (synced to TeacherProfile), employee
 * records + certifications, recruitment pipeline, onboarding/offboarding
 * cases and employee leave review replace generic WorkspaceRecord JSON.
 * hr.view pre-exists; create/update/delete from
 * 2026_12_13_120350 (school_admin/hr).
 */
class HrTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'HR Test Tenant',
            'slug' => 'hr-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hr-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hr-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');

        TeacherProfile::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'designation' => 'Assistant Teacher',
            'status' => 'active',
        ]);
    }

    private function userFor(string $role, string $email, string $name, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_designation_create_assign_syncs_teacher_profile_and_duplicate_is_rejected(): void
    {
        $designation = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/designations', [
                'name' => 'Senior Teacher', 'code' => 'ST-01',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Senior Teacher')
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/designations', ['name' => 'Senior Teacher'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/designations/{$designation['id']}/assign", [
                'user_id' => $this->teacher->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.designation_id', $designation['id']);

        $this->assertSame('Senior Teacher', $this->teacher->fresh()->designation->name);
        $this->assertSame('Senior Teacher', TeacherProfile::query()->where('teacher_id', $this->teacher->id)->firstOrFail()->designation);
    }

    public function test_employee_update_and_certification_validation(): void
    {
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/hr/employees/{$this->teacher->id}", [
                'name' => 'Meena Sharma',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Meena Sharma');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/certifications', [
                'user_id' => $this->teacher->id,
                'title' => 'B.Ed.',
                'issuer' => 'State University',
                'issued_on' => '2020-05-01',
                'expires_on' => '2019-05-01',
            ])
            ->assertUnprocessable();

        $certification = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/certifications', [
                'user_id' => $this->teacher->id,
                'title' => 'B.Ed.',
                'issuer' => 'State University',
                'issued_on' => '2020-05-01',
                'expires_on' => '2030-05-01',
                'credential_id' => 'BED-2020-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'B.Ed.')
            ->json('data');

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/hr/certifications/{$certification['id']}", [
                'title' => 'B.Ed. (Honours)',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'B.Ed. (Honours)');
    }

    public function test_recruitment_pipeline_enforces_transitions_and_deadline(): void
    {
        $draft = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-openings', [
                'title' => 'Mathematics Teacher', 'status' => JobOpening::STATUS_DRAFT,
            ])
            ->assertCreated()
            ->json('data');

        // Draft vacancies accept no applications.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-applications', [
                'job_opening_id' => $draft['id'], 'candidate_name' => 'Early Applicant',
            ])
            ->assertUnprocessable();

        $opening = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-openings', [
                'title' => 'Science Teacher', 'status' => JobOpening::STATUS_OPEN,
                'application_deadline' => now()->addDays(30)->toDateString(),
            ])
            ->assertCreated()
            ->json('data');

        $application = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-applications', [
                'job_opening_id' => $opening['id'],
                'candidate_name' => 'Ravi Kumar',
                'email' => 'ravi@example.test',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', JobApplication::STATUS_APPLIED)
            ->json('data');

        // applied cannot jump straight to offer.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/job-applications/{$application['id']}/advance", [
                'status' => JobApplication::STATUS_OFFER,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/job-applications/{$application['id']}/advance", [
                'status' => JobApplication::STATUS_SCREENING,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', JobApplication::STATUS_SCREENING);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/job-applications/{$application['id']}/advance", [
                'status' => JobApplication::STATUS_INTERVIEW,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', JobApplication::STATUS_INTERVIEW);

        $expired = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-openings', [
                'title' => 'Expired Role', 'status' => JobOpening::STATUS_OPEN,
                'application_deadline' => now()->subDay()->toDateString(),
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/job-applications', [
                'job_opening_id' => $expired['id'], 'candidate_name' => 'Late Applicant',
            ])
            ->assertUnprocessable();
    }

    public function test_onboarding_auto_completes_when_required_tasks_done(): void
    {
        $onboarding = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/onboardings', [
                'user_id' => $this->teacher->id,
                'mentor_user_id' => $this->admin->id,
                'start_date' => '2026-04-01',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', EmployeeOnboarding::STATUS_PENDING)
            ->json('data');

        // One open case per employee.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/onboardings', ['user_id' => $this->teacher->id])
            ->assertUnprocessable();

        $taskA = $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/onboardings/{$onboarding['id']}/tasks", [
                'title' => 'Document verification', 'is_required' => true,
            ])
            ->assertCreated()
            ->json('data');
        $taskB = $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/onboardings/{$onboarding['id']}/tasks", [
                'title' => 'System access setup', 'is_required' => true,
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/onboarding-tasks/{$taskA['id']}/complete")
            ->assertOk();

        $this->assertSame(EmployeeOnboarding::STATUS_IN_PROGRESS, EmployeeOnboarding::query()->whereKey($onboarding['id'])->firstOrFail()->status);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/onboarding-tasks/{$taskB['id']}/complete")
            ->assertOk();

        $completed = EmployeeOnboarding::query()->whereKey($onboarding['id'])->firstOrFail();
        $this->assertSame(EmployeeOnboarding::STATUS_COMPLETED, $completed->status);
        $this->assertNotNull($completed->completed_at);
    }

    public function test_offboarding_completion_disables_employee(): void
    {
        $offboarding = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/offboardings', [
                'user_id' => $this->teacher->id,
                'reason' => 'Resignation',
                'last_working_day' => '2026-04-30',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', EmployeeOffboarding::STATUS_PENDING)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/offboardings', [
                'user_id' => $this->teacher->id,
                'reason' => 'Duplicate',
                'last_working_day' => '2026-04-30',
            ])
            ->assertUnprocessable();

        // Cannot complete before approval.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/offboardings/{$offboarding['id']}/complete")
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/offboardings/{$offboarding['id']}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', EmployeeOffboarding::STATUS_APPROVED);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/hr/offboardings/{$offboarding['id']}", [
                'handover_notes' => 'Classes handed over.',
            ])
            ->assertOk()
            ->assertJsonPath('data.handover_notes', 'Classes handed over.');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/offboardings/{$offboarding['id']}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', EmployeeOffboarding::STATUS_COMPLETED);

        $this->assertFalse($this->teacher->fresh()->is_active);
    }

    public function test_employee_leave_create_and_review(): void
    {
        $leave = $this->actingAs($this->admin)
            ->postJson('/api/v1/hr/leaves', [
                'employee_id' => $this->teacher->id,
                'starts_on' => '2026-05-04',
                'ends_on' => '2026-05-06',
                'leave_type' => 'casual',
                'reason' => 'Family work',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/leaves/{$leave['id']}/review", [
                'decision' => 'approved', 'review_note' => 'Enjoy',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/leaves/{$leave['id']}/review", ['decision' => 'rejected'])
            ->assertUnprocessable();

        $this->assertSame(1, LeaveApplication::query()->where('employee_id', $this->teacher->id)->count());
    }

    public function test_cross_school_references_are_rejected_and_teacher_is_forbidden(): void
    {
        $otherDesignation = Designation::forceCreate([
            'school_id' => $this->otherSchool->id,
            'name' => 'Other School Role',
            'is_active' => true,
        ]);
        $otherTeacher = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/designations/{$otherDesignation->id}/assign", [
                'user_id' => $this->teacher->id,
            ])
            ->assertNotFound();

        $ownDesignation = Designation::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Own Role',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hr/designations/{$ownDesignation->id}/assign", [
                'user_id' => $otherTeacher->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/hr/designations', ['name' => 'Nope Role'])
            ->assertForbidden();
    }

    public function test_hr_screens_render_real_data_and_generic_records_are_closed(): void
    {
        Designation::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Senior Teacher',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'designations']))
            ->assertOk()
            ->assertSee('Senior Teacher')
            ->assertSee(route('school-admin.hr.designations.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'employee-profile']))
            ->assertOk()
            ->assertSee('Meena Teacher');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'hr', 'screen' => 'designations']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_employees_and_open_cases(): void
    {
        Designation::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Senior Teacher',
            'is_active' => true,
        ]);
        EmployeeOnboarding::forceCreate([
            'school_id' => $this->school->id,
            'user_id' => $this->teacher->id,
            'start_date' => '2026-04-01',
            'status' => EmployeeOnboarding::STATUS_PENDING,
        ]);
        LeaveApplication::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'employee_id' => $this->teacher->id,
            'starts_on' => '2026-05-04',
            'ends_on' => '2026-05-05',
            'leave_type' => 'casual',
            'reason' => 'Personal',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/hr/dashboard')
            ->assertOk()
            ->assertJsonPath('data.employees_active', 2)
            ->assertJsonPath('data.designations_active', 1)
            ->assertJsonPath('data.onboardings_open', 1)
            ->assertJsonPath('data.leave_pending', 1);
    }

    public function test_employee_list_screen_paginates_employees(): void
    {
        for ($i = 1; $i <= 28; $i++) {
            $employee = $this->userFor('teacher', sprintf('paged-emp-%02d@example.test', $i), sprintf('Paged Emp %02d', $i));
            $employee->forceFill(['created_at' => now()->addMinutes($i)])->save();
        }

        $url = route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'employee-list']);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Paged Emp 28')
            ->assertDontSee('Paged Emp 01')
            ->assertSee('page=2', false);

        $this->actingAs($this->admin)
            ->get($url.'?page=2')
            ->assertOk()
            ->assertSee('Paged Emp 01')
            ->assertDontSee('Paged Emp 28');
    }
}
