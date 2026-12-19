<?php

namespace Tests\Feature;

use App\Models\PlanFeature;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebugRoleTest extends TestCase
{
    use RefreshDatabase;

    private function setupRole(string $role): array
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't', 'status' => 'active']);
        $school = School::forceCreate(['name' => 'S', 'tenant_id' => $tenant->id, 'slug' => 's', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);

        $plan = SubscriptionPlan::create(['code' => 'p', 'name' => 'P', 'monthly_price' => 1000, 'annual_price' => 10000, 'currency' => 'INR', 'is_active' => true]);
        PlanFeature::create(['subscription_plan_id' => $plan->id, 'feature' => 'students', 'enabled' => true]);
        Subscription::forceCreate(['tenant_id' => $tenant->id, 'school_id' => $school->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'billing_interval' => 'monthly']);

        $user = User::forceCreate([
            'name' => $role.' User',
            'email' => $role.'@t.test',
            'password' => 'p',
            'role' => $role,
            'school_id' => $school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role, 'status' => 'active']);

        return [$user, $school];
    }

    public function test_debug_school_owner(): void
    {
        [$user, $school] = $this->setupRole('school_owner');
        $this->debugAccess($user, $school);
    }

    public function test_debug_teacher(): void
    {
        [$user, $school] = $this->setupRole('teacher');
        $this->debugAccess($user, $school);
    }

    public function test_debug_parent(): void
    {
        [$user, $school] = $this->setupRole('parent');
        $this->debugAccess($user, $school);
    }

    public function test_debug_student(): void
    {
        [$user, $school] = $this->setupRole('student');
        $this->debugAccess($user, $school);
    }

    private function debugAccess(User $user, School $school): void
    {
        $service = app(\App\Services\PermissionService::class);
        fwrite(STDERR, "\n=== ".$user->role." ===\n");
        fwrite(STDERR, "hasPlatformAccess: ".var_export($service->hasPlatformAccess($user), true)."\n");
        fwrite(STDERR, "allows('students.view'): ".var_export($service->allows($user, 'students.view'), true)."\n");
        fwrite(STDERR, "allowsAnyScope('students.view'): ".var_export($service->allowsAnyScope($user, 'students.view'), true)."\n");

        $tenantId = app(\App\Auth\TenantResolutionService::class)->tenantIdForUser($user);
        fwrite(STDERR, "tenantIdForUser: ".var_export($tenantId, true)."\n");

        $response = $this->actingAs($user)->getJson('/api/v1/schools/'.$school->id.'/students');
        fwrite(STDERR, "Response status: ".$response->status()."\n");

        $this->assertTrue(true);
    }
}
