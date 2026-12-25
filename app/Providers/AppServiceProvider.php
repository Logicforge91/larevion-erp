<?php

namespace App\Providers;

use App\Models\ApprovalRequest;
use App\Models\RouteStop;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\Tenant;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Policies\ApprovalRequestPolicy;
use App\Policies\StudentPolicy;
use App\Policies\TenantPolicy;
use App\Policies\TransportPolicy;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\TenantRepository;
use App\Services\ConfigurationService;
use App\Services\SuperAdminService;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConfigurationService::class);
        $this->app->bind(TenantRepositoryInterface::class, TenantRepository::class);
    }

    public function boot(): void
    {
        View::share('hasViteAssets', file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')));

        Event::listen(QueryExecuted::class, function (QueryExecuted $query): void {
            if (! app()->bound('request')) {
                return;
            }

            $request = request();
            $request->attributes->set(
                'db_query_count',
                (int) $request->attributes->get('db_query_count', 0) + 1,
            );
            $request->attributes->set(
                'db_query_time_ms',
                (float) $request->attributes->get('db_query_time_ms', 0.0) + $query->time,
            );

            $signature = (string) preg_replace('/\s+/', ' ', trim($query->sql));
            $signatures = $request->attributes->get('db_query_signatures', []);
            $signatures[$query->connectionName.'|'.$signature] = ($signatures[$query->connectionName.'|'.$signature] ?? 0) + 1;
            $request->attributes->set('db_query_signatures', $signatures);

            $threshold = (int) config('database.slow_query_ms', 500);
            if ($query->time >= $threshold) {
                Log::warning('performance.slow_query', [
                    'request_id' => $request->attributes->get('request_id'),
                    'route' => $request->route()?->getName(),
                    'method' => $request->method(),
                    'path' => '/'.ltrim($request->path(), '/'),
                    'connection' => $query->connectionName,
                    'duration_ms' => round($query->time, 2),
                    'sql' => $signature,
                ]);
            }
        });

        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(ApprovalRequest::class, ApprovalRequestPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        foreach ([Vehicle::class, TransportDriver::class, TransportRoute::class, RouteStop::class, StudentTransportAllocation::class, VehicleMaintenance::class] as $model) {
            Gate::policy($model, TransportPolicy::class);
        }

        Gate::before(function ($user, string $ability): ?bool {
            if ($user !== null && app(SuperAdminService::class)->isSuperAdmin($user)) {
                return true;
            }

            return null;
        });

        View::composer('layouts.edunexa', WorkspaceRegistry::composeLayout(...));

    }
}
