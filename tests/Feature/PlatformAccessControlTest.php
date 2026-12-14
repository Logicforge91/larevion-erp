<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTenantMembershipMiddleware;
use App\Http\Middleware\ResolveTenantMiddleware;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MenuService;
use App\Support\PortalNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlatformAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_permission_catalogue_and_role_grants(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->post('/super-admin/permissions', ['name' => 'archive.review'])->assertRedirect();
        $permission = Permission::where('name', 'archive.review')->firstOrFail();
        $this->patch("/super-admin/permissions/{$permission->id}", ['description' => 'Review archives'])->assertRedirect();
        $this->post('/super-admin/roles', ['name' => 'Archivist', 'slug' => 'archivist', 'permissions' => [$permission->id]])->assertRedirect();
        $role = Role::where('slug', 'archivist')->firstOrFail();
        $this->get("/super-admin/roles?edit_role={$role->id}")->assertOk()->assertSee('archive.review')->assertSee('Save role');
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role->id, 'permission_id' => $permission->id]);
        $this->delete("/super-admin/permissions/{$permission->id}")->assertUnprocessable();
        $this->patch("/super-admin/roles/{$role->id}", ['name' => 'Archive reviewer'])->assertRedirect();
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role->id, 'permission_id' => $permission->id]);
        $this->delete("/super-admin/permissions/{$permission->id}")->assertRedirect();
        $this->delete("/super-admin/roles/{$role->id}")->assertRedirect();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
    }

    public function test_endpoint_changes_take_effect_and_missing_requirements_deny_access(): void
    {
        Route::middleware(['web', 'auth', 'permission'])->get('/test-access', fn () => 'Allowed');
        $user = User::factory()->create(['role' => 'catalogue_reviewer']);
        $role = Role::create(['name' => 'Catalogue reviewer', 'slug' => $user->role]);
        $permission = Permission::create(['name' => 'catalogue.review', 'module' => 'catalogue', 'action' => 'review']);
        $role->permissions()->attach($permission);
        $this->actingAs($user)->get('/test-access')->assertForbidden();

        $requirements = DB::table('route_permission_requirements');
        $requirements->insert(['endpoint' => 'GET test-access', 'permission_id' => Permission::where('name', 'marketplace.view')->firstOrFail()->id]);
        $this->get('/test-access')->assertForbidden();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->patch('/super-admin/access/endpoint', ['endpoint' => 'GET test-access', 'permissions' => [$permission->id]])->assertRedirect();
        $this->actingAs($user)->get('/test-access')->assertOk();
    }

    public function test_menu_changes_only_update_the_selected_role_and_placement(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $role = Role::where('slug', 'teacher')->firstOrFail();
        $menus = app(MenuService::class);
        $beforeQuickActions = $menus->getMenuTree('teacher', 'quick_actions');
        $beforeStudentNav = $menus->getMenuTree('student', 'nav');
        $grants = $role->permissions()->orderBy('permissions.id')->pluck('permissions.id')->all();
        $this->get("/super-admin/roles?edit_role={$role->id}")->assertOk()->assertSee('Sidebar menu for');
        $this->patch("/super-admin/roles/{$role->id}/menus", ['placement' => 'nav'])->assertRedirect();
        $this->assertSame([], $menus->getMenuTree('teacher', 'nav'));
        $this->assertSame($beforeQuickActions, $menus->getMenuTree('teacher', 'quick_actions'));
        $this->assertSame($beforeStudentNav, $menus->getMenuTree('student', 'nav'));
        $this->assertSame($grants, $role->permissions()->orderBy('permissions.id')->pluck('permissions.id')->all());
    }

    public function test_marketplace_menu_respects_permission_changes_and_direct_screen_access(): void
    {
        $role = Role::where('slug', 'principal')->firstOrFail();
        $role->permissions()->syncWithoutDetaching([Permission::where('name', 'marketplace.view')->firstOrFail()->id]);
        $buyer = User::factory()->create(['role' => 'principal']);
        $this->actingAs($buyer);
        Route::middleware(['web', 'auth'])->get('/test-marketplace-menu', fn () => app(PortalNavigation::class)->groups('marketplace', request()));
        $this->getJson('/test-marketplace-menu')->assertOk()->assertJsonFragment(['screen' => 'catalogue']);

        $item = DB::table('workspace_menu_items')->where('portal', 'marketplace')->where('item_key', 'catalogue')->first();
        $permission = Permission::create(['name' => 'catalogue.approved', 'module' => 'catalogue', 'action' => 'approved']);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->patch('/super-admin/access/menu-permission', ['item_id' => $item->id, 'permission_id' => $permission->id])->assertRedirect();
        $this->actingAs($buyer);
        $this->getJson('/test-marketplace-menu')->assertOk()->assertJsonMissing(['screen' => 'catalogue']);
        $this->withoutMiddleware([ResolveTenantMiddleware::class, EnsureTenantMembershipMiddleware::class]);
        $this->get('/marketplace/catalogue')->assertForbidden();
    }

    public function test_registered_endpoints_with_stored_requirements_run_permission_middleware(): void
    {
        $protected = DB::table('route_permission_requirements')->distinct()->pluck('endpoint')->flip();
        foreach (Route::getRoutes() as $route) {
            $endpoint = $route->methods()[0].' '.$route->uri();
            if ($protected->has($endpoint)) {
                $this->assertContains('permission', $route->middleware(), $endpoint);
            }
        }
    }

    public function test_document_upload_policy_can_be_changed_without_changing_the_request(): void
    {
        $actor = User::factory()->create(['role' => 'document_reviewer']);
        $role = Role::create(['name' => 'Reviewer', 'slug' => $actor->role]);
        $permission = Permission::create(['name' => 'review.submit', 'module' => 'review', 'action' => 'submit']);
        $role->permissions()->attach($permission);
        $request = new StoreDocumentRequest;
        $request->setUserResolver(fn (): User => $actor);
        $this->assertFalse($request->authorize());

        $key = 'ACTION '.StoreDocumentRequest::class.'::authorize / documents upload';
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->patch('/super-admin/access/endpoint', ['endpoint' => $key, 'permissions' => [$permission->id]])->assertRedirect();
        $this->assertTrue($request->authorize());
        DB::table('route_permission_requirements')->where('endpoint', $key)->delete();
        $this->assertFalse($request->authorize());
    }

    public function test_school_admin_cannot_manage_platform_access(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'school_admin']));
        $this->get('/super-admin/roles-permissions')->assertForbidden();
        $this->post('/super-admin/roles', ['name' => 'Example', 'slug' => 'example'])->assertForbidden();
        $this->post('/super-admin/permissions', ['name' => 'example.view'])->assertForbidden();
    }
}
