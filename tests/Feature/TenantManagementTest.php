<?php

namespace Tests\Feature;

use App\Models\PlanFeature;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantProvisioningService;
use App\Services\TenantResolver;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_register_unique_tenants(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->postJson('/api/v1/platform/tenants', ['name' => 'Westfield School'])->assertCreated();
        $this->actingAs($admin)->postJson('/api/v1/platform/tenants', ['name' => 'Westfield School'])->assertCreated()->assertJsonPath('data.slug', 'westfield-school-2');
        $this->assertDatabaseCount('tenants', 2);
        $this->assertDatabaseCount('schools', 2);
    }

    public function test_platform_tenant_management_requires_platform_role(): void
    {
        $school = School::query()->create(['name' => 'Lake School', 'slug' => 'lake-school']);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $this->actingAs($user)->getJson('/api/v1/platform/tenants')->assertForbidden();
    }

    public function test_workspace_switch_rejects_a_user_without_an_active_membership(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Private Workspace', 'slug' => 'private-workspace', 'status' => 'active']);
        $user = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($user)
            ->postJson('/api/v1/auth/switch-tenant', ['tenant_id' => $tenant->id])
            ->assertForbidden();
    }

    public function test_tenant_resolution_ignores_unverified_domains(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Domain Workspace', 'slug' => 'domain-workspace', 'status' => 'active']);
        $domain = TenantDomain::query()->create(['tenant_id' => $tenant->id, 'domain' => 'school.example.com']);
        $request = Request::create('https://school.example.com');
        $resolver = app(TenantResolver::class);

        $this->assertNull($resolver->resolve($request));

        $domain->update(['verified_at' => now()]);

        $this->assertSame($tenant->id, $resolver->resolve($request)?->id);
    }

    public function test_platform_admin_can_filter_tenants_by_status(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        Tenant::query()->create(['name' => 'Active Workspace', 'slug' => 'active-workspace', 'status' => 'active']);
        Tenant::query()->create(['name' => 'Paused Workspace', 'slug' => 'paused-workspace', 'status' => 'suspended']);

        $this->actingAs($admin)->getJson('/api/v1/platform/tenants?status=suspended')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'paused-workspace');
    }

    public function test_suspending_a_tenant_keeps_its_school_and_membership_records(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $school = School::query()->create(['name' => 'Retained School', 'slug' => 'retained-school']);
        $tenant = Tenant::query()->create(['name' => 'Retained School', 'slug' => 'retained-school', 'status' => 'active']);
        $school->update(['tenant_id' => $tenant->id]);
        $member = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $member->id, 'role' => 'school_admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->postJson('/api/v1/platform/tenants/'.$tenant->id.'/suspend', ['reason' => 'Billing review'])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended')
            ->assertJsonPath('data.suspension_reason', 'Billing review');

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'tenant_id' => $tenant->id]);
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenant->id, 'user_id' => $member->id]);
    }

    public function test_approved_school_provisioning_is_safe_to_retry(): void
    {
        $school = School::query()->create(['name' => 'Retry School', 'slug' => 'retry-school', 'status' => 'pending']);
        $school->documents()->create([
            'document_type' => 'registration',
            'disk' => 'local',
            'path' => 'school-applications/registration.pdf',
            'original_name' => 'registration.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
            'status' => 'verified',
        ]);
        $provisioning = app(TenantProvisioningService::class);

        $firstTenant = $provisioning->provisionApprovedSchool($school);
        $retriedTenant = $provisioning->provisionApprovedSchool($school);

        $this->assertSame($firstTenant->id, $retriedTenant->id);
        $this->assertDatabaseCount('tenants', 1);
        $this->assertDatabaseCount('tenant_features', 5);
    }

    public function test_a_disabled_tenant_feature_cannot_override_plan_access(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Feature Workspace', 'slug' => 'feature-workspace', 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Feature School', 'slug' => 'feature-school']);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        PlanFeature::query()->updateOrCreate(
            ['subscription_plan_id' => $plan->id, 'feature' => 'attendance'],
            ['enabled' => true],
        );
        Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
        ]);
        $tenant->features()->create(['feature' => 'attendance', 'enabled' => false]);

        $this->assertFalse(app(SubscriptionService::class)->featureEnabled($tenant, 'attendance'));
    }

    public function test_tenant_settings_use_resolved_membership_and_ignore_query_tenant_id(): void
    {
        $school = School::query()->create(['name' => 'Cedar School', 'slug' => 'cedar-school']);
        $tenant = Tenant::query()->create(['name' => 'Cedar School', 'slug' => 'cedar-school', 'status' => 'active']);
        $school->update(['tenant_id' => $tenant->id]);
        $member = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $member->id, 'role' => 'school_admin', 'status' => 'active']);
        $this->actingAs($member)->withServerVariables(['HTTP_HOST' => 'cedar-school.'.parse_url(config('app.url'), PHP_URL_HOST)])
            ->patchJson('/api/v1/tenant/settings?tenant_id=999', ['settings' => [['key' => 'general.timezone', 'value' => 'Asia/Kolkata']]])
            ->assertOk()->assertJsonFragment(['general.timezone' => 'Asia/Kolkata']);
        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $tenant->id, 'key' => 'general.timezone']);
    }

    public function test_two_school_workspaces_read_and_write_only_their_own_tenant_settings(): void
    {
        $firstTenant = Tenant::query()->create(['name' => 'First Workspace', 'slug' => 'first-workspace', 'status' => 'active']);
        $secondTenant = Tenant::query()->create(['name' => 'Second Workspace', 'slug' => 'second-workspace', 'status' => 'active']);
        $firstSchool = School::query()->create(['tenant_id' => $firstTenant->id, 'name' => 'First School', 'slug' => 'first-school']);
        $secondSchool = School::query()->create(['tenant_id' => $secondTenant->id, 'name' => 'Second School', 'slug' => 'second-school']);
        $firstAdmin = User::factory()->create(['school_id' => $firstSchool->id, 'role' => 'school_admin']);
        $secondAdmin = User::factory()->create(['school_id' => $secondSchool->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $firstTenant->id, 'user_id' => $firstAdmin->id, 'role' => 'school_admin', 'status' => 'active']);
        TenantMembership::query()->create(['tenant_id' => $secondTenant->id, 'user_id' => $secondAdmin->id, 'role' => 'school_admin', 'status' => 'active']);
        $firstTenant->settings()->create(['key' => 'workspace_private', 'value' => ['name' => 'First secret'], 'is_sensitive' => false]);
        $secondTenant->settings()->create(['key' => 'workspace_private', 'value' => ['name' => 'Second secret'], 'is_sensitive' => false]);

        $this->actingAs($firstAdmin)
            ->getJson('/api/v1/tenant/settings?tenant_id='.$secondTenant->id)
            ->assertOk()
            ->assertJsonPath('data.workspace_private.name', 'First secret')
            ->assertDontSee('Second secret');

        $this->actingAs($firstAdmin)
            ->patchJson('/api/v1/tenant/settings?tenant_id='.$secondTenant->id, [
                'settings' => [['key' => 'workspace_private', 'value' => ['name' => 'Updated first secret']]],
            ])
            ->assertOk()
            ->assertJsonPath('data.workspace_private.name', 'Updated first secret')
            ->assertDontSee('Second secret');

        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $firstTenant->id, 'key' => 'workspace_private']);
        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $secondTenant->id, 'key' => 'workspace_private']);

        $this->actingAs($secondAdmin)
            ->getJson('/api/v1/tenant/settings?tenant_id='.$firstTenant->id)
            ->assertOk()
            ->assertJsonPath('data.workspace_private.name', 'Second secret')
            ->assertDontSee('Updated first secret');
    }

    public function test_suspended_tenant_is_unavailable_to_members(): void
    {
        $school = School::query()->create(['name' => 'Oak School', 'slug' => 'oak-school']);
        $tenant = Tenant::query()->create(['name' => 'Oak School', 'slug' => 'oak-school', 'status' => 'suspended']);
        $school->update(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_admin', 'status' => 'active']);
        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => 'oak-school.'.parse_url(config('app.url'), PHP_URL_HOST)])
            ->getJson('/api/v1/tenant/settings')->assertStatus(423);
    }

    public function test_school_owned_models_are_scoped_to_the_tenant_context(): void
    {
        $one = Tenant::query()->create(['name' => 'One', 'slug' => 'one']);
        $two = Tenant::query()->create(['name' => 'Two', 'slug' => 'two']);
        $schoolOne = School::query()->create(['tenant_id' => $one->id, 'name' => 'One', 'slug' => 'school-one']);
        $schoolTwo = School::query()->create(['tenant_id' => $two->id, 'name' => 'Two', 'slug' => 'school-two']);
        User::factory()->create(['school_id' => $schoolOne->id, 'role' => 'school_admin']);
        User::factory()->create(['school_id' => $schoolTwo->id, 'role' => 'school_admin']);
        app(TenantContext::class)->set($one);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, School::query()->count());
        $this->assertNull(School::query()->find($schoolTwo->id));
        app(TenantContext::class)->clear();
    }
}
