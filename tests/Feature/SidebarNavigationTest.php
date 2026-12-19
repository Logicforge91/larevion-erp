<?php

namespace Tests\Feature;

use App\Models\PlanFeature;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Services\MenuService;
use App\Support\PortalNavigation;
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
            'library', 'transport', 'inventory', 'hostel',
            'hr', 'communication', 'reports',
        ]);
    }

    public function test_principal_sidebar_covers_implemented_modules(): void
    {
        $this->assertWorkspaceHasModules('principal', [
            'lms', 'hr', 'help-desk', 'events', 'communication', 'reports',
        ]);
        // Payroll stays intentionally out of the principal workspace.
        $this->assertNotContains('payroll', $this->operationsModulesFor('principal'));
    }

    public function test_school_owner_sidebar_covers_implemented_modules_with_view_grants(): void
    {
        $modules = ['hr', 'payroll', 'reports'];
        $this->assertWorkspaceHasModules('school_owner', $modules);
        foreach ($modules as $module) {
            $this->assertRoleCanView('school_owner', $module === 'reports' ? 'reports.view' : "{$module}.view");
        }
    }

    public function test_accountant_hr_librarian_and_transport_sidebars_cover_their_modules(): void
    {
        $this->assertWorkspaceHasModules('accountant', ['payroll', 'inventory', 'reports']);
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

    /**
     * @return array{tenant: Tenant, school: School}
     */
    private function createAllRoleSidebarContext(): array
    {
        $tenant = Tenant::create([
            'name' => 'All Role Sidebar Tenant',
            'slug' => 'all-role-sidebar',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'All Role Sidebar School',
            'tenant_id' => $tenant->id,
            'slug' => 'all-role-sidebar-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);

        $plan = SubscriptionPlan::create([
            'code' => 'all-role-sidebar-plan',
            'name' => 'All Role Sidebar Plan',
            'monthly_price' => 1000,
            'annual_price' => 10000,
            'currency' => 'INR',
            'trial_days' => 30,
            'is_active' => true,
        ]);
        foreach (['admissions', 'attendance', 'examinations', 'finance', 'lms', 'payroll', 'students', 'transport'] as $feature) {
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

        return ['tenant' => $tenant, 'school' => $school];
    }

    private function createSidebarUser(string $role, Tenant $tenant, School $school): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' Sidebar User',
            'email' => "sidebar-{$role}@example.test",
            'password' => 'password',
            'role' => $role,
            'school_id' => in_array($role, ['super_admin', 'vendor'], true) ? null : $school->id,
            'is_active' => true,
        ]);

        if (! in_array($role, ['super_admin', 'vendor'], true)) {
            TenantMembership::forceCreate([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role' => $role,
                'status' => 'active',
            ]);
        }

        if ($role === 'vendor') {
            Vendor::forceCreate([
                'user_id' => $user->id,
                'business_name' => 'All Role Sidebar Vendor',
                'slug' => 'all-role-sidebar-vendor',
                'email' => $user->email,
                'status' => 'approved',
            ]);
        }

        return $user;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sidebarLinksFor(User $user): array
    {
        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(fn (): User => $user);

        if ($user->role === 'super_admin') {
            $groups = app(PortalNavigation::class)->groups('platform_menu', $request);
            $items = collect($groups)->flatMap(fn (array $group): array => $group['items'] ?? [])->all();

            return $this->flattenSidebarLinks($items);
        }

        if ($user->role === 'vendor') {
            $groups = app(PortalNavigation::class)->groups('vendor', $request);
            $items = collect($groups)->flatMap(fn (array $group): array => $group['items'] ?? [])->all();

            return $this->flattenSidebarLinks($items);
        }

        $navigation = app(MenuService::class)->getWorkspaceNavigation($user->role, $request);

        return $this->flattenSidebarLinks($navigation['nav'] ?? []);
    }

    public function test_every_role_sidebar_link_is_routable_and_not_forbidden(): void
    {
        ['tenant' => $tenant, 'school' => $school] = $this->createAllRoleSidebarContext();

        foreach ([
            'super_admin', 'school_owner', 'school_admin', 'principal', 'teacher',
            'student', 'parent', 'accountant', 'hr', 'librarian',
            'transport_manager', 'vendor',
        ] as $role) {
            $user = $this->createSidebarUser($role, $tenant, $school);
            $links = $this->sidebarLinksFor($user);

            $this->assertNotEmpty($links, "{$role} sidebar has no visible links.");
            foreach ($links as $link) {
                $this->assertTrue(
                    Route::has($link['route']),
                    "{$role} sidebar link {$link['label']} targets missing route {$link['route']}."
                );

                $response = $this->followingRedirects()->actingAs($user)->get($link['href']);

                $this->assertSame(
                    200,
                    $response->status(),
                    "{$role} sidebar link {$link['label']} ({$link['href']}) returned {$response->status()}. "
                    .mb_substr(strip_tags($response->getContent()), 0, 1000)
                );
            }
        }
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
        $hrefs = array_column($links, 'href');
        $this->assertCount(count(array_unique($hrefs)), $hrefs, 'School owner navigation contains duplicate destinations.');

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
