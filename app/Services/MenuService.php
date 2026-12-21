<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Role;
use App\Models\RoleMenuItem;
use App\Models\RoutePermissionRequirement;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Support\TenantCache;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class MenuService
{
    /** @var list<string> Roles whose navigation is maintained by the canonical role catalogue. */
    private const CANONICAL_NAVIGATION_ROLES = [
        'super_admin',
        'school_owner',
        'school_admin',
        'principal',
        'teacher',
        'student',
        'parent',
        'accountant',
        'hr',
        'librarian',
        'transport_manager',
        'vendor',
    ];

    /** @var array<string, list<string>> */
    private array $routePermissionCache = [];

    private const MENU_ITEMS_TTL_MINUTES = 10;

    /** Platform-scoped TenantCache group whose version keys the menu trees. */
    private const MENU_GROUP = 'menu-items';

    public function __construct(private readonly TenantCache $tenantCache) {}

    /**
     * Invalidate every cached menu tree by advancing the shared version
     * counter. Called by all menu mutators below; the 10-minute TTL is the
     * backstop for writers that bypass this service.
     */
    public function bumpNavigationVersion(): void
    {
        $this->tenantCache->bumpVersionForScope('platform', self::MENU_GROUP);
    }

    /** @return array{nav: array, quickActions: array} */
    public function getWorkspaceNavigation(string $role, Request $request): array
    {
        $user = $request->user() ?? Auth::user();
        $platformWorkspace = $role === 'super_admin'
            && $user
            && app(AuthorizationService::class)->hasPlatformAccess($user);
        abort_unless($user && ($platformWorkspace || app(PermissionService::class)->hasRoleForTenant($user, $role)), 403);

        $menuItems = $this->getMenuItemsForRole($role, $user);
        $groups = ['nav' => [], 'quick_actions' => []];

        foreach ($menuItems as $item) {
            $route = Route::getRoutes()->getByName($item['route']);
            if (! $route || ! isset($groups[$item['placement']])) {
                continue;
            }

            // Visibility is DB-driven only: the role->menu assignment
            // (role_menu_items), the menu item's own permission
            // (workspace_menu_items.permission_id) and the endpoint's
            // route_permission_requirements rows. Static route middleware
            // values (role slug lists, module.permission conventions) are
            // deliberately not consulted here; they remain server-side
            // route protection only.
            $permissions = [];
            if (! empty($item['permission'])) {
                $permissions[] = $item['permission'];
            }

            if ($this->routeUsesPermissionMiddleware($route)) {
                $policy = $this->getRoutePermissions($route);
                if ($policy === []) {
                    continue;
                }
                array_push($permissions, ...$policy);
            }

            $item['requiredPermissions'] = $permissions;
            $groups[$item['placement']][] = $item;
        }

        $required = collect($groups)->flatten(1)->pluck('requiredPermissions')->flatten()->unique()->values()->all();
        $allowed = $platformWorkspace
            ? app(PermissionService::class)->allowedPlatformNavigationPermissions($user, $required)
            : app(PermissionService::class)->allowedNavigationPermissions($user, $required);

        foreach ($groups as $group => $items) {
            $groups[$group] = $this->buildLinks($items, $request, $allowed, WorkspaceRegistry::edunexaKeyForRole($role));
        }

        if (in_array($role, self::CANONICAL_NAVIGATION_ROLES, true)) {
            $groups['nav'] = $this->deduplicateNavigationItems($groups['nav']);
        }
        $groups['quick_actions'] = $this->deduplicateQuickActions($groups['quick_actions']);

        // Build tree structure for nav items
        if (isset($groups['nav'])) {
            $groups['nav'] = $this->buildMenuTree($groups['nav']);
        }

        return [
            'nav' => $groups['nav'],
            'quickActions' => $groups['quick_actions'],
        ];
    }

    /**
     * Remove duplicate quick actions that can exist while legacy and current
     * menu assignments are both present. Labels are normalized so a casing
     * difference does not render the same destination twice.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function deduplicateQuickActions(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            $label = preg_replace('/\s+/', ' ', strtolower(trim((string) ($item['label'] ?? '')))) ?: '';
            $key = $label.'|'.($item['href'] ?? '');

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    /**
     * Keep one sidebar entry for each destination. Legacy menu assignments
     * can use different labels for the same URL, which still renders as a
     * duplicate navigation item for the user.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function deduplicateNavigationItems(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            $label = preg_replace('/\s+/', ' ', strtolower(trim((string) ($item['label'] ?? '')))) ?: '';
            $href = trim((string) ($item['href'] ?? ''));
            $key = $href !== '' ? $href : $label;

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    private function buildMenuTree(array $items): array
    {
        // Group by section
        $sectioned = [];
        $ungrouped = [];

        foreach ($items as $item) {
            if (! empty($item['section'])) {
                $sectioned[$item['section']][] = $item;
            } else {
                $ungrouped[] = $item;
            }
        }

        $result = [];

        // Add ungrouped items first
        foreach ($ungrouped as $item) {
            $result[] = $item;
        }

        // Add sectioned items, building parent-child relationships
        foreach ($sectioned as $section => $sectionItems) {
            $itemMap = [];
            $rootItems = [];

            // Create map of items by item_key
            foreach ($sectionItems as $item) {
                $key = $item['item_key'] ?? $item['label'];
                $itemMap[$key] = [
                    ...$item,
                    'children' => [],
                ];
            }

            // Build tree
            foreach ($sectionItems as $item) {
                $key = $item['item_key'] ?? $item['label'];
                $parentKey = $item['parent_label'] ?? null;

                if ($parentKey && isset($itemMap[$parentKey])) {
                    $itemMap[$parentKey]['children'][] = $itemMap[$key];
                } else {
                    $rootItems[] = $itemMap[$key];
                }
            }

            // Add root items with section info
            foreach ($rootItems as $rootItem) {
                $rootItem['section'] = $section;
                $result[] = $rootItem;
            }
        }

        return $result;
    }

    private function getMenuItemsForRole(string $role, ?User $user = null): array
    {
        // Raw assigned items are request-independent (permission filtering and
        // link building still run per request in getWorkspaceNavigation), so
        // they are safe to cache per role + platform/standard variant.
        $isSuperAdmin = $role === 'super_admin' || (is_object($user) && app(SuperAdminService::class)->isSuperAdmin($user));
        $variant = $isSuperAdmin ? 'platform' : 'standard';

        return $this->tenantCache->rememberForScope(
            'platform',
            self::MENU_GROUP,
            now()->addMinutes(self::MENU_ITEMS_TTL_MINUTES),
            fn (): array => $this->getMenuItemsForRoleUncached($role, $user),
            [$role, $variant],
        );
    }

    private function getMenuItemsForRoleUncached(string $role, ?User $user = null): array
    {
        $isSuperAdmin = $role === 'super_admin' || (is_object($user) && app(SuperAdminService::class)->isSuperAdmin($user));

        if ($isSuperAdmin) {
            $superAdminRole = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', 'super_admin')->first();
            if (! $superAdminRole) {
                return [];
            }

            $items = RoleMenuItem::query()
                ->with(['menuItem.permission'])
                ->where('role_id', $superAdminRole->id)
                ->orderBy('role_menu_items.position')
                ->get()
                ->filter(fn (RoleMenuItem $assignment): bool => $assignment->menuItem?->is_active === true)
                ->sortBy(fn (RoleMenuItem $assignment): int => (int) ($assignment->menuItem?->sort_order ?? 0))
                ->values();

            return $items->map(function ($item) {
                return [
                    'label' => $item->menuItem->label,
                    'icon' => $item->menuItem->icon,
                    'route' => $item->menuItem->route,
                    'params' => $item->menuItem->params ?? [],
                    'permission' => $item->menuItem->permission?->name,
                    'permission_id' => $item->menuItem->permission_id,
                    'placement' => $item->placement,
                    'position' => $item->position,
                    'primary' => (bool) $item->is_primary,
                    'section' => $item->menuItem->section,
                    'parent_label' => $item->menuItem->parent_label,
                    'item_key' => $item->menuItem->item_key,
                    'portal' => $item->menuItem->portal,
                ];
            })->toArray();
        }

        $roleModel = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', $role)->first();
        if (! $roleModel) {
            return [];
        }

        $items = RoleMenuItem::query()
            ->with(['menuItem.permission'])
            ->where('role_id', $roleModel->id)
            ->orderBy('role_menu_items.position')
            ->get()
            ->filter(fn (RoleMenuItem $assignment): bool => $assignment->menuItem?->is_active === true)
            ->sortBy(fn (RoleMenuItem $assignment): int => (int) ($assignment->menuItem?->sort_order ?? 0))
            ->values();

        return $items->map(function ($item) {
            return [
                'label' => $item->menuItem->label,
                'icon' => $item->menuItem->icon,
                'route' => $item->menuItem->route,
                'params' => $item->menuItem->params ?? [],
                'permission' => $item->menuItem->permission?->name,
                'permission_id' => $item->menuItem->permission_id,
                'placement' => $item->placement,
                'position' => $item->position,
                'primary' => (bool) $item->is_primary,
                'section' => $item->menuItem->section,
                'parent_label' => $item->menuItem->parent_label,
                'item_key' => $item->menuItem->item_key,
                'portal' => $item->menuItem->portal,
            ];
        })->toArray();
    }

    private function routeUsesPermissionMiddleware($route): bool
    {
        foreach ($route->middleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'permission')) {
                return true;
            }
        }

        return false;
    }

    private function getRoutePermissions($route): array
    {
        $endpoint = $route->methods()[0].' '.$route->uri();

        return $this->routePermissionCache[$endpoint] ??= RoutePermissionRequirement::query()
            ->with('permission:id,name')
            ->where('endpoint', $endpoint)
            ->get()
            ->pluck('permission.name')
            ->filter()
            ->values()
            ->all();
    }

    private function buildLinks(array $items, Request $request, array $allowed, ?string $workspaceKey = null): array
    {
        $links = [];

        foreach ($items as $item) {
            if (! Route::has($item['route'])) {
                continue;
            }

            $requiredPermissions = $item['requiredPermissions'] ?? [];
            if (array_diff($requiredPermissions, $allowed)) {
                continue;
            }

            unset($item['requiredPermissions']);
            $params = $item['params'] ?? [];
            // Canonical workspace pattern: every authenticated app link
            // carries ?workspace=<the signed-in user's workspace key>.
            // Seeded dashboard items already declare it; other items get
            // it appended here so nav URLs are consistent app-wide.
            $hrefParams = $params;
            $linkWorkspaceKey = $request->query('workspace') ?: $workspaceKey ?: WorkspaceRegistry::workspaceKeyForUser($request->user());
            if ($linkWorkspaceKey !== null && ! array_key_exists('workspace', $hrefParams)) {
                $hrefParams['workspace'] = $linkWorkspaceKey;
            }
            $item['href'] = route($item['route'], $hrefParams, false);
            $item['isActive'] = $request->routeIs($item['route']);
            if ($item['isActive']) {
                foreach ($hrefParams as $key => $value) {
                    $actual = $request->route($key);
                    if ($actual === null) {
                        // Menu filters such as workspace and role are query
                        // parameters, while module is a route segment.
                        $actual = $request->query($key);
                    }
                    if ($actual === null && $key === 'workspace') {
                        $actual = $linkWorkspaceKey;
                    }
                    if ($actual !== $value) {
                        $item['isActive'] = false;
                        break;
                    }
                }
            }
            $links[] = $item;
        }

        return $links;
    }

    public function getPortalNavigation(string $portal, Request $request): array
    {
        $user = $request->user() ?? Auth::user();
        if (! $user) {
            return [];
        }

        $role = $user->role;
        $isSuperAdmin = app(SuperAdminService::class)->isSuperAdmin($user);

        $rows = RoleMenuItem::query()
            ->with(['role' => fn ($query) => $query->withoutGlobalScope(TenantScope::class), 'menuItem.permission'])
            ->where('placement', $portal)
            ->whereHas('role', fn ($query) => $query->withoutGlobalScope(TenantScope::class)
                ->whereNull('tenant_id')
                ->where('slug', $isSuperAdmin ? 'super_admin' : $role))
            ->whereHas('menuItem', fn ($query) => $query->where('portal', $portal)->where('is_active', true))
            ->orderBy('position')
            ->get()
            ->sortBy(fn (RoleMenuItem $assignment): int => (int) ($assignment->menuItem?->sort_order ?? 0))
            ->values();

        $items = [];
        $required = [];
        foreach ($rows as $row) {
            $item = $row->menuItem;
            if (! $item) {
                continue;
            }
            $rowParams = $item->params ?? [];

            // Same DB-only rule as the workspace sidebar: the item's own
            // permission plus the endpoint's route_permission_requirements.
            $itemPermissions = [];
            if (! empty($item->permission?->name)) {
                $itemPermissions[] = $item->permission->name;
            }
            $route = Route::getRoutes()->getByName($row->route);
            if ($route && $this->routeUsesPermissionMiddleware($route)) {
                array_push($itemPermissions, ...$this->getRoutePermissions($route));
            }
            array_push($required, ...$itemPermissions);

            $items[] = [
                'label' => $item->label,
                'route' => $item->route,
                'params' => $rowParams,
                'permission' => $item->permission?->name,
                'requiredPermissions' => $itemPermissions,
                'icon' => $item->icon,
                'key' => $item->item_key,
                'section' => $item->section,
                'parent' => $item->parent_label,
                'screen' => $rowParams['screen'] ?? ($portal === 'vendor' ? 'overview' : $item->item_key),
            ];
        }

        // Platform navigation uses the explicit platform permission checks.
        // Vendor navigation is a normal role-scoped portal and must use the
        // tenant-aware resolver instead of the platform-only resolver.
        $permissionService = app(PermissionService::class);
        $allowed = $portal === 'platform_menu'
            ? $permissionService->allowedPlatformNavigationPermissions($user, array_values(array_unique($required)))
            : $permissionService->allowedNavigationPermissions($user, array_values(array_unique($required)));
        $links = $this->buildLinks($items, $request, $allowed);
        if (in_array($portal, ['platform_menu', 'vendor'], true)) {
            $links = $this->deduplicateNavigationItems($links);
        }

        $sections = [];
        foreach (collect($links)->groupBy('section') as $section => $members) {
            if ($portal === 'vendor') {
                $members = $members->groupBy('key')->map(function ($children): array {
                    $first = $children->first();

                    return [...$first, 'label' => $first['parent'], 'children' => $children->values()->all()];
                });
            }
            $sections[] = ['label' => $section, 'items' => $members->values()->all()];
        }

        return $sections;
    }

    public function createMenuItem(array $data): MenuItem
    {
        $item = MenuItem::create($data);
        $this->bumpNavigationVersion();

        return $item;
    }

    public function assignToRole(int $menuItemId, int $roleId, string $placement, int $position, bool $isPrimary = false): RoleMenuItem
    {
        $assignment = RoleMenuItem::create([
            'role_id' => $roleId,
            'menu_item_id' => $menuItemId,
            'placement' => $placement,
            'position' => $position,
            'is_primary' => $isPrimary,
        ]);
        $this->bumpNavigationVersion();

        return $assignment;
    }

    public function syncRoleMenuItems(int $roleId, array $items): void
    {
        DB::transaction(function () use ($roleId, $items): void {
            RoleMenuItem::where('role_id', $roleId)->delete();
            foreach ($items as $position => $item) {
                $menuItem = MenuItem::create($item['menu_item'] ?? []);
                $this->assignToRole($menuItem->id, $roleId, $item['placement'], $position, $item['is_primary'] ?? false);
            }
        });
        $this->bumpNavigationVersion();
    }

    public function getAllMenuItems(): Collection
    {
        return MenuItem::with('permission')->where('is_active', true)->get();
    }

    public function getMenuTree(string $role, string $placement = 'nav'): array
    {
        $isSuperAdmin = $role === 'super_admin';

        if ($isSuperAdmin) {
            $superAdminRole = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', 'super_admin')->first();
            if (! $superAdminRole) {
                return [];
            }

            $items = RoleMenuItem::query()
                ->with('menuItem')
                ->where('role_id', $superAdminRole->id)
                ->where('placement', $placement)
                ->orderBy('role_menu_items.position')
                ->get()
                ->filter(fn (RoleMenuItem $assignment): bool => $assignment->menuItem?->is_active === true)
                ->sort($this->compareMenuAssignments(...))
                ->values();
        } else {
            $roleModel = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', $role)->first();
            if (! $roleModel) {
                return [];
            }

            $items = RoleMenuItem::query()
                ->with('menuItem')
                ->where('role_id', $roleModel->id)
                ->where('placement', $placement)
                ->orderBy('role_menu_items.position')
                ->get()
                ->filter(fn (RoleMenuItem $assignment): bool => $assignment->menuItem?->is_active === true)
                ->sort($this->compareMenuAssignments(...))
                ->values();
        }

        $menuTree = [];
        $itemMap = [];

        foreach ($items as $assignment) {
            $item = $assignment->menuItem;
            $itemMap[$item->id] = [
                'id' => $item->id,
                'label' => $item->label,
                'icon' => $item->icon,
                'route' => $item->route,
                'params' => $item->params ?? [],
                'primary' => (bool) $assignment->is_primary,
                'section' => $item->section,
                'parent_label' => $item->parent_label,
                'item_key' => $item->item_key,
                'portal' => $item->portal,
                'children' => [],
            ];
        }

        foreach ($items as $assignment) {
            $item = $assignment->menuItem;
            if ($item->parent_id && isset($itemMap[$item->parent_id])) {
                $itemMap[$item->parent_id]['children'][] = $itemMap[$item->id];
            } else {
                $menuTree[] = $itemMap[$item->id];
            }
        }

        return $menuTree;
    }

    private function compareMenuAssignments(RoleMenuItem $left, RoleMenuItem $right): int
    {
        if ($left->position !== $right->position) {
            return (int) $left->position <=> (int) $right->position;
        }

        return (int) ($left->menuItem?->sort_order ?? 0) <=> (int) ($right->menuItem?->sort_order ?? 0);
    }
}
