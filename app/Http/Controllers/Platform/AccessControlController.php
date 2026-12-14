<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Services\PermissionService;
use App\Services\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccessControlController extends Controller
{
    public function saveRole(Request $request, PlatformAuditService $audit, ?int $id = null): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $role = DB::transaction(function () use ($request, $audit, $id): Role {
            $role = $id === null ? new Role : Role::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($id);
            $rules = [
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string', 'max:2000'],
                'permissions' => ['sometimes', 'array'],
                'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
            ];
            if (! $role->exists) {
                $rules['tenant_id'] = ['nullable', 'integer', 'exists:tenants,id'];
                $rules['slug'] = ['required', 'alpha_dash:ascii', 'lowercase', 'max:100', Rule::notIn(['super_admin']), Rule::unique('roles')->where('tenant_id', $request->input('tenant_id'))];
            }
            $data = $request->validate($rules);
            $role->fill(collect($data)->except('permissions')->all())->save();
            $changes = $role->slug === 'super_admin' ? [] : $role->permissions()->sync($data['permissions'] ?? []);
            $audit->record($request, $id ? 'platform.role.updated' : 'platform.role.created', $role, $changes);

            return $role;
        });

        return redirect()->route('super-admin.module', ['module' => 'roles', 'edit_role' => $role->id])->with('status', 'Role saved.');
    }

    public function updateMenus(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $data = $request->validate([
            'placement' => ['required', Rule::in(['nav', 'quick_actions', 'platform_menu', 'marketplace', 'vendor'])],
            'items' => ['sometimes', 'array'],
            'items.*' => ['required', 'integer', 'distinct', 'exists:workspace_menu_items,id'],
        ]);
        DB::transaction(function () use ($data, $request, $id, $audit): void {
            $role = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->lockForUpdate()->findOrFail($id);
            $portal = in_array($data['placement'], ['nav', 'quick_actions'], true) ? null : $data['placement'];
            $itemIds = $data['items'] ?? [];
            abort_unless(DB::table('workspace_menu_items')->where('portal', $portal)->whereIn('id', $itemIds)->count() === count($itemIds), 422);
            $query = DB::table('role_menu_items')->where('role_id', $id)->where('placement', $data['placement']);
            $existing = $query->orderBy('position')->get()->keyBy('menu_item_id');
            $selected = $data['items'] ?? [];
            $ordered = array_merge(array_intersect($existing->keys()->all(), $selected), array_diff($selected, $existing->keys()->all()));
            $query->delete();
            foreach ($ordered as $position => $itemId) {
                DB::table('role_menu_items')->insert([
                    'role_id' => $id, 'placement' => $data['placement'], 'menu_item_id' => $itemId,
                    'position' => $position, 'is_primary' => (bool) $existing->get($itemId)?->is_primary,
                ]);
            }
            $audit->record($request, 'platform.role.menus.updated', $role, ['placement' => $data['placement'], 'before' => $existing->keys()->all(), 'after' => $ordered]);
        });

        return redirect()->route('super-admin.module', ['module' => 'roles', 'edit_role' => $id])->with('status', 'Workspace menu saved.');
    }

    public function deleteRole(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        DB::transaction(function () use ($request, $id, $audit): void {
            $role = Role::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($id);
            abort_if($role->is_system || $role->slug === 'super_admin', 403);
            abort_if(DB::table('user_roles')->where('role_id', $id)->exists() || DB::table('users')->where('role', $role->slug)->exists() || DB::table('tenant_memberships')->where('role', $role->slug)->exists(), 422, 'Reassign users before deleting this role.');
            $audit->record($request, 'platform.role.deleted', $role);
            $role->delete();
        });

        return redirect()->route('super-admin.module', ['module' => 'roles'])->with('status', 'Role deleted.');
    }

    public function savePermission(Request $request, PlatformAuditService $audit, ?int $id = null): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $permission = DB::transaction(function () use ($request, $audit, $id): Permission {
            $permission = $id === null ? new Permission : Permission::query()->lockForUpdate()->findOrFail($id);
            $rules = ['description' => ['nullable', 'string', 'max:2000']];
            if (! $permission->exists) {
                $rules['name'] = ['required', 'string', 'max:120', 'regex:/^[a-z0-9_-]{1,80}\.[a-z0-9_.-]{1,80}$/', 'unique:permissions,name'];
            }
            $data = $request->validate($rules);
            if (isset($data['name'])) {
                [$data['module'], $data['action']] = explode('.', $data['name'], 2);
            }
            $permission->fill($data)->save();
            $audit->record($request, $id ? 'platform.permission.updated' : 'platform.permission.created', $permission);

            return $permission;
        });

        return redirect()->route('super-admin.module', ['module' => 'permissions', 'edit_permission' => $permission->id])->with('status', 'Permission saved.');
    }

    public function updateMenuPermission(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:workspace_menu_items,id'],
            'permission_id' => ['present', 'nullable', 'integer', 'exists:permissions,id'],
        ]);
        DB::transaction(function () use ($request, $audit, $data): void {
            DB::table('workspace_menu_items')->where('id', $data['item_id'])->update(['permission_id' => $data['permission_id']]);
            $audit->record($request, 'platform.menu.permission.updated', null, $data);
        });

        return back()->with('status', 'Menu permission saved.');
    }

    public function updateEndpoint(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'exists:route_permission_requirements,endpoint'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
        ]);
        DB::transaction(function () use ($data, $request, $audit): void {
            $query = DB::table('route_permission_requirements')->where('endpoint', $data['endpoint']);
            $before = $query->lockForUpdate()->pluck('permission_id')->all();
            abort_if($before === [], 409);
            $query->delete();
            foreach ($data['permissions'] as $id) {
                DB::table('route_permission_requirements')->insert(['endpoint' => $data['endpoint'], 'permission_id' => $id]);
            }
            $audit->record($request, 'platform.endpoint.permissions.updated', null, ['endpoint' => $data['endpoint'], 'before' => $before, 'after' => $data['permissions']]);
        }, 3);

        return redirect()->route('super-admin.module', ['module' => 'permissions', 'endpoint' => $data['endpoint']])->with('status', 'Endpoint permissions saved.');
    }

    public function deletePermission(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        DB::transaction(function () use ($request, $id, $audit): void {
            $permission = Permission::query()->lockForUpdate()->findOrFail($id);
            abort_if(DB::table('workspace_menu_items')->where('permission_id', $id)->exists() || DB::table('route_permission_requirements')->where('permission_id', $id)->exists() || DB::table('role_permissions')->where('permission_id', $id)->exists() || DB::table('user_permissions')->where('permission_id', $id)->exists(), 422, 'Remove endpoint mappings, grants and overrides before deleting this permission.');
            $audit->record($request, 'platform.permission.deleted', $permission);
            $permission->delete();
        });

        return redirect()->route('super-admin.module', ['module' => 'permissions'])->with('status', 'Permission deleted.');
    }
}
