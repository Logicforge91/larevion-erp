<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PlanFeature;
use App\Models\School;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolAdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private SubscriptionPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Authorization Tenant',
            'slug' => 'authorization-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'slug' => 'authorization-greenwood',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->plan = SubscriptionPlan::create([
            'code' => 'auth-plan',
            'name' => 'Auth Plan',
            'monthly_price' => 1000,
            'annual_price' => 10000,
            'currency' => 'INR',
            'is_active' => true,
        ]);
        PlanFeature::create([
            'subscription_plan_id' => $this->plan->id,
            'feature' => 'students',
            'enabled' => true,
        ]);
        Subscription::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $this->plan->id,
            'status' => 'active',
            'billing_interval' => 'monthly',
        ]);

        Student::factory()->count(3)->create(['school_id' => $this->school->id]);
    }

    private function createUser(string $role, string $email): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => $this->school->id,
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

    private function grantPermission(User $user, string $permissionName): void
    {
        $permissionId = Permission::where('name', $permissionName)->value('id');
        abort_if($permissionId === null, 500, 'Permission not seeded: '.$permissionName);
        $roleId = DB::table('roles')->where('slug', $user->role)->whereNull('tenant_id')->value('id');
        abort_if($roleId === null, 500, 'Role not found: '.$user->role);
        DB::table('role_permissions')->insertOrIgnore([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertUnauthorized();
    }

    public function test_user_without_students_view_permission_is_forbidden(): void
    {
        // school_owner does NOT have students.view seeded -> 403
        $owner = $this->createUser('school_owner', 'owner-noperm@auth.test');

        $this->actingAs($owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertForbidden();
    }

    public function test_school_owner_with_students_view_permission_can_list_students(): void
    {
        $owner = $this->createUser('school_owner', 'owner@auth.test');
        $this->grantPermission($owner, 'students.view');

        $this->actingAs($owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_teacher_with_seeded_students_view_can_list_students(): void
    {
        // teacher has students.view seeded via role_permissions migration
        $teacher = $this->createUser('teacher', 'teacher@auth.test');

        $this->actingAs($teacher)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_student_show_requires_students_view_permission(): void
    {
        $owner = $this->createUser('school_owner', 'owner-show@auth.test');
        $this->grantPermission($owner, 'students.view');

        $student = Student::query()->first();

        $this->actingAs($owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students/'.$student->getKey())
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_user_without_permission_cannot_view_student(): void
    {
        // school_owner does not have students.view -> 403 on show too
        $owner = $this->createUser('school_owner', 'owner-no-show@auth.test');
        $student = Student::query()->first();

        $this->actingAs($owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students/'.$student->getKey())
            ->assertForbidden();
    }

    public function test_rbac_is_role_based_with_user_override(): void
    {
        // Grant at role level: both school_owner users inherit it
        $allowed = $this->createUser('school_owner', 'allowed@auth.test');
        $denied = $this->createUser('school_owner', 'denied@auth.test');
        $this->grantPermission($allowed, 'students.view');

        $this->actingAs($allowed)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertOk();

        $this->actingAs($denied)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertOk();

        // user_permissions override can revoke access for an individual user
        $permissionId = Permission::where('name', 'students.view')->value('id');
        DB::table('user_permissions')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $denied->id,
            'permission_id' => $permissionId,
            'allowed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        app(PermissionService::class)->clear($denied, $this->tenant->id);

        $this->actingAs($denied)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students')
            ->assertForbidden();
    }
}
