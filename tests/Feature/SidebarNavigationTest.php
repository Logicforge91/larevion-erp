<?php

namespace Tests\Feature;

use App\Support\WorkspaceRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every implemented Operations module must be reachable from the sidebar
 * (config/edunexa.php nav, rendered by components/edunexa/sidebar) for the
 * workspaces whose role can view it, and the matching *.view permission
 * must be granted to that role so the menu does not dead-end in a 403.
 */
class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function operationsModulesFor(string $workspace): array
    {
        $nav = WorkspaceRegistry::edunexaWorkspace($workspace)['nav'] ?? [];

        return collect($nav)
            ->filter(fn (array $item): bool => ($item['route'] ?? null) === 'school-admin.operations.index')
            ->map(fn (array $item): string => (string) ($item['params']['module'] ?? ''))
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
        foreach (WorkspaceRegistry::edunexaWorkspaces() as $key => $workspace) {
            foreach ($workspace['nav'] ?? [] as $item) {
                $this->assertTrue(
                    Route::has($item['route']),
                    "Workspace {$key} nav item {$item['label']} targets missing route {$item['route']}."
                );
            }
        }
    }
}
