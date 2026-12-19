<?php

namespace Tests\Feature;

use App\Models\PlanFeature;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\MenuService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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
            ->where('workspace_menu_items.route', 'super-admin.module')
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

    private function schoolOwnerForSidebarSmokeTest(): User
    {
        $tenant = Tenant::create([
            'name' => 'Sidebar Test Tenant',
            'slug' => 'sidebar-test',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Sidebar Test School',
            'tenant_id' => $tenant->id,
            'slug' => 'sidebar-test-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);

        $plan = SubscriptionPlan::create([
            'code' => 'sidebar-test-plan',
            'name' => 'Sidebar Test Plan',
            'monthly_price' => 1000,
            'annual_price' => 10000,
            'currency' => 'INR',
            'trial_days' => 30,
            'is_active' => true,
        ]);
        foreach (['payroll', 'transport'] as $feature) {
            PlanFeature::create([
                'subscription_plan_id' => $plan->id,
                'feature' => $feature,
                'enabled' => true,
            ]);
        }
        Subscription::forceCreate([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_interval' => 'monthly',
        ]);

        $owner = User::forceCreate([
            'name' => 'Sidebar Test Owner',
            'email' => 'sidebar-owner@example.test',
            'password' => 'password',
            'role' => 'school_owner',
            'school_id' => $school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);

        return $owner;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function flattenSidebarLinks(array $items): array
    {
        $links = [];
        foreach ($items as $item) {
            if (isset($item['href'])) {
                $links[] = $item;
            }
            if (isset($item['children']) && is_array($item['children'])) {
                $links = [...$links, ...$this->flattenSidebarLinks($item['children'])];
            }
        }

        return $links;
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

    public function test_school_owner_sidebar_links_are_reachable_without_permission_denied(): void
    {
        $owner = $this->schoolOwnerForSidebarSmokeTest();

        Route::middleware(['web', 'auth'])->get('/__sidebar-navigation-test', function (Request $request) {
            return response()->json(app(MenuService::class)->getWorkspaceNavigation('school_owner', $request));
        });

        $navigation = $this->actingAs($owner)
            ->getJson('/__sidebar-navigation-test')
            ->assertOk()
            ->json();
        $links = $this->flattenSidebarLinks($navigation['nav'] ?? []);

        $this->assertNotEmpty($links);
        foreach ($links as $link) {
            $response = $this->actingAs($owner)->get($link['href']);

            $this->assertSame(
                200,
                $response->status(),
                "Sidebar link {$link['label']} ({$link['href']}) is not reachable.",
            );
        }
    }
}
