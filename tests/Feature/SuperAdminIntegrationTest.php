<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MenuService;
use App\Services\PermissionService;
use App\Services\SuperAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role as SpatieRole;
use Tests\TestCase;

class SuperAdminIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        app(SuperAdminService::class)->ensureRole();
        $user->assignRole(SuperAdminService::ROLE);

        return $user;
    }

    public function test_super_admin_has_platform_access(): void
    {
        $user = $this->createSuperAdmin();

        $this->assertTrue(app(PermissionService::class)->hasPlatformAccess($user));
    }

    public function test_super_admin_auto_grants_arbitrary_permission(): void
    {
        $user = $this->createSuperAdmin();

        $this->assertTrue(app(PermissionService::class)->allows($user, 'nonexistent.permission'));
        $this->assertTrue(app(PermissionService::class)->allowsAnyScope($user, 'nonexistent.permission'));
    }

    public function test_super_admin_gate_bypass(): void
    {
        $user = $this->createSuperAdmin();

        $this->actingAs($user);
        $this->assertTrue(Gate::allows('manage anything'));
    }

    public function test_super_admin_sees_menus(): void
    {
        $user = $this->createSuperAdmin();
        $this->actingAs($user);

        $menus = app(MenuService::class)->getWorkspaceNavigation('super_admin', request());
        $this->assertSame(['nav', 'quickActions'], array_keys($menus));
        $this->assertNotEmpty($menus['nav'] ?? []);
    }

    public function test_super_admin_quick_actions_do_not_repeat_the_same_label_and_destination(): void
    {
        $user = $this->createSuperAdmin();
        $this->actingAs($user);

        $quickActions = app(MenuService::class)->getWorkspaceNavigation('super_admin', request())['quickActions'];
        $keys = collect($quickActions)->map(fn (array $action): string => strtolower(trim((string) $action['label'])).'|'.$action['href']);

        $this->assertCount($keys->unique()->count(), $keys);
    }

    public function test_non_super_admin_denied_platform_access(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->assertFalse(app(PermissionService::class)->hasPlatformAccess($user));
    }

    public function test_super_admin_role_has_no_explicit_permissions(): void
    {
        $this->createSuperAdmin();

        $role = SpatieRole::where('name', 'super_admin')->where('guard_name', 'web')->first();
        $this->assertNotNull($role);
        $this->assertSame(0, DB::table('role_has_permissions')->where('role_id', $role->id)->count());
    }
}
