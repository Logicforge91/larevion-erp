<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleMenuItem;
use App\Models\RoutePermissionRequirement;
use App\Models\Scopes\TenantScope;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserRole;
use App\Services\AuthorizationService;
use App\Services\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccessControlController extends Controller
{
    public function saveRole(Request $request, PlatformAuditService $audit, ?int $id = null): RedirectResponse
    {
        $this->authorizePlatformManagement($request);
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
        $this->authorizePlatformManagement($request);
        $data = $request->validate([
            'placement' => ['required', Rule::in(['nav', 'quick_actions', 'platform_menu', 'marketplace', 'vendor'])],
            'items' => ['sometimes', 'array'],
            'items.*' => ['required', 'integer', 'distinct', 'exists:workspace_menu_items,id'],
        ]);
        DB::transaction(function () use ($data, $request, $id, $audit): void {
            $role = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->lockForUpdate()->findOrFail($id);
            $portal = in_array($data['placement'], ['nav', 'quick_actions'], true) ? null : $data['placement'];
            $itemIds = $data['items'] ?? [];
            abort_unless(MenuItem::query()->where('portal', $portal)->whereIn('id', $itemIds)->count() === count($itemIds), 422);
            $query = RoleMenuItem::query()->where('role_id', $id)->where('placement', $data['placement']);
            $existing = $query->orderBy('position')->get()->keyBy('menu_item_id');
            $selected = $data['items'] ?? [];
            $ordered = array_merge(array_intersect($existing->keys()->all(), $selected), array_diff($selected, $existing->keys()->all()));
            $query->delete();
            foreach ($ordered as $position => $itemId) {
                RoleMenuItem::query()->create([
                    'role_id' => $id,
                    'placement' => $data['placement'],
                    'menu_item_id' => $itemId,
                    'position' => $position,
                    'is_primary' => (bool) $existing->get($itemId)?->is_primary,
                ]);
            }
            $audit->record($request, 'platform.role.menus.updated', $role, ['placement' => $data['placement'], 'before' => $existing->keys()->all(), 'after' => $ordered]);
        });

        return redirect()->route('super-admin.module', ['module' => 'roles', 'edit_role' => $id])->with('status', 'Workspace menu saved.');
    }

    public function deleteRole(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatformManagement($request);
        DB::transaction(function () use ($request, $id, $audit): void {
            $role = Role::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($id);
            abort_if($role->is_system || $role->slug === 'super_admin', 403);
            abort_if(UserRole::withoutGlobalScope(TenantScope::class)->where('role_id', $id)->exists()
                || User::withoutGlobalScope(TenantScope::class)->where('role', $role->slug)->exists()
                || TenantMembership::withoutGlobalScope(TenantScope::class)->where('role', $role->slug)->exists(), 422, 'Reassign users before deleting this role.');
            $audit->record($request, 'platform.role.deleted', $role);
            $role->delete();
        });

        return redirect()->route('super-admin.module', ['module' => 'roles'])->with('status', 'Role deleted.');
    }

    public function savePermission(Request $request, PlatformAuditService $audit, ?int $id = null): RedirectResponse
    {
        $this->authorizePlatformManagement($request);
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
        $this->authorizePlatformManagement($request);
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:workspace_menu_items,id'],
            'permission_id' => ['present', 'nullable', 'integer', 'exists:permissions,id'],
        ]);
        DB::transaction(function () use ($request, $audit, $data): void {
            MenuItem::query()->findOrFail($data['item_id'])->update(['permission_id' => $data['permission_id']]);
            $audit->record($request, 'platform.menu.permission.updated', null, $data);
        });

        return back()->with('status', 'Menu permission saved.');
    }

    public function updateEndpoint(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatformManagement($request);
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'exists:route_permission_requirements,endpoint'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
        ]);
        DB::transaction(function () use ($data, $request, $audit): void {
            $query = RoutePermissionRequirement::query()->where('endpoint', $data['endpoint']);
            $before = $query->lockForUpdate()->pluck('permission_id')->all();
            abort_if($before === [], 409);
            $query->delete();
            foreach ($data['permissions'] as $id) {
                RoutePermissionRequirement::query()->create(['endpoint' => $data['endpoint'], 'permission_id' => $id]);
            }
            $audit->record($request, 'platform.endpoint.permissions.updated', null, ['endpoint' => $data['endpoint'], 'before' => $before, 'after' => $data['permissions']]);
        }, 3);

        return redirect()->route('super-admin.module', ['module' => 'permissions', 'endpoint' => $data['endpoint']])->with('status', 'Endpoint permissions saved.');
    }

    public function deletePermission(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $this->authorizePlatformManagement($request);
        DB::transaction(function () use ($request, $id, $audit): void {
            $permission = Permission::query()->lockForUpdate()->findOrFail($id);
            abort_if(MenuItem::query()->where('permission_id', $id)->exists()
                || RoutePermissionRequirement::query()->where('permission_id', $id)->exists()
                || $permission->roles()->exists()
                || UserPermission::withoutGlobalScope(TenantScope::class)->where('permission_id', $id)->exists(), 422, 'Remove endpoint mappings, grants and overrides before deleting this permission.');
            $audit->record($request, 'platform.permission.deleted', $permission);
            $permission->delete();
        });

        return redirect()->route('super-admin.module', ['module' => 'permissions'])->with('status', 'Permission deleted.');
    }

    private function authorizePlatformManagement(Request $request): void
    {
        abort_unless(
            app(AuthorizationService::class)->allowsPlatform($request->user(), 'platform.roles.manage'),
            403,
            'Permission denied.',
        );
    }
}
