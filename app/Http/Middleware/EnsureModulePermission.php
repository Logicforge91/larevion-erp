<?php

namespace App\Http\Middleware;

use App\Services\AuthorizationService;
use App\Services\PermissionService;
use App\Support\RoutePermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModulePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $authorization = app(AuthorizationService::class);
        if ($request->routeIs('super-admin.module') && $authorization->isPlatformModuleRequest($request)) {
            $module = (string) $request->route('module');
            $required = $authorization->platformModulePermissions($module, $request);
            abort_if($required === [], 403, 'No platform module policy configured.');
            foreach ($required as $permission) {
                abort_unless($authorization->allowsPlatform($user, $permission), 403, 'Permission denied.');
            }

            return $next($request);
        }

        // Platform users reach school modules through the unified
        // /{module} dispatcher (and bypass via allowsAnyScope below);
        // school module policies only gate school-workspace users.
        if (app(PermissionService::class)->hasPlatformAccess($user)) {
            return $next($request);
        }

        $modules = $permissions ?: [(string) $request->route('module')];
        foreach ($modules as $module) {
            $base = 'MODULE '.$module;
            $screen = $base.' / '.(string) $request->route('screen');
            $policies = RoutePermissions::requirements([$base, $screen]);
            $required = $policies[$screen] ?? $policies[$base] ?? [];
            abort_if($required === [], 403, 'No module policy configured.');
            foreach ($required as $permission) {
                abort_unless(app(PermissionService::class)->allowsAnyScope($user, $permission), 403, 'Permission denied.');
            }
        }

        return $next($request);
    }
}
