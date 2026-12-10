<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    public function allowsResource(User $user, string $permission, Model $resource, string $scopeType = 'resource'): bool
    {
        $tenantId = app(TenantContext::class)->id() ?? $user->school?->tenant_id;
        if (! $tenantId) {
            return false;
        }
        $resourceSchoolId = $resource->getAttribute('school_id');
        if ($resourceSchoolId && ! DB::table('schools')->where('id', $resourceSchoolId)->where('tenant_id', $tenantId)->exists()) {
            return false;
        }
        if ($resource->getAttribute('tenant_id') && (int) $resource->getAttribute('tenant_id') !== $tenantId) {
            return false;
        }
        if ($user->role === 'super_admin') {
            return true;
        }
        if ($resource->getAttribute('school_id') && (int) $resource->getAttribute('school_id') !== (int) $user->school_id) {
            return false;
        }
        $schoolId = $resource->getAttribute('school_id');
        $branchId = $resource->getAttribute('branch_id');
        $className = $resource->getAttribute('class_name');
        if ($resource->getAttribute('student_id')) {
            $student = DB::table('students')->where('id', $resource->getAttribute('student_id'))->first(['school_id', 'branch_id', 'class_name']);
            if (! $student || (int) $student->school_id !== (int) $user->school_id) {
                return false;
            }
            $schoolId ??= $student->school_id;
            $branchId ??= $student->branch_id;
            $className ??= $student->class_name;
        }
        $permissionId = Permission::query()->where('name', $permission)->value('id');
        if (! $permissionId) {
            return false;
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');
        if ($override !== null) {
            return (bool) $override;
        }
        if (! $this->hasPermissionGrant($user, $permission, (int) $tenantId)) {
            return false;
        }
        if ($user->role === 'super_admin') {
            return true;
        }
        if ($resource->getAttribute('student_id') && in_array($permission, ['students.medical.view', 'students.medical.manage'], true)) {
            $student = DB::table('students')->where('id', $resource->getAttribute('student_id'))->first(['school_id']);
            if (! $student || (int) $student->school_id !== (int) $user->school_id) {
                return false;
            }
        }
        $classId = $resource->getAttribute('academic_class_id') ?? $resource->getAttribute('class_id');
        if (! $classId && $className && $schoolId) {
            $classId = DB::table('academic_classes')->where('school_id', $schoolId)->where('name', $className)->value('id');
        }
        $scopeValues = ['branch' => $branchId, 'class' => $classId, 'resource' => $resource->getKey()];
        $ownerId = $resource->getAttribute('user_id') ?? $resource->getAttribute('created_by') ?? $resource->getAttribute('owner_id');
        foreach ($this->grantingRoleIds($user, $permission, (int) $tenantId) as $roleId) {
            $scopes = DB::table('role_scopes')->where('role_id', $roleId)->get(['scope_type', 'scope_id']);
            if ($scopes->isEmpty()) {
                return true;
            }
            $scopeGroups = $scopes->groupBy('scope_type');
            if ($scopeGroups->every(function ($group, string $type) use ($scopeValues, $ownerId, $user): bool {
                if ($type === 'resource' && $ownerId !== null && (int) $ownerId === (int) $user->id) {
                    return true;
                }

                return $group->contains(fn (object $scope): bool => $scope->scope_id === null || (isset($scopeValues[$type]) && (int) $scopeValues[$type] === (int) $scope->scope_id));
            })) {
                return true;
            }
        }

        return false;
    }

    public function allowsAnyScope(User $user, string $permission): bool
    {
        if ($user->role === 'super_admin' || $this->allows($user, $permission)) {
            return true;
        }
        foreach (['branch', 'class', 'resource'] as $scopeType) {
            $ids = $this->scopeIds($user, $permission, $scopeType);
            if ($ids === null || $ids !== []) {
                return true;
            }
        }

        return false;
    }

    public function allows(User $user, string $permission, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }
        $tenantId = app(TenantContext::class)->id() ?? $user->school?->tenant_id;
        if (! $tenantId || ! Permission::query()->where('name', $permission)->exists()) {
            return false;
        }
        $cacheKey = 'rbac:'.$tenantId.':user:'.$user->id;
        $grants = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($user, $tenantId): array {
            $roleIds = DB::table('user_roles')->where('tenant_id', $tenantId)->where('user_id', $user->id)->pluck('role_id');
            $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');
            if ($legacyRoleId) {
                $roleIds->push($legacyRoleId);
            }

            return DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')->whereIn('role_permissions.role_id', $roleIds)->pluck('permissions.name')->unique()->values()->all();
        });
        $permissionId = Permission::query()->where('name', $permission)->value('id');
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');
        if ($override !== null) {
            return (bool) $override;
        }
        if (! in_array($permission, $grants, true)) {
            return false;
        }
        $roleIds = DB::table('user_roles')->where('tenant_id', $tenantId)->where('user_id', $user->id)->pluck('role_id');
        $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');
        if ($legacyRoleId) {
            $roleIds->push($legacyRoleId);
        }
        $grantingRoleIds = DB::table('role_permissions')->where('permission_id', $permissionId)->whereIn('role_id', $roleIds)->pluck('role_id');
        foreach ($grantingRoleIds as $roleId) {
            $scopes = DB::table('role_scopes')->where('role_id', $roleId)->get(['scope_type', 'scope_id']);
            if ($scopes->isEmpty()) {
                return true;
            }
            if ($scopeType !== null && $scopes->contains(fn (object $scope): bool => $scope->scope_type === $scopeType && ($scope->scope_id === null || (int) $scope->scope_id === $scopeId))) {
                return true;
            }
        }

        return false;
    }

    public function forUser(User $user, int $tenantId): array
    {
        return Permission::query()->pluck('name')->filter(fn (string $name): bool => $this->allowsForTenant($user, $tenantId, $name))->values()->all();
    }

    public function clear(User $user, int $tenantId): void
    {
        Cache::forget('rbac:'.$tenantId.':user:'.$user->id);
    }

    public function scopeIds(User $user, string $permission, string $scopeType): ?array
    {
        if ($user->role === 'super_admin') {
            return null;
        }
        $tenantId = app(TenantContext::class)->id() ?? $user->school?->tenant_id;
        $permissionId = Permission::query()->where('name', $permission)->value('id');
        if (! $tenantId || ! $permissionId) {
            return [];
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');
        if ($override !== null) {
            return $override ? null : [];
        }
        $roleIds = DB::table('user_roles')->where('tenant_id', $tenantId)->where('user_id', $user->id)->pluck('role_id');
        $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');
        if ($legacyRoleId) {
            $roleIds->push($legacyRoleId);
        }
        $grantingRoleIds = DB::table('role_permissions')->where('permission_id', $permissionId)->whereIn('role_id', $roleIds)->pluck('role_id');
        if ($grantingRoleIds->isEmpty()) {
            return [];
        }
        $allowedIds = [];
        foreach ($grantingRoleIds as $roleId) {
            $scopes = DB::table('role_scopes')->where('role_id', $roleId)->get(['scope_type', 'scope_id']);
            if ($scopes->isEmpty()) {
                return null;
            }
            $matchingScopes = $scopes->where('scope_type', $scopeType);
            if ($matchingScopes->isEmpty()) {
                continue;
            }
            if ($matchingScopes->contains(fn (object $scope): bool => $scope->scope_id === null)) {
                return null;
            }
            array_push($allowedIds, ...$matchingScopes->pluck('scope_id')->map(fn ($id): int => (int) $id)->all());
        }

        return $allowedIds === [] ? null : array_values(array_unique($allowedIds));
    }

    private function hasPermissionGrant(User $user, string $permission, int $tenantId): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }
        $permissionId = Permission::query()->where('name', $permission)->value('id');
        if (! $permissionId) {
            return false;
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');

        return $override !== null ? (bool) $override : $this->grantingRoleIds($user, $permission, $tenantId) !== [];
    }

    /** @return array<int, int> */
    private function grantingRoleIds(User $user, string $permission, int $tenantId): array
    {
        $permissionId = Permission::query()->where('name', $permission)->value('id');
        $roleIds = DB::table('user_roles')->where('tenant_id', $tenantId)->where('user_id', $user->id)->pluck('role_id');
        $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');
        if ($legacyRoleId) {
            $roleIds->push($legacyRoleId);
        }

        return $permissionId ? DB::table('role_permissions')->where('permission_id', $permissionId)->whereIn('role_id', $roleIds)->pluck('role_id')->map(fn ($id): int => (int) $id)->all() : [];
    }

    private function allowsForTenant(User $user, int $tenantId, string $permission): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }
        $oldTenant = app(TenantContext::class)->get();
        if (! $oldTenant || $oldTenant->id !== $tenantId) {
            return false;
        }

        return $this->allowsAnyScope($user, $permission);
    }
}
