<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthorizationService;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return app(AuthorizationService::class)->allowsPlatform($user, 'platform.tenants.view');
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return app(AuthorizationService::class)->allowsPlatform($user, 'platform.tenants.view');
    }

    public function create(User $user): bool
    {
        return app(AuthorizationService::class)->allowsPlatform($user, 'platform.tenants.manage');
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return app(AuthorizationService::class)->allowsPlatform($user, 'platform.tenants.manage');
    }
}
