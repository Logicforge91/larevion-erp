<?php

namespace Tests\Feature;

use App\Models\Permission;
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

class DebugAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_permissions(): void
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't', 'status' => 'active']);
        $school = School::forceCreate(['name' => 'S', 'tenant_id' => $tenant->id, 'slug' => 's', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);

        $plan = SubscriptionPlan::create(['code' => 'p', 'name' => 'P', 'monthly_price' => 1000, 'annual_price' => 10000, 'currency' => 'INR', 'is_active' => true]);
        PlanFeature::create(['subscription_plan_id' => $plan->id, 'feature' => 'students', 'enabled' => true]);
        Subscription::forceCreate(['tenant_id' => $tenant->id, 'school_id' => $school->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'billing_interval' => 'monthly']);

        $user = User::forceCreate(['name' => 'U', 'email' => 'u@t.test', 'password' => 'p', 'role' => 'school_owner', 'school_id' => $school->id, 'is_active' => true]);
        TenantMembership::forceCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_owner', 'status' => 'active']);

        fwrite(STDERR, "\n=== DEBUG ===\n");
        fwrite(STDERR, "User role: ".$user->role."\n");
        fwrite(STDERR, "User school_id: ".$user->school_id."\n");

        // Check route_permission_requirements for students endpoint
        $rows = \Illuminate\Support\Facades\DB::table('route_permission_requirements')
            ->join('permissions', 'permissions.id', '=', 'route_permission_requirements.permission_id')
            ->where('endpoint', 'like', '%students%')
            ->get(['endpoint', 'permissions.name as perm_name']);
        fwrite(STDERR, "RPR students entries:\n");
        foreach ($rows as $r) {
            fwrite(STDERR, "  ".$r->endpoint." => ".$r->perm_name."\n");
        }

        // Check roles table
        $roles = \Illuminate\Support\Facades\DB::table('roles')->get(['id', 'slug', 'tenant_id', 'full_platform_access']);
        fwrite(STDERR, "Roles:\n");
        foreach ($roles as $r) {
            fwrite(STDERR, "  id={$r->id} slug={$r->slug} tenant_id=".var_export($r->tenant_id, true)." full_platform_access=".var_export($r->full_platform_access, true)."\n");
        }

        // Check PermissionService::allowsAnyScope for students.view
        $perm = \App\Models\Permission::where('name', 'students.view')->first();
        fwrite(STDERR, "Permission 'students.view' id: ".($perm ? $perm->id : 'NULL')."\n");
        $perm2 = \App\Models\Permission::where('name', 'school_admin.students.view')->first();
        fwrite(STDERR, "Permission 'school_admin.students.view' id: ".($perm2 ? $perm2->id : 'NULL')."\n");

        $service = app(\App\Services\PermissionService::class);
        fwrite(STDERR, "hasPlatformAccess: ".var_export($service->hasPlatformAccess($user), true)."\n");
        fwrite(STDERR, "allows('students.view'): ".var_export($service->allows($user, 'students.view'), true)."\n");
        fwrite(STDERR, "allowsAnyScope('students.view'): ".var_export($service->allowsAnyScope($user, 'students.view'), true)."\n");

        // Now grant and re-check
        \Illuminate\Support\Facades\DB::table('role_permissions')->insertOrIgnore([
            'role_id' => 0,
            'permission_id' => $perm ? $perm->id : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        fwrite(STDERR, "After grant with role_id=0:\n");
        fwrite(STDERR, "allows('students.view'): ".var_export($service->allows($user, 'students.view'), true)."\n");
        fwrite(STDERR, "allowsAnyScope('students.view'): ".var_export($service->allowsAnyScope($user, 'students.view'), true)."\n");

        $this->assertTrue(true);
    }
}
