<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\PermissionService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionModule
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app(PermissionService::class)->hasPlatformAccess($request->user())) {
            return $next($request);
        }

        $module = (string) $request->route('module');
        $screen = (string) $request->route('screen');
        $feature = match (true) {
            $module === 'payroll' || ($module === 'reports' && $screen === 'hr-payroll') => 'payroll',
            $module === 'transport' || ($module === 'reports' && $screen === 'transport-reports') => 'transport',
            $module === 'lms' => 'lms',
            default => null,
        };

        if ($feature === null) {
            return $next($request);
        }

        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant instanceof Tenant, 404, 'Tenant context is required.');
        abort_unless(app(SubscriptionService::class)->featureEnabled($tenant, $feature), 403, 'This module is not included in the current subscription.');

        return $next($request);
    }
}
