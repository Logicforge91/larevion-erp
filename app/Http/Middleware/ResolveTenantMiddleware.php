<?php

namespace App\Http\Middleware;

use App\Auth\TenantResolutionService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    public function __construct(private readonly TenantResolutionService $resolver) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolver->resolveForAuthenticatedRequest($request);
        if (! $tenant && app(PermissionService::class)->hasPlatformAccess($request->user())) {
            return $next($request);
        }
        abort_unless($tenant, 404, 'Workspace not found.');
        abort_unless($tenant->status === 'active', 423, 'This workspace is not active.');

        $context = app(TenantContext::class);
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
