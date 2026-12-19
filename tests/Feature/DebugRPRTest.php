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

class DebugRPRTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_rpr(): void
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't', 'status' => 'active']);
        $school = School::forceCreate(['name' => 'S', 'tenant_id' => $tenant->id, 'slug' => 's', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);

        $plan = SubscriptionPlan::create(['code' => 'p', 'name' => 'P', 'monthly_price' => 1000, 'annual_price' => 10000, 'currency' => 'INR', 'is_active' => true]);
        PlanFeature::create(['subscription_plan_id' => $plan->id, 'feature' => 'students', 'enabled' => true]);
        Subscription::forceCreate(['tenant_id' => $tenant->id, 'school_id' => $school->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'billing_interval' => 'monthly']);

        $user = User::forceCreate(['name' => 'U', 'email' => 'u@t.test', 'password' => 'p', 'role' => 'school_owner', 'school_id' => $school->id, 'is_active' => true]);
        TenantMembership::forceCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_owner', 'status' => 'active']);

        fwrite(STDERR, "\n=== RPR for schools/students ===\n");
        $rows = \Illuminate\Support\Facades\DB::table('route_permission_requirements')
            ->join('permissions', 'permissions.id', '=', 'route_permission_requirements.permission_id')
            ->where('endpoint', 'GET api/v1/schools/{school}/students')
            ->get(['endpoint', 'permissions.name as perm_name']);
        fwrite(STDERR, "Count: ".$rows->count()."\n");
        foreach ($rows as $r) {
            fwrite(STDERR, "  ".$r->endpoint." => ".$r->perm_name."\n");
        }

        // Try the actual request
        $response = $this->actingAs($user)->getJson('/api/v1/schools/'.$school->id.'/students');
        fwrite(STDERR, "\nResponse status: ".$response->status()."\n");
        fwrite(STDERR, "Response body: ".$response->getContent()."\n");

        $this->assertTrue(true);
    }
}
