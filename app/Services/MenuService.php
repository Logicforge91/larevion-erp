<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleMenuItem;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class MenuService
{
    public function getWorkspaceNavigation(string $role, Request $request): array
    {
        $user = $request->user();
        abort_unless($user && $user->role === $role, 403);

        $roles = [$role];
        if ($tenantId = app(TenantContext::class)->id()) {
            $assigned = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.tenant_id', $tenantId)
                ->where('user_roles.user_id', $user->id)
                ->pluck('roles.slug');
            $memberships = $user->tenantMemberships()->withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->pluck('role');
            $roles = [...$roles, ...$assigned, ...$memberships];
        }

        $menuItems = $this->getMenuItemsForRole($role);
        $groups = ['nav' => [], 'quickActions' => []];

        foreach ($menuItems as $item) {
            $route = Route::getRoutes()->getByName($item['route']);
            if (!$route) {
                continue;
            }

            $permissions = [];
            if ($item['permission_id']) {
                $permissions[] = Permission::find($item['permission_id'])->name;
            }

            foreach ($route->middleware() as $middleware) {
                if (!is_string($middleware)) {
                    continue;
                }
                [$name, $arguments] = array_pad(explode(':', $middleware, 2), 2, '');
                $values = explode(',', $arguments);

                if ($name === 'role' && !array_intersect($roles, $values)) {
                    continue 2;
                }

                if ($name === 'permission') {
                    $policy = $this->getRoutePermissions($route);
                    if ($policy === []) {
                        continue 2;
                    }
                    array_push($permissions, ...$policy);
                }

                if ($name === 'module.permission') {
                    $itemParams = is_string($item['params'] ?? null) ? (json_decode($item['params'], true) ?: []) : ($item['params'] ?? []);
                    foreach ($arguments === '' ? [($itemParams['module'] ?? '')] : $values as $module) {
                        $permissions[] = str_contains($module, '.') ? $module : \App\Http\Middleware\EnsureModulePermission::permissionForModule($module);
                    }
                }
            }

            $item['requiredPermissions'] = $permissions;
            $groups[$item['placement']][] = $item;
        }

        $required = collect($groups)->flatten(1)->pluck('requiredPermissions')->flatten()->unique()->values()->all();
        $allowed = app(PermissionService::class)->allowedNavigationPermissions($user, $required);

        foreach ($groups as $group => $items) {
            $groups[$group] = $this->buildLinks($items, $request, $allowed);
        }

        // Build tree structure for nav items
        if (isset($groups['nav'])) {
            $groups['nav'] = $this->buildMenuTree($groups['nav']);
        }

        return $groups;
    }

    private function buildMenuTree(array $items): array
    {
        // Group by section
        $sectioned = [];
        $ungrouped = [];

        foreach ($items as $item) {
            if (!empty($item['section'])) {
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

    private function getMenuItemsForRole(string $role): array
    {
        $roleModel = Role::whereNull('tenant_id')->where('slug', $role)->first();
        if (!$roleModel) {
            return [];
        }

        $items = RoleMenuItem::where('role_id', $roleModel->id)
            ->join('workspace_menu_items', 'workspace_menu_items.id', '=', 'role_menu_items.menu_item_id')
            ->leftJoin('permissions', 'permissions.id', '=', 'workspace_menu_items.permission_id')
            ->where('workspace_menu_items.is_active', true)
            ->orderBy('role_menu_items.position')
            ->orderBy('workspace_menu_items.sort_order')
            ->get([
                'workspace_menu_items.*',
                'role_menu_items.placement',
                'role_menu_items.position',
                'role_menu_items.is_primary',
                'permissions.name as permission'
            ]);

        return $items->map(function ($item) {
            return [
                'label' => $item->label,
                'icon' => $item->icon,
                'route' => $item->route,
                'params' => is_string($item->params ?? null) ? (json_decode($item->params, true) ?: []) : ($item->params ?? []),
                'permission' => $item->permission,
                'permission_id' => $item->permission_id,
                'placement' => $item->placement,
                'position' => $item->position,
                'primary' => (bool) $item->is_primary,
                'section' => $item->section,
                'parent_label' => $item->parent_label,
                'item_key' => $item->item_key,
                'portal' => $item->portal,
            ];
        })->toArray();
    }

    private function getRoutePermissions($route): array
    {
        $endpoint = $route->methods()[0] . ' ' . $route->uri();
        return DB::table('route_permission_requirements')
            ->join('permissions', 'permissions.id', '=', 'route_permission_requirements.permission_id')
            ->where('endpoint', $endpoint)
            ->pluck('permissions.name')
            ->all();
    }

    private function buildLinks(array $items, Request $request, array $allowed): array
    {
        $links = [];

        foreach ($items as $item) {
            $requiredPermissions = $item['requiredPermissions'] ?? [];
            if (array_diff($requiredPermissions, $allowed)) {
                continue;
            }

            unset($item['requiredPermissions']);
            $params = $item['params'] ?? [];
            $item['href'] = route($item['route'], $params, false);
            $item['isActive'] = $request->routeIs($item['route']);
            if ($item['isActive']) {
                foreach ($params as $key => $value) {
                    if ($request->route($key) !== $value) {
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
        $role = $request->user()->role;
        $rows = DB::table('role_menu_items as assignments')
            ->join('roles', 'roles.id', '=', 'assignments.role_id')
            ->join('workspace_menu_items as items', 'items.id', '=', 'assignments.menu_item_id')
            ->leftJoin('permissions', 'permissions.id', '=', 'items.permission_id')
            ->whereNull('roles.tenant_id')
            ->where('roles.slug', $role)
            ->where('assignments.placement', $portal)
            ->where('items.portal', $portal)
            ->where('items.is_active', true)
            ->orderBy('assignments.position')
            ->orderBy('items.sort_order')
            ->get(['items.*', 'permissions.name as permission']);

        $items = [];
        foreach ($rows as $row) {
            $rowParams = is_string($row->params ?? null) ? (json_decode($row->params, true) ?: []) : ($row->params ?? []);
            $items[] = [
                'label' => $row->label,
                'route' => $row->route,
                'params' => $rowParams,
                'permission' => $row->permission,
                'icon' => $row->icon,
                'key' => $row->item_key,
                'section' => $row->section,
                'parent' => $row->parent_label,
                'screen' => $rowParams['screen'] ?? ($portal === 'vendor' ? 'overview' : $row->item_key),
            ];
        }

        // Build links with href for portal navigation
        $links = $this->buildLinks($items, $request, []);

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
        return MenuItem::create($data);
    }

    public function assignToRole(int $menuItemId, int $roleId, string $placement, int $position, bool $isPrimary = false): RoleMenuItem
    {
        return RoleMenuItem::create([
            'role_id' => $roleId,
            'menu_item_id' => $menuItemId,
            'placement' => $placement,
            'position' => $position,
            'is_primary' => $isPrimary,
        ]);
    }

    public function syncRoleMenuItems(int $roleId, array $items): void
    {
        RoleMenuItem::where('role_id', $roleId)->delete();
        foreach ($items as $position => $item) {
            $menuItem = MenuItem::create($item['menu_item'] ?? []);
            $this->assignToRole($menuItem->id, $roleId, $item['placement'], $position, $item['is_primary'] ?? false);
        }
    }

    public function getAllMenuItems(): Collection
    {
        return MenuItem::with('permission')->where('is_active', true)->get();
    }

    public function getMenuTree(string $role, string $placement = 'nav'): array
    {
        $roleModel = Role::whereNull('tenant_id')->where('slug', $role)->first();
        if (!$roleModel) {
            return [];
        }

        $items = RoleMenuItem::where('role_id', $roleModel->id)
            ->where('placement', $placement)
            ->join('workspace_menu_items', 'workspace_menu_items.id', '=', 'role_menu_items.menu_item_id')
            ->where('workspace_menu_items.is_active', true)
            ->orderBy('role_menu_items.position')
            ->orderBy('workspace_menu_items.sort_order')
            ->get([
                'workspace_menu_items.*',
                'role_menu_items.placement',
                'role_menu_items.position',
                'role_menu_items.is_primary',
            ]);

        $menuTree = [];
        $itemMap = [];

        foreach ($items as $item) {
            $itemMap[$item->id] = [
                'id' => $item->id,
                'label' => $item->label,
                'icon' => $item->icon,
                'route' => $item->route,
                'params' => $item->params ?? [],
                'primary' => (bool) $item->is_primary,
                'section' => $item->section,
                'parent_label' => $item->parent_label,
                'item_key' => $item->item_key,
                'portal' => $item->portal,
                'children' => [],
            ];
        }

        foreach ($items as $item) {
            if ($item->parent_id && isset($itemMap[$item->parent_id])) {
                $itemMap[$item->parent_id]['children'][] = $itemMap[$item->id];
            } else {
                $menuTree[] = $itemMap[$item->id];
            }
        }

        return $menuTree;
    }
}
