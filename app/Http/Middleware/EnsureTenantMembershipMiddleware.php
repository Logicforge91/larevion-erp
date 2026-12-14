<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantMembershipMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $user = $request->user();
        $tenantId = $context->id();
        if (app(PermissionService::class)->hasPlatformAccess($user)) {
            return $next($request);
        }
        abort_unless(
            $user
            && $tenantId
            && $user->tenantMemberships()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->exists(),
            403,
            'You are not an active member of this workspace.',
        );

        return $next($request);
    }
}
