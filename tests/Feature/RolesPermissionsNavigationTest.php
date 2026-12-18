<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\PortalNavigation;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RolesPermissionsNavigationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Navigation Test Tenant',
            'slug' => 'navigation-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'navigation-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    private function userFor(string $role, ?string $email = null): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $email ?? $role.'@example.test',
            'password' => 'password',
            'role' => $role,
            'school_id' => $role === 'super_admin' ? null : $this->school->id,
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

    public function test_platform_menu_items_are_distinct_and_separately_gated(): void
    {
        $roles = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->where('item_key', 'roles')
            ->first();
        $permissions = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->where('item_key', 'permissions')
            ->first();

        $this->assertNotNull($roles);
        $this->assertSame('Roles', $roles->label);
        $this->assertSame(['module' => 'roles', 'workspace' => 'platform'], json_decode($roles->params, true));
        $this->assertSame('roles.view', Permission::whereKey($roles->permission_id)->value('name'));

        $this->assertNotNull($permissions);
        $this->assertSame('Permissions', $permissions->label);
        $this->assertSame(['module' => 'permissions', 'workspace' => 'platform'], json_decode($permissions->params, true));
        $this->assertSame('permissions.view', Permission::whereKey($permissions->permission_id)->value('name'));

        $this->assertDatabaseMissing('workspace_menu_items', ['label' => 'Roles & permissions']);
        $this->assertDatabaseMissing('workspace_menu_items', ['item_key' => 'roles-permissions']);
        $this->assertDatabaseMissing('workspace_menu_items', ['portal' => 'platform_menu', 'label' => 'Roles & Permissions']);
        $this->assertDatabaseMissing('workspace_menu_items', ['portal' => 'platform_menu', 'item_key' => 'platform-roles-permissions']);
    }

    public function test_menu_visibility_follows_the_authenticated_users_permissions(): void
    {
        Route::middleware(['web', 'auth'])->get('/test-roles-permissions-menu', fn () => app(PortalNavigation::class)->groups('platform_menu', request()));

        $reviewerRole = Role::create(['name' => 'Reviewer', 'slug' => 'reviewer', 'is_system' => false]);
        DB::table('roles')->whereKey($reviewerRole->id)->update(['full_platform_access' => true]);
        foreach (['roles', 'permissions'] as $index => $key) {
            $itemId = DB::table('workspace_menu_items')
                ->where('portal', 'platform_menu')
                ->where('item_key', $key)
                ->value('id');
            DB::table('role_menu_items')->insert([
                'role_id' => $reviewerRole->id,
                'menu_item_id' => $itemId,
                'placement' => 'platform_menu',
                'position' => 900 + $index,
                'is_primary' => false,
            ]);
        }

        $user = $this->userFor('reviewer');

        $this->actingAs($user)->getJson('/test-roles-permissions-menu')
            ->assertOk()
            ->assertJsonMissing(['key' => 'roles'])
            ->assertJsonMissing(['key' => 'permissions']);

        $reviewerRole->permissions()->attach(Permission::where('name', 'roles.view')->firstOrFail());

        $this->actingAs($user)->getJson('/test-roles-permissions-menu')
            ->assertOk()
            ->assertJsonFragment(['key' => 'roles', 'label' => 'Roles'])
            ->assertJsonMissing(['key' => 'permissions']);

        $reviewerRole->permissions()->attach(Permission::where('name', 'permissions.view')->firstOrFail());

        $this->actingAs($user)->getJson('/test-roles-permissions-menu')
            ->assertOk()
            ->assertJsonFragment(['key' => 'roles', 'label' => 'Roles'])
            ->assertJsonFragment(['key' => 'permissions', 'label' => 'Permissions']);
    }

    public function test_super_admin_roles_and_permissions_pages_are_distinct(): void
    {
        $admin = $this->userFor('super_admin');

        $this->actingAs($admin)->get('/roles')
            ->assertOk()
            ->assertSee('Create role')
            ->assertDontSee('Permission catalogue')
            ->assertDontSee('Save permission');

        $this->actingAs($admin)->get('/permissions')
            ->assertOk()
            ->assertSee('Permission catalogue')
            ->assertSee('Create permission')
            ->assertDontSee('Create role');

        $this->actingAs($admin)->get('/roles-permissions')
            ->assertRedirect(route('super-admin.module', ['module' => 'roles']));

        $this->actingAs($admin)->get('/roles-permissions?edit_permission=7')
            ->assertRedirect(route('super-admin.module', ['module' => 'permissions', 'edit_permission' => 7]));
    }

    public function test_school_settings_roles_and_permissions_are_split_and_permission_gated(): void
    {
        $principal = $this->userFor('principal');

        // Without roles.view / permissions.view neither screen is reachable
        // and neither card is offered from Settings.
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'roles']))
            ->assertForbidden();
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'permissions']))
            ->assertForbidden();
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile']))
            ->assertOk()
            ->assertDontSee('<span>Roles</span>', false)
            ->assertDontSee('<span>Permissions</span>', false);

        // Granting only roles.view exposes Roles (screen, card and sidebar
        // item) while Permissions stays hidden and forbidden.
        $principalRoleId = Role::whereNull('tenant_id')->where('slug', 'principal')->value('id');
        DB::table('role_permissions')->insertOrIgnore([
            'role_id' => $principalRoleId,
            'permission_id' => Permission::where('name', 'roles.view')->value('id'),
        ]);

        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'roles']))
            ->assertOk()
            ->assertSee('Workspace roles')
            ->assertDontSee('Save permissions');
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'permissions']))
            ->assertForbidden();
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile']))
            ->assertOk()
            ->assertSee('<span>Roles</span>', false)
            ->assertDontSee('<span>Permissions</span>', false);

        // The legacy combined school screen redirects to the distinct one
        // the user may actually open.
        $this->actingAs($principal)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'roles-permissions']))
            ->assertRedirect(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'roles']));
    }

    public function test_settings_users_screen_paginates_staff_accounts(): void
    {
        $admin = $this->userFor('school_admin');

        for ($i = 1; $i <= 30; $i++) {
            $teacher = $this->userFor('teacher', sprintf('paged-%02d@example.test', $i));
            $teacher->forceFill(['name' => sprintf('Paged User %02d', $i)])->save();
        }

        $url = route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'users']);

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('31 users')
            ->assertSee('Paged User 01')
            ->assertDontSee('Paged User 30')
            ->assertSee('page=2', false);

        $this->actingAs($admin)
            ->get($url.'?page=2')
            ->assertOk()
            ->assertSee('Paged User 30')
            ->assertDontSee('Paged User 01');
    }
}
