<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\FeatureFlag;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlatformAdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_subscription_catalog_exposes_the_basic_standard_and_premium_matrix(): void
    {
        $response = $this->getJson('/api/v1/subscription-plans')->assertOk();
        $plans = collect($response->json('data'))->keyBy('code');

        $this->assertSame(99900, $plans['basic']['monthly_price']);
        $this->assertSame(249900, $plans['standard']['monthly_price']);
        $this->assertSame(499900, $plans['premium']['monthly_price']);
        $this->assertSame('INR', $plans['basic']['currency']);

        $basicFeatures = collect($plans['basic']['features'])->pluck('enabled', 'feature');
        $standardFeatures = collect($plans['standard']['features'])->pluck('enabled', 'feature');
        $premiumFeatures = collect($plans['premium']['features'])->pluck('enabled', 'feature');

        $this->assertTrue($basicFeatures['attendance']);
        $this->assertTrue($basicFeatures['finance']);
        $this->assertTrue($basicFeatures['examinations']);
        $this->assertFalse($basicFeatures['transport']);
        $this->assertFalse($basicFeatures['payroll']);
        $this->assertSame(200, collect($plans['basic']['limits'])->firstWhere('metric', 'students')['quantity']);

        $this->assertTrue($standardFeatures['transport']);
        $this->assertFalse($standardFeatures['payroll']);
        $this->assertSame(1000, collect($plans['standard']['limits'])->firstWhere('metric', 'students')['quantity']);

        $this->assertTrue($premiumFeatures['transport']);
        $this->assertTrue($premiumFeatures['payroll']);
        $this->assertTrue($premiumFeatures['multiple_branches']);
        $this->assertSame(3000, collect($plans['premium']['limits'])->firstWhere('metric', 'students')['quantity']);
        $this->assertNull(collect($plans['premium']['limits'])->firstWhere('metric', 'branches'));
    }

    public function test_basic_plan_forbids_the_transport_workspace_module(): void
    {
        [$tenant, $school, $user] = $this->createPlanWorkspace('basic', 'transport_manager');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->get(route('school-admin.operations.index', ['module' => 'transport']))
            ->assertForbidden();
    }

    public function test_basic_plan_rejects_a_second_branch_from_the_web_workspace(): void
    {
        [$tenant, $school, $user] = $this->createPlanWorkspace('basic', 'school_owner');
        Branch::withoutGlobalScope(TenantScope::class)->create([
            'school_id' => $school->id,
            'name' => 'Main Campus',
            'code' => 'MAIN',
            'is_active' => true,
        ]);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->post(route('school-admin.branches.store'), [
                'name' => 'North Campus',
                'code' => 'NORTH',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('branches', ['school_id' => $school->id, 'code' => 'NORTH']);
    }

    public function test_super_admin_can_create_and_update_a_subscription_plan(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->actingAs($admin)->postJson('/api/v1/platform/subscription-plans', [
            'code' => 'growth-2026',
            'name' => 'Growth 2026',
            'description' => 'For growing schools.',
            'monthly_price' => 9900,
            'annual_price' => 99000,
            'currency' => 'INR',
            'features' => [
                ['feature' => 'students', 'enabled' => true],
                ['feature' => 'finance', 'enabled' => false],
            ],
            'limits' => [
                ['metric' => 'students', 'quantity' => 1000, 'overage_unit_amount' => 25],
            ],
        ]);

        $response->assertCreated()->assertJsonPath('data.code', 'growth-2026');
        $planId = $response->json('data.id');

        $this->actingAs($admin)->patchJson('/api/v1/platform/subscription-plans/'.$planId, [
            'name' => 'Growth Plus 2026',
            'features' => [['feature' => 'marketplace', 'enabled' => true]],
            'limits' => [['metric' => 'users', 'quantity' => 50]],
        ])->assertOk()->assertJsonPath('data.name', 'Growth Plus 2026');

        $this->assertDatabaseHas('plan_features', ['subscription_plan_id' => $planId, 'feature' => 'marketplace', 'enabled' => true]);
        $this->assertDatabaseMissing('plan_features', ['subscription_plan_id' => $planId, 'feature' => 'students']);
        $this->assertDatabaseHas('plan_limits', ['subscription_plan_id' => $planId, 'metric' => 'users', 'quantity' => 50]);
        $this->assertTrue(AuditLog::withoutGlobalScopes()->where('action', 'platform.subscription_plan.updated')->where('entity_id', $planId)->exists());
    }

    /**
     * @return array{0: Tenant, 1: School, 2: User}
     */
    private function createPlanWorkspace(string $planCode, string $role): array
    {
        $plan = SubscriptionPlan::query()->where('code', $planCode)->firstOrFail();
        $tenant = Tenant::query()->create([
            'name' => ucfirst($planCode).' plan tenant',
            'slug' => $planCode.'-plan-tenant',
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => $role]);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);
        Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        return [$tenant, $school, $user];
    }

    public function test_super_admin_can_onboard_review_and_approve_a_school(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->post('/api/v1/platform/schools', [
            'name' => 'Northstar Academy',
            'owner_name' => 'Asha Owner',
            'owner_email' => 'asha@example.com',
            'documents' => [[
                'type' => 'registration',
                'file' => UploadedFile::fake()->create('registration.pdf', 20, 'application/pdf'),
            ]],
        ]);

        $response->assertCreated();
        $school = School::withoutGlobalScope(TenantScope::class)->where('name', 'Northstar Academy')->firstOrFail();
        $document = $school->documents()->withoutGlobalScope(TenantScope::class)->firstOrFail();

        $this->actingAs($admin)->postJson('/api/v1/platform/schools/'.$school->id.'/documents/'.$document->id.'/review', [
            'verified' => true,
        ])->assertOk();

        $this->actingAs($admin)->postJson('/api/v1/platform/schools/'.$school->id.'/approve')->assertOk();

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'status' => 'approved']);
        $this->assertDatabaseHas('tenants', ['name' => 'Northstar Academy', 'status' => 'pending_activation']);
    }

    public function test_school_registration_carries_the_selected_plan_into_provisioning_and_invites_the_owner(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $plan = SubscriptionPlan::query()->create([
            'code' => 'growth-2026',
            'name' => 'Growth 2026',
            'monthly_price' => 9900,
            'annual_price' => 99000,
            'currency' => 'INR',
            'trial_days' => 14,
            'is_active' => true,
        ]);
        $plan->limits()->create(['metric' => 'students', 'quantity' => 1000]);

        $response = $this->post('/api/v1/platform/schools', [
            'name' => 'Growth Academy',
            'owner_name' => 'Growth Owner',
            'owner_email' => 'growth-owner@example.com',
            'plan_id' => $plan->id,
            'documents' => [[
                'type' => 'registration',
                'file' => UploadedFile::fake()->create('registration.pdf', 20, 'application/pdf'),
            ]],
        ]);

        $response->assertCreated();
        $school = School::withoutGlobalScope(TenantScope::class)->where('name', 'Growth Academy')->firstOrFail();
        $document = $school->documents()->withoutGlobalScope(TenantScope::class)->firstOrFail();

        $this->assertSame($plan->id, $school->requested_plan_id);
        $this->actingAs($admin)->postJson('/api/v1/platform/schools/'.$school->id.'/documents/'.$document->id.'/review', ['verified' => true])->assertOk();
        $this->actingAs($admin)->postJson('/api/v1/platform/schools/'.$school->id.'/approve')->assertOk();

        $this->assertDatabaseHas('subscriptions', ['school_id' => $school->id, 'subscription_plan_id' => $plan->id, 'status' => 'pending_activation']);
        $this->assertDatabaseHas('school_subscriptions', ['school_id' => $school->id, 'plan_code' => 'growth-2026', 'status' => 'pending_activation']);
        $this->assertDatabaseHas('user_invitations', ['email' => 'growth-owner@example.com', 'role' => 'school_owner']);
    }

    public function test_api_school_approval_returns_422_when_documents_are_not_verified(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->post('/api/v1/platform/schools', [
            'name' => 'Pending Documents Academy',
            'owner_name' => 'Pending Owner',
            'owner_email' => 'pending@example.com',
            'documents' => [[
                'type' => 'registration',
                'file' => UploadedFile::fake()->create('registration.pdf', 20, 'application/pdf'),
            ]],
        ]);

        $response->assertCreated();
        $school = School::withoutGlobalScope(TenantScope::class)->where('name', 'Pending Documents Academy')->firstOrFail();

        $this->actingAs($admin)
            ->postJson('/api/v1/platform/schools/'.$school->id.'/approve')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['documents' => 'Verify all required school documents before approval.']);

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('tenants', ['name' => 'Pending Documents Academy']);
    }

    public function test_web_school_approval_redirects_with_a_document_error(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->post('/api/v1/platform/schools', [
            'name' => 'Web Approval Academy',
            'owner_name' => 'Web Owner',
            'owner_email' => 'web-owner@example.com',
            'documents' => [[
                'type' => 'registration',
                'file' => UploadedFile::fake()->create('registration.pdf', 20, 'application/pdf'),
            ]],
        ]);

        $response->assertCreated();
        $school = School::withoutGlobalScope(TenantScope::class)->where('name', 'Web Approval Academy')->firstOrFail();
        $approvalQueue = route('super-admin.module', ['module' => 'school-approvals']);

        $this->actingAs($admin)
            ->from($approvalQueue)
            ->post(route('super-admin.schools.approve', ['id' => $school->id]))
            ->assertRedirect($approvalQueue)
            ->assertSessionHasErrors(['documents' => 'Verify all required school documents before approval.']);

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('tenants', ['name' => 'Web Approval Academy']);
    }

    public function test_super_admin_can_activate_modules_for_a_tenant(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $tenant = Tenant::query()->create(['name' => 'Module tenant', 'slug' => 'module-tenant', 'status' => 'active']);
        FeatureFlag::query()->create(['key' => 'reports', 'label' => 'Reports', 'module' => 'analytics']);

        $this->actingAs($admin)->putJson('/api/v1/platform/tenants/'.$tenant->id.'/features', [
            'features' => [
                ['feature' => 'reports', 'enabled' => true],
            ],
        ])->assertOk()->assertJsonPath('data.features.0.feature', 'reports');

        $this->assertDatabaseHas('tenant_features', ['tenant_id' => $tenant->id, 'feature' => 'reports', 'enabled' => true]);
    }

    public function test_super_admin_can_create_update_and_delete_a_coupon_from_the_web_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('super-admin.coupons.store'), [
                'code' => 'WELCOME-2026',
                'discount_type' => 'percent',
                'discount_amount' => 20,
                'max_redemptions' => 100,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_coupons', ['code' => 'WELCOME-2026', 'discount_amount' => 20]);
        $coupon = SubscriptionCoupon::query()->where('code', 'WELCOME-2026')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('super-admin.coupons.update', ['id' => $coupon->id]), [
                'code' => 'WELCOME-UPDATED',
                'discount_type' => 'percent',
                'discount_amount' => 25,
                'max_redemptions' => 100,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_coupons', ['id' => $coupon->id, 'code' => 'WELCOME-UPDATED', 'discount_amount' => 25]);

        $this->actingAs($admin)
            ->delete(route('super-admin.coupons.destroy', ['id' => $coupon->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('subscription_coupons', ['id' => $coupon->id]);
    }

    public function test_non_super_admin_cannot_open_platform_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($user)->getJson('/api/v1/platform/dashboard')->assertForbidden();
    }

    public function test_support_tickets_are_isolated_in_a_tenant_context_and_visible_to_platform_admins(): void
    {
        $firstTenant = Tenant::query()->create(['name' => 'First support tenant', 'slug' => 'first-support-tenant', 'status' => 'active']);
        $secondTenant = Tenant::query()->create(['name' => 'Second support tenant', 'slug' => 'second-support-tenant', 'status' => 'active']);
        $firstSchool = School::factory()->create(['tenant_id' => $firstTenant->id]);
        $secondSchool = School::factory()->create(['tenant_id' => $secondTenant->id]);
        $firstTicket = SupportTicket::query()->create([
            'tenant_id' => $firstTenant->id,
            'school_id' => $firstSchool->id,
            'subject' => 'First school request',
            'description' => 'First school support request.',
        ]);
        SupportTicket::query()->create([
            'tenant_id' => $secondTenant->id,
            'school_id' => $secondSchool->id,
            'subject' => 'Second school request',
            'description' => 'Second school support request.',
        ]);

        app(TenantContext::class)->set($firstTenant);

        $this->assertSame([$firstTicket->id], SupportTicket::query()->pluck('id')->all());

        app(TenantContext::class)->clear();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->getJson('/api/v1/platform/support-tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
