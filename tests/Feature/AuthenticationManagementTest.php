<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\UserRole;
use App\Notifications\LoginOtpNotification;
use App\Notifications\UserInvitationNotification;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    public function test_user_can_login_with_username_and_use_a_bearer_token(): void
    {
        $user = User::factory()->create(['username' => 'amina', 'email' => 'amina@example.test', 'password' => 'SafePass12345']);
        $response = $this->postJson('/auth/login', ['login' => 'amina', 'password' => 'SafePass12345'])->assertOk();
        $token = $response->json('data.token');
        $this->withToken($token)->getJson('/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/auth/me')->assertUnauthorized();
    }

    public function test_inactive_users_cannot_login_and_failed_attempts_are_recorded(): void
    {
        $user = User::factory()->create(['email' => 'blocked@example.test', 'password' => 'SafePass12345', 'is_active' => false]);
        $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'SafePass12345'])->assertUnprocessable();
        $this->assertDatabaseHas('login_attempts', ['login' => $user->email, 'successful' => false]);
    }

    public function test_mfa_enabled_users_must_verify_email_otp_before_receiving_a_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mfa@example.test', 'password' => 'SafePass12345', 'mfa_enabled' => true]);
        $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'SafePass12345'])->assertStatus(202);
        Notification::assertSentOnDemand(LoginOtpNotification::class);
    }

    public function test_super_admin_can_invite_another_super_admin(): void
    {
        Notification::fake();
        $platformAdmin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->actingAs($platformAdmin)->postJson('/api/v1/auth/invitations', [
            'email' => 'new-platform-admin@example.test',
            'role' => 'super_admin',
        ])->assertCreated();

        $this->assertDatabaseHas('user_invitations', [
            'email' => 'new-platform-admin@example.test',
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);
        $this->assertNotEmpty($response->json('data.invitation_token'));
        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_school_admin_can_create_roles_and_grant_permissions(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Academy', 'slug' => 'academy']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Academy', 'slug' => 'academy-school']);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $admin->id, 'role' => 'school_admin', 'status' => 'active']);
        $created = $this->actingAs($admin)->postJson('/api/v1/roles', ['name' => 'Attendance Manager'])->assertCreated()->json('data.id');
        $this->putJson('/api/v1/roles/'.$created.'/permissions', ['permissions' => ['attendance.view', 'attendance.approve']])->assertOk();
        $this->assertDatabaseHas('role_permission_audits', ['tenant_id' => $tenant->id, 'action' => 'role.permissions.updated']);
    }

    public function test_permission_service_denies_unassigned_and_accepts_assigned_system_permissions(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Hill School', 'slug' => 'hill-school']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Hill School', 'slug' => 'hill']);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'teacher', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);
        $permissions = app(PermissionService::class);
        $this->assertFalse($permissions->allows($user, 'students.archive'));
        $this->assertTrue($permissions->allows($user, 'students.view'));
    }

    public function test_role_assignment_grants_permission_and_role_scopes_restrict_access(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Scope School', 'slug' => 'scope-school']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Scope School', 'slug' => 'scope']);
        $branch = Branch::query()->create(['school_id' => $school->id, 'name' => 'North', 'code' => 'N']);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'custom_member']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'teacher', 'status' => 'active']);
        $role = Role::query()->create(['tenant_id' => $tenant->id, 'name' => 'Branch Attendance', 'slug' => 'branch-attendance']);
        $role->permissions()->sync(Permission::query()->whereIn('name', ['attendance.approve', 'students.view'])->pluck('id'));
        $role->scopes()->create(['scope_type' => 'branch', 'scope_id' => $branch->id]);
        UserRole::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        app(TenantContext::class)->set($tenant);
        $permissions = app(PermissionService::class);
        $this->assertTrue($permissions->allows($user, 'attendance.approve', 'branch', $branch->id));
        $this->assertFalse($permissions->allows($user, 'attendance.approve', 'branch', $branch->id + 1));
        $student = $school->students()->create(['branch_id' => $branch->id, 'admission_number' => 'BR-1', 'first_name' => 'Maya']);
        $this->assertTrue($permissions->allowsResource($user, 'students.view', $student, 'branch'));
        $student->forceFill(['branch_id' => $branch->id + 1]);
        $this->assertFalse($permissions->allowsResource($user, 'students.view', $student, 'branch'));
    }

    public function test_user_without_role_management_permission_cannot_list_roles(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Restricted School', 'slug' => 'restricted-school']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Restricted School', 'slug' => 'restricted']);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);
        $this->actingAs($teacher)->getJson('/api/v1/roles')->assertForbidden();
    }
}
