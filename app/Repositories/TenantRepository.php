<?php

namespace App\Repositories;

use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TenantRepository
{
    public function paginate(int $perPage = 25): LengthAwarePaginator
    {
        return Tenant::query()->withCount(['schools', 'memberships'])->latest()->paginate($perPage);
    }

    public function findOrFail(int $id): Tenant
    {
        return Tenant::query()->with(['domains', 'settings', 'features', 'usage'])->findOrFail($id);
    }
}
