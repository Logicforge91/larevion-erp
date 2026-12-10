<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Http\Request;

class TenantResolver
{
    public function resolve(Request $request): ?Tenant
    {
        $host = strtolower(rtrim($request->getHost(), '.'));
        $domain = TenantDomain::query()->where('domain', $host)->whereNotNull('verified_at')->first();

        if ($domain) {
            return $domain->tenant;
        }

        $baseHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $suffix = '.'.$baseHost;
        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($suffix));
        if (! $slug || str_contains($slug, '.')) {
            return null;
        }

        return Tenant::query()
            ->where('slug', $slug)
            ->whereHas('domains', fn ($query) => $query->where('domain', $host)->whereNotNull('verified_at'))
            ->first();
    }
}
