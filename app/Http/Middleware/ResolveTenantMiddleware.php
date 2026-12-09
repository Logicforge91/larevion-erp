<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantResolver;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $resolver = app(TenantResolver::class);
        $context = app(TenantContext::class);
        $tenant = $context->get() ?? $resolver->resolve($request);
        if ($request->user() && $request->hasSession() && $request->session()->has('tenant_id')) {
            $selectedTenant = Tenant::query()->find($request->session()->get('tenant_id'));
            if ($selectedTenant && $request->user()->tenantMemberships()->where('tenant_id', $selectedTenant->id)->where('status', 'active')->exists()) {
                $tenant = $selectedTenant;
            }
        }
        if (! $tenant && $request->user()?->school?->tenant) {
            $tenant = $request->user()->school->tenant;
        }
        abort_unless($tenant, 404, 'Workspace not found.');
        abort_unless($tenant->status === 'active', 423, 'This workspace is not active.');
        $context->set($tenant);
        config(['cache.prefix' => config('cache.prefix').':tenant:'.$tenant->getKey()]);
        $request->attributes->set('tenant', $tenant);
        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
