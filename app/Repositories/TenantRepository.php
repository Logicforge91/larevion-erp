<?php

namespace App\Repositories;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TenantRepository
{
    public function paginate(int $perPage = 25, ?string $status = null, ?string $plan = null, ?string $search = null): LengthAwarePaginator
    {
        return Tenant::query()
            ->with(['domains', 'features', 'currentSubscription.plan'])
            ->withCount([
                'schools' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'memberships',
            ])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($plan, fn ($query) => $query->whereHas('currentSubscription.plan', fn ($planQuery) => $planQuery->where('code', $plan)))
            ->when($search, fn ($query) => $query->where(fn ($tenantQuery) => $tenantQuery
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('slug', 'like', '%'.$search.'%')
                ->orWhereHas('domains', fn ($domainQuery) => $domainQuery->where('domain', 'like', '%'.$search.'%'))))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findOrFail(int $id): Tenant
    {
        return Tenant::query()->with(['domains', 'settings', 'features', 'usage'])->findOrFail($id);
    }
}
