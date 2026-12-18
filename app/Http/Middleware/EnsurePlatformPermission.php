<?php

namespace App\Http\Middleware;

use App\Services\AuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformPermission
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
        abort_unless($authorization->hasPlatformAccess($user), 403, 'Platform access required.');

        $required = $permissions ?: $authorization->platformPermissionsForRoute($request->route());
        abort_if($required === [], 403, 'No platform authorization policy configured.');
        foreach ($required as $permission) {
            abort_unless($authorization->allowsPlatform($user, $permission), 403, 'Permission denied.');
        }

        return $next($request);
    }
}
