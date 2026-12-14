<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\School;
use App\Models\Tenant;
use App\Services\PermissionService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionFeature
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (app(PermissionService::class)->hasPlatformAccess($request->user())) {
            return $next($request);
        }

        $tenant = app(TenantContext::class)->get();
        if (! $tenant && $request->route('school')) {
            $schoolId = data_get($request->route('school'), 'id', $request->route('school'));
            $tenant = School::query()->whereKey($schoolId)->firstOrFail()->tenant;
        }
        abort_unless($tenant instanceof Tenant, 404, 'Tenant context is required.');
        abort_unless($tenant->status === 'active', 423, 'This school workspace is not active.');
        $subscriptions = app(SubscriptionService::class);

        if (str_starts_with($feature, 'limit.')) {
            $metric = substr($feature, 6);
            $schoolIds = $tenant->schools()->pluck('id');
            $current = match ($metric) {
                'students' => DB::table('students')->whereIn('school_id', $schoolIds)->count(),
                'branches' => Branch::query()->whereIn('school_id', $schoolIds)->count(),
                'users' => DB::table('users')->whereIn('school_id', $schoolIds)->count(),
                default => abort(500, 'Unknown subscription limit.'),
            };
            $subscriptions->assertWithinLimit($tenant, $metric, (int) $current);
        } else {
            abort_unless($subscriptions->featureEnabled($tenant, $feature), 403, 'This module is not included in the current subscription.');
        }

        return $next($request);
    }
}
