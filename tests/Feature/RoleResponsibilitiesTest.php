<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleResponsibilitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_requested_roles_are_available_in_the_portal_configuration(): void
    {
        $roles = [
            'platform' => ['label' => 'Super Admin', 'role' => 'super_admin'],
            'school_admin' => ['label' => 'School Admin', 'role' => 'school_admin'],
            'school_owner' => ['label' => 'School Owner', 'role' => 'school_owner'],
            'principal' => ['label' => 'Principal', 'role' => 'principal'],
            'teacher' => ['label' => 'Teacher', 'role' => 'teacher'],
            'accountant' => ['label' => 'Accountant', 'role' => 'accountant'],
            'hr' => ['label' => 'HR', 'role' => 'hr'],
            'librarian' => ['label' => 'Librarian', 'role' => 'librarian'],
            'transport_manager' => ['label' => 'Transport Manager', 'role' => 'transport_manager'],
            'parent' => ['label' => 'Parent', 'role' => 'parent'],
            'student' => ['label' => 'Student', 'role' => 'student'],
        ];

        foreach ($roles as $module => $role) {
            $this->assertSame($role['label'], config('portals.modules.'.$module.'.label'));
            $this->assertSame($role['role'], config('portals.modules.'.$module.'.role'));
            $this->assertNotEmpty(config('portals.modules.'.$module.'.responsibilities'));
            $this->assertContains($module, config('portals.invitation_roles'));
        }
    }

    public function test_specialist_roles_receive_only_their_workspace_permissions(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Role tenant', 'slug' => 'role-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $owner = User::factory()->create(['school_id' => $school->id, 'role' => 'school_owner']);
        $librarian = User::factory()->create(['school_id' => $school->id, 'role' => 'librarian']);
        $transportManager = User::factory()->create(['school_id' => $school->id, 'role' => 'transport_manager']);

        app(TenantContext::class)->set($tenant);
        $permissions = app(PermissionService::class);

        $this->assertTrue($permissions->allows($owner, 'settings.update'));
        $this->assertTrue($permissions->allows($owner, 'tenant.settings.update'));
        $this->assertFalse($permissions->allows($owner, 'library.view'));
        $this->assertFalse($permissions->allows($owner, 'transport.view'));

        $this->assertTrue($permissions->allows($librarian, 'library.view'));
        $this->assertTrue($permissions->allows($librarian, 'library.create'));
        $this->assertFalse($permissions->allows($librarian, 'transport.view'));
        $this->assertFalse($permissions->allows($librarian, 'finance.view'));

        $this->assertTrue($permissions->allows($transportManager, 'transport.view'));
        $this->assertTrue($permissions->allows($transportManager, 'transport.update'));
        $this->assertFalse($permissions->allows($transportManager, 'library.view'));
        $this->assertFalse($permissions->allows($transportManager, 'finance.view'));
    }

    public function test_school_owner_can_manage_school_branches(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Owner tenant', 'slug' => 'owner-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $owner = User::factory()->create(['school_id' => $school->id, 'role' => 'school_owner']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->post(route('school-admin.branches.store'), [
                'name' => 'North Campus',
                'code' => 'NORTH',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('branches', [
            'school_id' => $school->id,
            'name' => 'North Campus',
            'code' => 'NORTH',
        ]);
    }

    public function test_principal_can_monitor_staff_operations_without_payroll_access(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Principal tenant', 'slug' => 'principal-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $principal = User::factory()->create(['school_id' => $school->id, 'role' => 'principal']);
        $hr = User::factory()->create(['school_id' => $school->id, 'role' => 'hr']);

        app(TenantContext::class)->set($tenant);
        $permissions = app(PermissionService::class);

        $this->assertTrue($permissions->allows($principal, 'academics.view'));
        $this->assertTrue($permissions->allows($principal, 'hr.view'));
        $this->assertTrue($permissions->allows($principal, 'reports.view'));
        $this->assertFalse($permissions->allows($principal, 'payroll.view'));
        $this->assertTrue($permissions->allows($hr, 'payroll.view'));
        $this->assertTrue($permissions->allows($hr, 'payroll.create'));
        $this->assertTrue($permissions->allows($hr, 'payroll.update'));
        $this->assertTrue($permissions->allows($hr, 'payroll.delete'));
    }
}
