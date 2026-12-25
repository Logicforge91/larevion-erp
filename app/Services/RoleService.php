<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleService
{
    public function __construct(
        private readonly PermissionAuditService $audit,
        private readonly PermissionService $permissions,
    ) {}

    public function create(Tenant $tenant, array $data, User $actor): Role
    {
        abort_if(Role::query()->where('tenant_id', $tenant->id)->where('name', $data['name'])->exists(), 422, 'A role with this name already exists.');
        $slugBase = Str::slug($data['name']);
        $slug = $slugBase;
        for ($suffix = 2; Role::query()->where('tenant_id', $tenant->id)->where('slug', $slug)->exists(); $suffix++) {
            $slug = $slugBase.'-'.$suffix;
        }
        $role = $tenant->roles()->create(['name' => $data['name'], 'slug' => $slug, 'description' => $data['description'] ?? null]);
        $this->audit->record($tenant->id, $actor->id, 'role.created', ['role_id' => $role->id]);

        return $role;
    }

    public function update(Tenant $tenant, Role $role, array $data, User $actor): Role
    {
        $this->assertTenantRole($tenant, $role);
        abort_if($role->is_system, 403, 'System roles cannot be changed.');
        if (isset($data['name'])) {
            $slugBase = Str::slug($data['name']);
            $slug = $slugBase;
            for ($suffix = 2; Role::query()->where('tenant_id', $tenant->id)->where('slug', $slug)->whereKeyNot($role->id)->exists(); $suffix++) {
                $slug = $slugBase.'-'.$suffix;
            }
            $data['slug'] = $slug;
        }
        $role->fill($data)->save();
        $this->audit->record($tenant->id, $actor->id, 'role.updated', ['role_id' => $role->id, 'fields' => array_keys($data)]);

        return $role->refresh();
    }

    public function syncPermissions(Tenant $tenant, Role $role, array $permissionNames, User $actor): Role
    {
        $this->assertTenantRole($tenant, $role);
        abort_if($role->is_system, 403, 'System role permissions cannot be changed.');
        $ids = Permission::query()->whereIn('name', $permissionNames)->pluck('id');
        abort_unless($ids->count() === count(array_unique($permissionNames)), 422, 'Unknown permissions cannot be assigned.');
        $before = $role->permissions()->pluck('name')->all();
        DB::transaction(function () use ($role, $ids): void {
            $role->permissions()->sync($ids);
        });
        $this->audit->record($tenant->id, $actor->id, 'role.permissions.updated', ['role_id' => $role->id, 'before' => $before, 'after' => $permissionNames]);
        $this->clearRoleUsers($role, $tenant);

        return $role->load('permissions');
    }

    public function assign(Tenant $tenant, User $user, array $roleIds, User $actor): void
    {
        abort_unless($user->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->where('status', 'active')->exists(), 404, 'User is not a member of this tenant.');
        $roles = Role::query()->whereIn('id', $roleIds)->where(fn ($query) => $query->where('tenant_id', $tenant->id)->orWhereNull('tenant_id'))->get();
        abort_unless($roles->count() === count(array_unique($roleIds)), 422, 'A role is unavailable in this tenant.');
        abort_if(! $this->permissions->hasPlatformAccess($actor) && $roles->contains(fn (Role $role): bool => $role->slug === 'super_admin'), 403, 'Only a platform administrator can assign the platform role.');
        DB::transaction(function () use ($tenant, $user, $roles, $actor): void {
            UserRole::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->delete();
            foreach ($roles as $role) {
                UserRole::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'assigned_by' => $actor->id,
                ]);
            }
        });
        $this->audit->record($tenant->id, $actor->id, 'user.roles.updated', ['user_id' => $user->id, 'role_ids' => $roles->modelKeys()]);
        $this->permissions->clear($user, $tenant->id);
    }

    public function delete(Tenant $tenant, Role $role, User $actor): void
    {
        $this->assertTenantRole($tenant, $role);
        abort_if($role->is_system, 403, 'System roles cannot be deleted.');
        $this->clearRoleUsers($role, $tenant);
        $this->audit->record($tenant->id, $actor->id, 'role.deleted', ['role_id' => $role->id]);
        $role->delete();
    }

    private function clearRoleUsers(Role $role, Tenant $tenant): void
    {
        $role->users()->cursor()->each(function (User $user) use ($tenant): void {
            $this->permissions->clear($user, $tenant->id);
        });
    }

    private function assertTenantRole(Tenant $tenant, Role $role): void
    {
        abort_unless($role->tenant_id === $tenant->id, 404);
    }
}
