<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Permission;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthorizationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_only_read_their_own_student_record(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Test tenant', 'slug' => 'test-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'role' => 'student']);
        $otherUser = User::factory()->create(['school_id' => $school->id, 'role' => 'student']);
        $student = Student::query()->create(['school_id' => $school->id, 'user_id' => $studentUser->id, 'admission_number' => 'STU-001', 'first_name' => 'Own', 'last_name' => 'Student', 'status' => 'active']);
        $otherStudent = Student::query()->create(['school_id' => $school->id, 'user_id' => $otherUser->id, 'admission_number' => 'STU-002', 'first_name' => 'Other', 'last_name' => 'Student', 'status' => 'active']);

        app(TenantContext::class)->set($tenant);

        $permissions = app(PermissionService::class);

        $this->assertTrue($permissions->allowsResource($studentUser, 'students.view', $student));
        $this->assertFalse($permissions->allowsResource($studentUser, 'students.view', $otherStudent));
    }

    public function test_parent_can_only_read_authorized_linked_students(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Parent tenant', 'slug' => 'parent-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        $linkedStudent = Student::query()->create(['school_id' => $school->id, 'admission_number' => 'STU-101', 'first_name' => 'Linked', 'last_name' => 'Student', 'status' => 'active']);
        $unlinkedStudent = Student::query()->create(['school_id' => $school->id, 'admission_number' => 'STU-102', 'first_name' => 'Unlinked', 'last_name' => 'Student', 'status' => 'active']);
        $guardian = Guardian::query()->create(['school_id' => $school->id, 'user_id' => $parent->id, 'name' => 'Parent User']);
        StudentGuardian::query()->create(['school_id' => $school->id, 'student_id' => $linkedStudent->id, 'guardian_id' => $guardian->id, 'authorized_for_portal' => true]);

        app(TenantContext::class)->set($tenant);

        $permissions = app(PermissionService::class);

        $this->assertTrue($permissions->allowsResource($parent, 'students.view', $linkedStudent));
        $this->assertFalse($permissions->allowsResource($parent, 'students.view', $unlinkedStudent));
    }

    public function test_school_scoped_school_admin_can_access_workspace_permissions(): void
    {
        $tenant = Tenant::query()->create(['name' => 'School tenant', 'slug' => 'school-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $permission = Permission::query()->create([
            'name' => 'workspace.scoped-test',
            'module' => 'workspace',
            'action' => 'scoped-test',
            'description' => 'Test school-scoped workspace access.',
        ]);
        $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'school_admin')->value('id');

        DB::table('user_roles')->insert([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('role_permissions')->insert([
            'role_id' => $roleId,
            'permission_id' => $permission->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('role_scopes')->insert([
            'role_id' => $roleId,
            'scope_type' => 'school',
            'scope_id' => $school->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantContext::class)->set($tenant);

        $permissions = app(PermissionService::class);

        $this->assertTrue($permissions->allows($admin, $permission->name));
        $this->assertTrue($permissions->allowsAnyScope($admin, $permission->name));

        $otherSchool = School::factory()->create(['tenant_id' => $tenant->id]);
        $otherAdmin = User::factory()->create(['school_id' => $otherSchool->id, 'role' => 'school_admin']);

        $this->assertFalse($permissions->allows($otherAdmin, $permission->name));
        $this->assertFalse($permissions->allowsAnyScope($otherAdmin, $permission->name));
    }
}
