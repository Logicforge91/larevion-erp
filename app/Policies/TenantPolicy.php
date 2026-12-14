<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionService;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return app(PermissionService::class)->hasPlatformAccess($user);
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return app(PermissionService::class)->hasPlatformAccess($user);
    }

    public function create(User $user): bool
    {
        return app(PermissionService::class)->hasPlatformAccess($user);
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return app(PermissionService::class)->hasPlatformAccess($user);
    }
}
