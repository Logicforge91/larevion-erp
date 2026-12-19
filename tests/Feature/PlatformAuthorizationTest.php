<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use App\Policies\TenantPolicy;
use App\Services\PermissionService;
use App\Support\PortalNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_role_can_open_only_the_granted_platform_module(): void
    {
        $user = $this->createPlatformUser(['roles.view']);

        $this->actingAs($user)
            ->get('/roles')
            ->assertOk();

        $this->actingAs($user)
            ->get('/permissions')
            ->assertForbidden();
    }

    public function test_platform_role_cannot_bypass_api_permission_by_typing_the_url(): void
    {
        $user = $this->createPlatformUser(['roles.view']);

        $this->actingAs($user)
            ->getJson('/api/v1/platform/dashboard')
            ->assertForbidden();
    }

    public function test_platform_navigation_uses_the_same_explicit_permission_check(): void
    {
        $user = $this->createPlatformUser(['roles.view']);
        $rolesMenuItemId = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->where('item_key', 'platform.roles-permissions')
            ->value('id');

        DB::table('role_menu_items')->insert([
            'role_id' => DB::table('roles')->where('slug', 'platform_reviewer')->value('id'),
            'menu_item_id' => $rolesMenuItemId,
            'placement' => 'platform_menu',
            'position' => 1,
            'is_primary' => true,
        ]);

        $this->actingAs($user);
        $navigation = app(PortalNavigation::class)->groups('platform_menu', request());

        $this->assertSame(
            ['platform.roles-permissions'],
            collect($navigation)->flatMap(fn (array $group): array => $group['items'])->pluck('key')->all(),
        );
    }

    public function test_platform_tenant_policy_requires_the_platform_permission(): void
    {
        $user = $this->createPlatformUser([]);
        $policy = app(TenantPolicy::class);

        $this->assertFalse($policy->viewAny($user));

        DB::table('role_permissions')->insert([
            'role_id' => DB::table('roles')->where('slug', 'platform_reviewer')->value('id'),
            'permission_id' => Permission::where('name', 'platform.tenants.view')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(PermissionService::class)->clear($user, 0);
        $this->assertTrue($policy->viewAny($user));
    }

    /** @param  list<string>  $permissions */
    private function createPlatformUser(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Platform Reviewer',
            'slug' => 'platform_reviewer',
            'tenant_id' => null,
            'is_system' => false,
            'full_platform_access' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permissionIds = Permission::query()->whereIn('name', $permissions)->pluck('id');
        foreach ($permissionIds as $permissionId) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return User::factory()->create([
            'role' => 'platform_reviewer',
            'school_id' => null,
        ]);
    }
}
