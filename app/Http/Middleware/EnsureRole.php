<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Models\UserRole;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user && app(PermissionService::class)->hasPlatformAccess($user)) {
            return $next($request);
        }

        $hasLegacyRole = $user && in_array($user->role, $roles, true);
        $tenantId = app(TenantContext::class)->id();
        $hasAssignedRole = $user && $tenantId && UserRole::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->getKey())
            ->whereHas('role', fn ($roleQuery) => $roleQuery->whereIn('slug', $roles))
            ->exists();
        $hasMembershipRole = $user && $tenantId && $user->tenantMemberships()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereIn('role', $roles)
            ->exists();

        abort_unless($hasLegacyRole || $hasAssignedRole || $hasMembershipRole, 403, 'Your account role cannot access this workspace.');

        return $next($request);
    }
}
