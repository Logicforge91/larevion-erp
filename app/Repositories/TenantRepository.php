<?php

namespace App\Repositories;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TenantRepository implements TenantRepositoryInterface
{
    public function paginate(int $perPage = 25, ?string $status = null, ?string $plan = null, ?string $search = null): LengthAwarePaginator
    {
        return Tenant::query()
            ->with([
                'domains' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'features' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'currentSubscription' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->with('plan'),
            ])
            ->withCount([
                'schools' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'memberships' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($plan, fn ($query) => $query->whereHas('subscriptions', fn ($subscriptionQuery) => $subscriptionQuery
                ->withoutGlobalScope(TenantScope::class)
                ->whereHas('plan', fn ($planQuery) => $planQuery->where('code', $plan))))
            ->when($search, fn ($query) => $query->where(fn ($tenantQuery) => $tenantQuery
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('slug', 'like', '%'.$search.'%')
                ->orWhereHas('domains', fn ($domainQuery) => $domainQuery->withoutGlobalScope(TenantScope::class)->where('domain', 'like', '%'.$search.'%'))))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findOrFail(int $id): Tenant
    {
        return Tenant::query()->with([
            'domains' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'settings' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'features' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'usage' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
        ])->findOrFail($id);
    }
}
