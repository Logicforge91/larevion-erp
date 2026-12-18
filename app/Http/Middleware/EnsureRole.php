<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $hasAssignedRole = $user && $tenantId && DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.tenant_id', $tenantId)
            ->where('user_roles.user_id', $user->getKey())
            ->whereIn('roles.slug', $roles)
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
