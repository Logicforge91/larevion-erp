<?php

namespace Tests\Feature;

use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\PlanFeature;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Payroll module gap-fill: salary structures, monthly runs, generated
 * payslips, approval and payment replace generic WorkspaceRecord JSON.
 * Global hr role receives payroll.create/update/delete from migration
 * 2026_12_11_085412; payroll.view from 2026_12_10_135230. Operations
 * screens are gated by the subscription 'payroll' feature.
 */
class PayrollTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $hr;

    private User $schoolOwner;

    private User $teacher;

    private User $teacher2;

    private User $otherSchoolTeacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Payroll Test Tenant',
            'slug' => 'payroll-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'payroll-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'payroll-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $plan = SubscriptionPlan::create([
            'code' => 'payroll-test-plan',
            'name' => 'Payroll Test Plan',
            'monthly_price' => 1000,
            'annual_price' => 10000,
            'currency' => 'INR',
            'trial_days' => 30,
            'is_active' => true,
        ]);
        PlanFeature::create(['subscription_plan_id' => $plan->id, 'feature' => 'payroll', 'enabled' => true]);
        Subscription::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_interval' => 'monthly',
        ]);

        $this->hr = $this->userFor('hr', 'hr@example.test', 'HR Officer');
        $this->schoolOwner = $this->userFor('school_owner', 'owner@example.test', 'School Owner');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
        $this->teacher2 = $this->userFor('teacher', 'teacher2@example.test', 'Arun Teacher');
        $this->otherSchoolTeacher = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);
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

    public function test_hr_assigns_structure_and_new_assignment_supersedes_previous(): void
    {
        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/structures', [
                'user_id' => $this->teacher->id,
                'basic_salary' => 50000,
                'allowances' => [['name' => 'HRA', 'amount' => 10000], ['name' => 'Transport', 'amount' => 2000]],
                'deductions' => [['name' => 'Provident Fund', 'amount' => 6000]],
                'effective_from' => '2026-04-01',
            ])
            ->assertCreated()
            ->assertJsonPath('data.basic_salary', '50000.00');

        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/structures', [
                'user_id' => $this->teacher->id,
                'basic_salary' => 55000,
                'allowances' => [],
                'deductions' => [],
                'effective_from' => '2026-05-01',
            ])
            ->assertCreated();

        $this->assertSame(1, SalaryStructure::query()->where('user_id', $this->teacher->id)->where('status', SalaryStructure::STATUS_ACTIVE)->count());
        $this->assertSame(1, SalaryStructure::query()->where('user_id', $this->teacher->id)->where('status', SalaryStructure::STATUS_SUPERSEDED)->count());

        $employees = $this->actingAs($this->hr)
            ->getJson('/api/v1/payroll/employees')
            ->assertOk()
            ->json('data');
        $teacherEntry = collect($employees)->firstWhere('name', 'Meena Teacher');
        $this->assertNotNull($teacherEntry);
        $this->assertTrue($teacherEntry['has_active_structure']);
    }

    public function test_structure_cannot_be_assigned_to_other_school_or_non_employee(): void
    {
        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/structures', [
                'user_id' => $this->otherSchoolTeacher->id,
                'basic_salary' => 40000,
                'effective_from' => '2026-04-01',
            ])
            ->assertUnprocessable();

        $studentUser = $this->userFor('student', 'student-hr@example.test', 'Student User');
        $response = $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/structures', [
                'user_id' => $studentUser->id,
                'basic_salary' => 40000,
                'effective_from' => '2026-04-01',
            ]);
        $this->assertContains($response->status(), [422]);
    }

    public function test_run_generate_approve_pay_flow_with_totals(): void
    {
        $service = app(PayrollService::class);
        $service->assignStructure($this->school, $this->teacher, [
            'basic_salary' => 50000,
            'allowances' => [['name' => 'HRA', 'amount' => 10000]],
            'deductions' => [['name' => 'Provident Fund', 'amount' => 6000], ['name' => 'Professional Tax', 'amount' => 200]],
            'effective_from' => '2026-04-01',
        ]);
        $service->assignStructure($this->school, $this->teacher2, [
            'basic_salary' => 40000,
            'allowances' => [],
            'deductions' => [['name' => 'Provident Fund', 'amount' => 4800]],
            'effective_from' => '2026-04-01',
        ]);

        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 4])
            ->assertCreated();

        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 4])
            ->assertUnprocessable();

        $run = PayrollRun::query()->firstOrFail();

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/pay")
            ->assertUnprocessable();

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/generate")
            ->assertOk()
            ->assertJsonPath('data.status', PayrollRun::STATUS_GENERATED)
            ->assertJsonPath('data.employee_count', 2)
            ->assertJsonPath('data.net_total', '89000.00');

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/generate")
            ->assertUnprocessable();

        $payslip = Payslip::query()->where('user_id', $this->teacher->id)->firstOrFail();
        $this->assertSame('60000.00', (string) $payslip->gross_salary);
        $this->assertSame('6200.00', (string) $payslip->deductions_total);
        $this->assertSame('53800.00', (string) $payslip->net_salary);
        $this->assertCount(4, $payslip->lines);

        $this->actingAs($this->hr)
            ->getJson("/api/v1/payroll/payslips/{$payslip->id}")
            ->assertOk()
            ->assertJsonPath('data.employee_name', 'Meena Teacher');

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', PayrollRun::STATUS_APPROVED);

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/pay", ['payment_reference' => 'UTR123'])
            ->assertOk()
            ->assertJsonPath('data.status', PayrollRun::STATUS_PAID);

        $this->assertSame(Payslip::STATUS_PAID, $payslip->refresh()->status);
        $this->assertSame('UTR123', $payslip->payment_reference);
    }

    public function test_negative_net_is_rejected_at_generation(): void
    {
        $service = app(PayrollService::class);
        $service->assignStructure($this->school, $this->teacher, [
            'basic_salary' => 10000,
            'allowances' => [],
            'deductions' => [['name' => 'Recovery', 'amount' => 15000]],
            'effective_from' => '2026-04-01',
        ]);
        $run = $service->createRun($this->school, 2026, 4, $this->hr);

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/generate")
            ->assertUnprocessable();

        $this->assertSame(PayrollRun::STATUS_DRAFT, $run->refresh()->status);
        $this->assertSame(0, Payslip::query()->count());
    }

    public function test_run_without_structures_cannot_be_generated_and_cancelled_run_frees_period(): void
    {
        $run = app(PayrollService::class)->createRun($this->school, 2026, 6, $this->hr);

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/generate")
            ->assertUnprocessable();

        $this->actingAs($this->hr)
            ->postJson("/api/v1/payroll/runs/{$run->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', PayrollRun::STATUS_CANCELLED);

        $this->actingAs($this->hr)
            ->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 6])
            ->assertCreated();
    }

    public function test_teacher_cannot_create_structure_or_run(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/payroll/structures', [
                'user_id' => $this->teacher2->id,
                'basic_salary' => 1,
                'effective_from' => '2026-04-01',
            ])
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 5])
            ->assertForbidden();
    }

    public function test_payroll_screens_render_real_data_and_generic_records_are_closed(): void
    {
        app(PayrollService::class)->assignStructure($this->school, $this->teacher, [
            'basic_salary' => 50000,
            'allowances' => [['name' => 'HRA', 'amount' => 10000]],
            'deductions' => [['name' => 'Provident Fund', 'amount' => 6000]],
            'effective_from' => '2026-04-01',
        ]);

        $this->actingAs($this->hr)
            ->get(route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'salary-structure']))
            ->assertOk()
            ->assertSee('Meena Teacher')
            ->assertSee(route('school-admin.payroll.structures.store', [], false), false);

        $this->actingAs($this->hr)
            ->post(route('school-admin.workspace.records.store', ['module' => 'payroll', 'screen' => 'salary-structure']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_school_owner_can_open_the_payroll_module(): void
    {
        $this->actingAs($this->schoolOwner)
            ->get(route('super-admin.module', ['module' => 'payroll', 'workspace' => 'school_owner']))
            ->assertOk();
    }

    public function test_dashboard_counts_structures_and_runs(): void
    {
        app(PayrollService::class)->assignStructure($this->school, $this->teacher, [
            'basic_salary' => 30000,
            'allowances' => [],
            'deductions' => [],
            'effective_from' => '2026-04-01',
        ]);

        $this->actingAs($this->hr)
            ->getJson('/api/v1/payroll/dashboard')
            ->assertOk()
            ->assertJsonPath('data.structures_active', 1)
            ->assertJsonPath('data.employees_with_structure', 1);
    }
}
