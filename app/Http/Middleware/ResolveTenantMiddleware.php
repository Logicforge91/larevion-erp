<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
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
            if ($selectedTenant && $selectedTenant->status === 'active' && $request->user()->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $selectedTenant->id)->where('status', 'active')->exists()) {
                $tenant = $selectedTenant;
            }
        }
        if (! $tenant && $request->user()?->school_id) {
            $tenant = $request->user()->school()->withoutGlobalScope(TenantScope::class)->first()?->tenant;
        }
        if (! $tenant && $request->user()?->role === 'super_admin') {
            return $next($request);
        }
        abort_unless($tenant, 404, 'Workspace not found.');
        abort_unless($tenant->status === 'active', 423, 'This workspace is not active.');
        $context->push();
        $context->set($tenant);
        $request->attributes->set('tenant', $tenant);
        try {
            return $next($request);
        } finally {
            $context->restore();
        }
    }
}
