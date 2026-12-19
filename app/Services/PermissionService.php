<?php

namespace App\Services;

use App\Auth\TenantResolutionService;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Support\RoutePermissions;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    /** @var array<string, mixed> Per-request memo of allows()/scopeIds() verdicts. */
    private array $memo = [];

    /** @var array<string, bool> */
    private array $platformAccessMemo = [];

    /** @var array<string, int|null> */
    private array $permissionIdMemo = [];

    /** @var array<string, array<int, int>> */
    private array $grantingRolesMemo = [];

    /** @var array<string, bool> */
    private array $roleMemo = [];

    public function hasPlatformAccess(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $key = 'u'.$user->getKey();
        if (isset($this->platformAccessMemo[$key])) {
            return $this->platformAccessMemo[$key];
        }

        if (app(SuperAdminService::class)->isSuperAdmin($user)) {
            return $this->platformAccessMemo[$key] = true;
        }

        return $this->platformAccessMemo[$key] = DB::table('roles')->whereNull('tenant_id')->where('slug', $user->role)->where('full_platform_access', true)->exists();
    }

    private function permissionId(string $permission): ?int
    {
        if (array_key_exists($permission, $this->permissionIdMemo)) {
            return $this->permissionIdMemo[$permission];
        }

        $id = Permission::query()->where('name', $permission)->value('id');

        return $this->permissionIdMemo[$permission] = $id === null ? null : (int) $id;
    }

    public function allowsForAction(User $user, string $action): bool
    {
        $required = $this->actionRequirements($action);

        return $required !== [] && collect($required)->every(fn (string $permission): bool => $this->allows($user, $permission));
    }

    public function allowsAnyScopeForAction(User $user, string $action): bool
    {
        $required = $this->actionRequirements($action);

        return $required !== [] && collect($required)->every(fn (string $permission): bool => $this->allowsAnyScope($user, $permission));
    }

    /** @return list<int>|null */
    public function scopeIdsForAction(User $user, string $action, string $scopeType): ?array
    {
        $required = $this->actionRequirements($action);
        if ($required === []) {
            return [];
        }
        $allowed = null;
        foreach ($required as $permission) {
            $ids = $this->scopeIds($user, $permission, $scopeType);
            if ($ids !== null) {
                $allowed = $allowed === null ? $ids : array_values(array_intersect($allowed, $ids));
            }
        }

        return $allowed;
    }

    public function allowsResourceForAction(User $user, string $action, Model $resource, string $scopeType = 'resource'): bool
    {
        $required = $this->actionRequirements($action);

        return $required !== [] && collect($required)->every(fn (string $permission): bool => $this->allowsResource($user, $permission, $resource, $scopeType));
    }

    /** @return list<string> */
    private function actionRequirements(string $action): array
    {
        $key = 'ACTION '.$action;

        return RoutePermissions::requirements([$key])[$key] ?? [];
    }

    public function allowsResource(User $user, string $permission, Model $resource, string $scopeType = 'resource'): bool
    {
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $key = 'resource:t'.($tenantId ?? 0).':u'.$user->getKey().':'.$permission.':'.($scopeType).':'.$resource::class.':'.($resource->getKey() ?? 0);

        return $this->memo[$key] ??= $this->allowsResourceUncached($user, $permission, $resource, $scopeType, $tenantId);
    }

    private function allowsResourceUncached(User $user, string $permission, Model $resource, string $scopeType = 'resource', ?int $tenantId = null): bool
    {
        $tenantId ??= app(TenantResolutionService::class)->tenantIdForUser($user);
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
        if ($this->hasPlatformAccess($user)) {
            return true;
        }
        if ($resource->getAttribute('school_id') && (int) $resource->getAttribute('school_id') !== (int) $user->school_id) {
            return false;
        }
        $schoolId = $resource->getAttribute('school_id');
        $branchId = $resource->getAttribute('branch_id');
        $className = $resource->getAttribute('class_name');
        $student = $this->studentForResource($resource);
        if ($student) {
            if ((int) $student->school_id !== (int) $user->school_id) {
                return false;
            }
            $schoolId ??= $student->school_id;
            $branchId ??= $student->branch_id;
            $className ??= $student->class_name;
        }
        $permissionId = $this->permissionId($permission);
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
        if ($this->hasPlatformAccess($user)) {
            return true;
        }
        if ($student && ! $this->canAccessStudentResource($user, $student, (int) $tenantId)) {
            return false;
        }
        $classId = $resource->getAttribute('academic_class_id') ?? $resource->getAttribute('class_id');
        if (! $classId && $className && $schoolId) {
            $classId = DB::table('academic_classes')->where('school_id', $schoolId)->where('name', $className)->value('id');
        }
        $scopeValues = [
            'school' => $schoolId ?? $user->school_id,
            'branch' => $branchId,
            'class' => $classId,
            'resource' => $resource->getKey(),
        ];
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

    public function restrictStudentQuery(Builder $query, User $user, int $schoolId): void
    {
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        if (! $tenantId || $this->hasPlatformAccess($user)) {
            return;
        }

        if ($this->hasRole($user, 'student', (int) $tenantId)) {
            $query->where('user_id', $user->getKey());

            return;
        }

        if ($this->hasRole($user, 'parent', (int) $tenantId)) {
            $query->whereHas('guardians', fn (Builder $guardianQuery) => $guardianQuery
                ->where('student_guardians.school_id', $schoolId)
                ->where('student_guardians.authorized_for_portal', true)
                ->whereHas('guardian', fn (Builder $userQuery) => $userQuery
                    ->where('guardians.school_id', $schoolId)
                    ->where('guardians.user_id', $user->getKey())
                    ->whereHas('user', fn (Builder $guardianUserQuery): Builder => $guardianUserQuery
                        ->where('users.school_id', $schoolId)
                        ->where('users.role', 'parent'))));

            return;
        }

        if (! $this->hasRole($user, 'teacher', (int) $tenantId)) {
            return;
        }

        $classIds = DB::table('timetable_entries')
            ->where('school_id', $schoolId)
            ->where('teacher_id', $user->getKey())
            ->pluck('academic_class_id')
            ->merge(DB::table('subject_allocations')->where('school_id', $schoolId)->where('teacher_id', $user->getKey())->pluck('academic_class_id'))
            ->merge(DB::table('academic_sections')->where('school_id', $schoolId)->where('class_teacher_id', $user->getKey())->pluck('academic_class_id'))
            ->unique()
            ->values();
        $classNames = DB::table('academic_classes')->where('school_id', $schoolId)->whereIn('id', $classIds)->pluck('name');

        if ($classNames->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('class_name', $classNames);
    }

    public function allowsAnyScope(User $user, string $permission): bool
    {
        if ($this->hasPlatformAccess($user) || $this->allows($user, $permission)) {
            return true;
        }
        foreach (['school', 'branch', 'class', 'resource'] as $scopeType) {
            $ids = $this->scopeIds($user, $permission, $scopeType);
            if ($ids === null || $ids !== []) {
                return true;
            }
        }

        return false;
    }

    public function hasRoleForTenant(User $user, string $role, ?int $tenantId = null): bool
    {
        $tenantId ??= app(TenantResolutionService::class)->tenantIdForUser($user);
        $key = 't'.($tenantId ?? 0).':u'.$user->getKey().':'.$role;

        if (array_key_exists($key, $this->roleMemo)) {
            return $this->roleMemo[$key];
        }

        if ($user->role === $role) {
            return $this->roleMemo[$key] = true;
        }

        if (! $tenantId) {
            return $this->roleMemo[$key] = false;
        }

        return $this->roleMemo[$key] = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.tenant_id', $tenantId)
            ->where('user_roles.user_id', $user->getKey())
            ->where('roles.slug', $role)
            ->exists()
            || DB::table('tenant_memberships')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->getKey())
                ->where('role', $role)
                ->where('status', 'active')
                ->exists();
    }

    /**
     * Check a platform permission without treating full platform access as an
     * implicit grant. Super Admin remains the only global bypass.
     */
    public function allowsPlatformPermission(User $user, string $permission): bool
    {
        $key = 'platform-allows:u'.$user->getKey().':'.$permission;

        return $this->memo[$key] ??= $this->allowsPlatformPermissionUncached($user, $permission);
    }

    private function allowsPlatformPermissionUncached(User $user, string $permission): bool
    {
        if (app(SuperAdminService::class)->isSuperAdmin($user)) {
            return true;
        }

        $permissionId = $this->permissionId($permission);
        if (! $permissionId) {
            return false;
        }

        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        if ($tenantId) {
            $override = DB::table('user_permissions')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->where('permission_id', $permissionId)
                ->value('allowed');
            if ($override !== null) {
                return (bool) $override;
            }
        }

        $roleIds = Role::query()
            ->whereNull('tenant_id')
            ->where('slug', $user->role)
            ->pluck('id');

        return $roleIds->isNotEmpty()
            && DB::table('role_permissions')
                ->whereIn('role_id', $roleIds)
                ->where('permission_id', $permissionId)
                ->exists();
    }

    /**
     * Fetch only explicitly granted platform permissions for platform menu
     * rendering. This keeps navigation aligned with the route guard.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public function allowedPlatformNavigationPermissions(User $user, array $permissions): array
    {
        if (! $this->hasPlatformAccess($user)) {
            return [];
        }

        return array_values(array_filter(
            array_values(array_unique($permissions)),
            fn (string $permission): bool => $this->allowsPlatformPermission($user, $permission),
        ));
    }

    /**
     * Fetch permissions for navigation in a bounded number of queries.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public function allowedNavigationPermissions(User $user, array $permissions): array
    {
        $permissions = array_values(array_unique($permissions));
        if ($permissions === [] || $this->hasPlatformAccess($user)) {
            return $permissions;
        }

        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');
        $roleIds = $tenantId ? $this->roleIdsForTenant($user, (int) $tenantId) : collect();
        if ($legacyRoleId && ! $roleIds->contains($legacyRoleId)) {
            $roleIds->push($legacyRoleId);
        }

        $grants = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->whereIn('role_permissions.role_id', $roleIds)
            ->whereIn('permissions.name', $permissions);

        if (! $tenantId) {
            return $grants->distinct()->pluck('permissions.name')->all();
        }

        $granted = $grants->leftJoin('role_scopes', 'role_scopes.role_id', '=', 'role_permissions.role_id')
            ->where(function ($query) use ($user): void {
                $query->whereNull('role_scopes.role_id')
                    ->orWhereIn('role_scopes.scope_type', ['branch', 'class', 'resource'])
                    ->orWhere(function ($query) use ($user): void {
                        $query->where('role_scopes.scope_type', 'school')
                            ->where(function ($query) use ($user): void {
                                $query->whereNull('role_scopes.scope_id');
                                if ($user->school_id !== null) {
                                    $query->orWhere('role_scopes.scope_id', $user->school_id);
                                }
                            });
                    });
            })
            ->distinct()->pluck('permissions.name')->flip();

        $overrides = DB::table('user_permissions')
            ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
            ->where('user_permissions.tenant_id', $tenantId)
            ->where('user_permissions.user_id', $user->id)
            ->whereIn('permissions.name', $permissions)
            ->pluck('user_permissions.allowed', 'permissions.name');

        return array_values(array_filter($permissions, fn (string $permission): bool => $overrides->has($permission)
            ? (bool) $overrides->get($permission)
            : $granted->has($permission)));
    }

    public function allows(User $user, string $permission, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $key = 'allows:t'.($tenantId ?? 0).':u'.$user->id.':'.$permission.':'.($scopeType ?? '-').':'.($scopeId ?? 0);

        return $this->memo[$key] ??= $this->allowsUncached($user, $permission, $scopeType, $scopeId);
    }

    private function allowsUncached(User $user, string $permission, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        if ($this->hasPlatformAccess($user)) {
            return true;
        }
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $permissionId = $this->permissionId($permission);
        if (! $permissionId) {
            return false;
        }
        if (! $tenantId) {
            $legacyRoleId = Role::query()->whereNull('tenant_id')->where('slug', $user->role)->value('id');

            return (bool) $legacyRoleId && DB::table('role_permissions')
                ->where('role_id', $legacyRoleId)
                ->where('permission_id', $permissionId)
                ->exists();
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');
        if ($override !== null) {
            return (bool) $override;
        }
        $roleIds = $this->roleIdsForTenant($user, $tenantId);
        $grantingRoleIds = DB::table('role_permissions')->where('permission_id', $permissionId)->whereIn('role_id', $roleIds)->pluck('role_id');
        foreach ($grantingRoleIds as $roleId) {
            $scopes = DB::table('role_scopes')->where('role_id', $roleId)->get(['scope_type', 'scope_id']);
            if ($scopes->isEmpty()) {
                return true;
            }
            if ($scopeType === null && $scopes->contains(fn (object $scope): bool => $scope->scope_type === 'school'
                && ($scope->scope_id === null || ($user->school_id !== null && (int) $scope->scope_id === (int) $user->school_id)))) {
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
        $marker = ':u'.$user->id.':';
        foreach (array_keys($this->memo) as $key) {
            if (str_contains($key, $marker)) {
                unset($this->memo[$key]);
            }
        }
        unset($this->platformAccessMemo['u'.$user->getKey()]);
        foreach (array_keys($this->grantingRolesMemo) as $key) {
            if (str_contains($key, $marker)) {
                unset($this->grantingRolesMemo[$key]);
            }
        }
        foreach (array_keys($this->roleMemo) as $key) {
            if (str_contains($key, $marker)) {
                unset($this->roleMemo[$key]);
            }
        }
    }

    public function scopeIds(User $user, string $permission, string $scopeType): ?array
    {
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $key = 'scopes:t'.($tenantId ?? 0).':u'.$user->id.':'.$permission.':'.$scopeType;

        return $this->memo[$key] ??= $this->scopeIdsUncached($user, $permission, $scopeType);
    }

    private function scopeIdsUncached(User $user, string $permission, string $scopeType): ?array
    {
        if ($this->hasPlatformAccess($user)) {
            return null;
        }
        $tenantId = app(TenantResolutionService::class)->tenantIdForUser($user);
        $permissionId = $this->permissionId($permission);
        if (! $tenantId || ! $permissionId) {
            return [];
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');
        if ($override !== null) {
            return $override ? null : [];
        }
        $roleIds = $this->roleIdsForTenant($user, $tenantId);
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
            if ($scopeType === 'school') {
                $matchingScopes = $matchingScopes->filter(fn (object $scope): bool => $scope->scope_id === null
                    || ($user->school_id !== null && (int) $scope->scope_id === (int) $user->school_id));
            }
            if ($matchingScopes->isEmpty()) {
                continue;
            }
            if ($matchingScopes->contains(fn (object $scope): bool => $scope->scope_id === null)) {
                return null;
            }
            array_push($allowedIds, ...$matchingScopes->pluck('scope_id')->map(fn ($id): int => (int) $id)->all());
        }

        return $allowedIds === [] ? [] : array_values(array_unique($allowedIds));
    }

    private function hasPermissionGrant(User $user, string $permission, int $tenantId): bool
    {
        if ($this->hasPlatformAccess($user)) {
            return true;
        }
        $permissionId = $this->permissionId($permission);
        if (! $permissionId) {
            return false;
        }
        $override = DB::table('user_permissions')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('permission_id', $permissionId)->value('allowed');

        return $override !== null ? (bool) $override : $this->grantingRoleIds($user, $permission, $tenantId) !== [];
    }

    /** @return array<int, int> */
    private function grantingRoleIds(User $user, string $permission, int $tenantId): array
    {
        $key = 't'.$tenantId.':u'.$user->getKey().':'.$permission;
        if (isset($this->grantingRolesMemo[$key])) {
            return $this->grantingRolesMemo[$key];
        }

        $permissionId = $this->permissionId($permission);
        $roleIds = $this->roleIdsForTenant($user, $tenantId);

        return $this->grantingRolesMemo[$key] = $permissionId ? DB::table('role_permissions')->where('permission_id', $permissionId)->whereIn('role_id', $roleIds)->pluck('role_id')->map(fn ($id): int => (int) $id)->all() : [];
    }

    private function allowsForTenant(User $user, int $tenantId, string $permission): bool
    {
        if ($this->hasPlatformAccess($user)) {
            return true;
        }
        $oldTenant = app(TenantContext::class)->get();
        if (! $oldTenant || $oldTenant->id !== $tenantId) {
            return false;
        }

        return $this->allowsAnyScope($user, $permission);
    }

    private function studentForResource(Model $resource): ?object
    {
        $studentId = $resource instanceof Student
            ? $resource->getKey()
            : $resource->getAttribute('student_id');

        if (! $studentId) {
            return null;
        }

        return DB::table('students')->where('id', $studentId)->first(['id', 'user_id', 'school_id', 'branch_id', 'class_name', 'section']);
    }

    private function canAccessStudentResource(User $user, object $student, int $tenantId): bool
    {
        if ($this->hasRole($user, 'student', $tenantId)) {
            return (int) $student->user_id === (int) $user->getKey();
        }

        if ($this->hasRole($user, 'parent', $tenantId)) {
            return DB::table('student_guardians')
                ->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')
                ->where('student_guardians.student_id', $student->id)
                ->where('student_guardians.school_id', $student->school_id)
                ->where('student_guardians.authorized_for_portal', true)
                ->where('guardians.school_id', $student->school_id)
                ->where('guardians.user_id', $user->getKey())
                ->exists();
        }

        if (! $this->hasRole($user, 'teacher', $tenantId)) {
            return true;
        }

        $classId = DB::table('academic_classes')
            ->where('school_id', $student->school_id)
            ->where('name', $student->class_name)
            ->value('id');
        if (! $classId) {
            return false;
        }
        $sectionId = DB::table('academic_sections')
            ->where('school_id', $student->school_id)
            ->where('academic_class_id', $classId)
            ->where('name', $student->section)
            ->value('id');

        return DB::table('timetable_entries')
            ->where('school_id', $student->school_id)
            ->where('teacher_id', $user->getKey())
            ->where('academic_class_id', $classId)
            ->where(fn ($query) => $query->whereNull('section_id')->when($sectionId, fn ($sectionQuery) => $sectionQuery->orWhere('section_id', $sectionId)))
            ->exists()
            || DB::table('subject_allocations')->where('school_id', $student->school_id)->where('teacher_id', $user->getKey())->where('academic_class_id', $classId)->exists()
            || ($sectionId && DB::table('academic_sections')->where('id', $sectionId)->where('class_teacher_id', $user->getKey())->exists());
    }

    private function hasRole(User $user, string $role, int $tenantId): bool
    {
        return $this->hasRoleForTenant($user, $role, $tenantId);
    }

    /** @return Collection<int, int> */
    private function roleIdsForTenant(User $user, int $tenantId): Collection
    {
        $roleIds = DB::table('user_roles')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->pluck('role_id');
        $membershipRoles = DB::table('tenant_memberships')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->pluck('role');

        if ($membershipRoles->isNotEmpty()) {
            $roleIds = $roleIds->merge(DB::table('roles')
                ->where(fn ($query) => $query
                    ->whereNull('tenant_id')
                    ->orWhere('tenant_id', $tenantId))
                ->whereIn('slug', $membershipRoles)
                ->pluck('id'));
        }

        $legacyRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', $user->role)->value('id');
        if ($legacyRoleId) {
            $roleIds->push($legacyRoleId);
        }

        return $roleIds->unique()->values();
    }
}
