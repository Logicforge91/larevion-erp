<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SchoolManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_super_admin_dashboard_renders_the_control_center_navigation(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Platform overview')
            ->assertSee('Workspace navigation')
            ->assertSee('Quick actions')
            ->assertSee(route('super-admin.schools'))
            ->assertSee(route('super-admin.module', ['module' => 'notifications']));
    }

    public function test_school_directory_keeps_the_create_school_form_connected_to_its_store_route(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('super-admin.schools'))
            ->assertOk()
            ->assertSee(route('super-admin.schools.directory.store'))
            ->assertSee('Create school');
    }

    public function test_branches_workspace_renders_the_create_branch_form_in_a_modal(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('super-admin.module', ['module' => 'branches']))
            ->assertOk()
            ->assertSee('data-modal-open="branch-create"', false)
            ->assertSee('data-branch-create-open', false)
            ->assertSee('data-branch-create-modal', false)
            ->assertSee('data-action-confirm-modal', false)
            ->assertSee(route('super-admin.branches.store'))
            ->assertSee('Create branch');
    }

    public function test_super_admin_settings_workspace_renders_platform_overview_and_feature_catalogue(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('super-admin.module', ['module' => 'settings']))
            ->assertOk()
            ->assertSee('Platform configuration')
            ->assertSee('Feature catalogue')
            ->assertSee('Active workspaces')
            ->assertSee(route('super-admin.module', ['module' => 'plans']));
    }

    public function test_school_directory_renders_rejected_schools_without_a_missing_status_label_error(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        School::factory()->create(['name' => 'Rejected Academy', 'status' => 'rejected']);

        $this->actingAs($admin)
            ->get(route('super-admin.schools'))
            ->assertOk()
            ->assertSee('Rejected Academy')
            ->assertSee('Rejected');
    }

    public function test_super_admin_can_create_and_update_a_directory_school_with_a_school_admin(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('super-admin.schools.directory.store'), [
                'name' => 'Directory Academy',
                'email' => 'directory@example.com',
                'status' => 'active',
                'branch_name' => 'Main Campus',
                'branch_code' => 'MAIN',
                'admin_name' => 'Directory Administrator',
                'admin_email' => 'directory-admin@example.com',
                'admin_password' => 'DirectoryAdmin@123',
                'admin_password_confirmation' => 'DirectoryAdmin@123',
            ])
            ->assertRedirect();

        $school = School::withoutGlobalScopes()->where('name', 'Directory Academy')->firstOrFail();
        $branch = Branch::withoutGlobalScopes()->where('school_id', $school->id)->firstOrFail();
        $schoolAdmin = User::withoutGlobalScopes()->where('email', 'directory-admin@example.com')->firstOrFail();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'Main Campus']);
        $this->assertDatabaseHas('users', ['id' => $schoolAdmin->id, 'school_id' => $school->id, 'role' => 'school_admin']);

        $this->post(route('school-admin.login.store'), [
            'login' => 'directory-admin@example.com',
            'password' => 'DirectoryAdmin@123',
            'school_slug' => $school->slug,
        ])->assertRedirect();
        $this->assertAuthenticatedAs($schoolAdmin);

        $this->actingAs($admin)
            ->patch(route('super-admin.schools.update', ['id' => $school->id]), [
                'name' => 'Updated Academy',
                'email' => 'updated@example.com',
                'status' => 'inactive',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'name' => 'Updated Academy', 'status' => 'inactive']);

        $this->actingAs($admin)
            ->patch(route('super-admin.branches.update', ['id' => $branch->id]), [
                'name' => 'North Campus',
                'code' => 'NORTH',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'North Campus', 'code' => 'NORTH']);

        $directory = route('super-admin.schools');
        $this->actingAs($admin)
            ->from($directory)
            ->delete(route('super-admin.schools.destroy', ['id' => $school->id]))
            ->assertRedirect($directory)
            ->assertSessionHasErrors(['school' => 'This school has a provisioned workspace. Set its status to inactive or suspended instead.']);

        $this->assertModelExists($school);
        $this->assertModelExists($branch);
    }

    public function test_super_admin_can_create_a_school_user_with_a_school_connection(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('super-admin.schools.directory.store'), [
                'name' => 'Connected Academy',
                'status' => 'active',
                'admin_name' => 'Initial Administrator',
                'admin_email' => 'initial-admin@example.com',
                'admin_password' => 'InitialAdmin@123',
                'admin_password_confirmation' => 'InitialAdmin@123',
            ])
            ->assertRedirect();

        $school = School::withoutGlobalScopes()->where('name', 'Connected Academy')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('super-admin.users.store'), [
                'name' => 'Connected Teacher',
                'email' => 'connected-teacher@example.com',
                'role' => 'teacher',
                'school_id' => $school->id,
                'password' => 'ConnectedTeacher@123',
                'password_confirmation' => 'ConnectedTeacher@123',
            ])
            ->assertRedirect();

        $teacher = User::withoutGlobalScopes()->where('email', 'connected-teacher@example.com')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'school_id' => $school->id,
            'role' => 'teacher',
        ]);
        $this->assertDatabaseHas('tenant_memberships', [
            'tenant_id' => $school->tenant_id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $this->post(route('teacher.login.store'), [
            'login' => 'connected-teacher@example.com',
            'password' => 'ConnectedTeacher@123',
            'school_slug' => $school->slug,
        ])->assertRedirect();
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_super_admin_must_select_a_school_for_a_school_user(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('super-admin.module', ['module' => 'users']))
            ->post(route('super-admin.users.store'), [
                'name' => 'Unassigned Teacher',
                'email' => 'unassigned-teacher@example.com',
                'role' => 'teacher',
                'password' => 'UnassignedTeacher@123',
                'password_confirmation' => 'UnassignedTeacher@123',
            ])
            ->assertRedirect(route('super-admin.module', ['module' => 'users']))
            ->assertSessionHasErrors('school_id');
    }

    public function test_super_admin_is_redirected_when_deleting_a_school_with_a_provisioned_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $tenant = Tenant::query()->create(['name' => 'Protected workspace', 'slug' => 'protected-workspace', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);

        $directory = route('super-admin.schools');
        $response = $this->actingAs($admin)
            ->from($directory)
            ->delete(route('super-admin.schools.destroy', ['id' => $school->id]));

        $response
            ->assertRedirect($directory)
            ->assertSessionHasErrors(['school' => 'This school has a provisioned workspace. Set its status to inactive or suspended instead.']);
        $this->assertModelExists($school);

        $this->actingAs($admin)
            ->get($directory)
            ->assertOk()
            ->assertSee('Delete unavailable: This school has a provisioned workspace. Set its status to inactive or suspended instead.');
    }

    public function test_non_super_admin_cannot_change_the_school_directory(): void
    {
        $user = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($user)
            ->post(route('super-admin.schools.directory.store'), [
                'name' => 'Unauthorized Academy',
                'status' => 'active',
            ])
            ->assertForbidden();
    }
}
