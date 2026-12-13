<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every implemented Operations module must be reachable from the sidebar
 * for the workspaces whose role can view it, and the matching *.view
 * permission must be granted to that role so the menu does not dead-end
 * in a 403. Menus are DB-backed (workspace_menu_items seeded by
 * 2026_12_13_145113 / 2026_12_13_145511); config nav is only a fallback.
 */
class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function operationsModulesFor(string $workspace): array
    {
        $rows = DB::table('role_menu_items')
            ->join('roles', 'roles.id', '=', 'role_menu_items.role_id')
            ->join('workspace_menu_items', 'workspace_menu_items.id', '=', 'role_menu_items.menu_item_id')
            ->whereNull('roles.tenant_id')
            ->where('roles.slug', $workspace)
            ->where('role_menu_items.placement', 'nav')
            ->where('workspace_menu_items.route', 'school-admin.operations.index')
            ->pluck('workspace_menu_items.params');

        return $rows
            ->map(fn ($params) => is_string($params) ? (json_decode($params, true)['module'] ?? '') : ($params['module'] ?? ''))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $expected
     */
    private function assertWorkspaceHasModules(string $workspace, array $expected): void
    {
        $modules = $this->operationsModulesFor($workspace);
        foreach ($expected as $module) {
            $this->assertContains($module, $modules, "{$workspace} sidebar is missing the {$module} menu.");
        }
    }

    private function assertRoleCanView(string $role, string $permission): void
    {
        $granted = DB::table('role_permissions')
            ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('roles.slug', $role)
            ->where('permissions.name', $permission)
            ->exists();

        $this->assertTrue($granted, "Role {$role} is not granted {$permission}.");
    }

    public function test_school_admin_sidebar_covers_all_implemented_modules(): void
    {
        $this->assertWorkspaceHasModules('school_admin', [
            'library', 'transport', 'payroll', 'inventory', 'hostel',
            'hr', 'front-office', 'communication', 'health', 'events',
        ]);
    }

    public function test_principal_sidebar_covers_implemented_modules(): void
    {
        $this->assertWorkspaceHasModules('principal', [
            'hr', 'front-office', 'events', 'library', 'transport',
            'hostel', 'inventory', 'health', 'communication',
        ]);
        // Payroll stays intentionally out of the principal workspace.
        $this->assertNotContains('payroll', $this->operationsModulesFor('principal'));
    }

    public function test_school_owner_sidebar_covers_implemented_modules_with_view_grants(): void
    {
        $modules = ['hr', 'payroll', 'front-office', 'events', 'library', 'transport', 'hostel', 'inventory', 'health', 'communication'];
        $this->assertWorkspaceHasModules('school_owner', $modules);
        foreach ($modules as $module) {
            $this->assertRoleCanView('school_owner', "{$module}.view");
        }
    }

    public function test_accountant_hr_librarian_and_transport_sidebars_cover_their_modules(): void
    {
        $this->assertWorkspaceHasModules('accountant', ['payroll', 'inventory', 'communication']);
        $this->assertRoleCanView('accountant', 'payroll.view');
        $this->assertRoleCanView('accountant', 'inventory.view');

        $this->assertWorkspaceHasModules('hr', ['communication', 'front-office', 'events']);
        $this->assertRoleCanView('hr', 'events.view');
        $this->assertRoleCanView('hr', 'front-office.view');

        $this->assertWorkspaceHasModules('librarian', ['library', 'communication']);
        $this->assertRoleCanView('librarian', 'communication.view');
        $this->assertRoleCanView('librarian', 'reports.view');

        $this->assertWorkspaceHasModules('transport_manager', ['transport', 'communication']);
        $this->assertRoleCanView('transport_manager', 'communication.view');
        $this->assertRoleCanView('transport_manager', 'reports.view');
    }

    public function test_every_sidebar_entry_target_route_exists(): void
    {
        $routes = DB::table('workspace_menu_items')->where('is_active', true)->pluck('route')->unique();
        $this->assertNotEmpty($routes);

        foreach ($routes as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "Sidebar menu item targets missing route {$routeName}."
            );
        }
    }
}
