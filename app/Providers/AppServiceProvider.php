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
use App\Services\ConfigurationService;
use App\Services\SuperAdminService;
use App\Support\TenantContext;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConfigurationService::class);
    }

    public function boot(): void
    {
        View::share('hasViteAssets', file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')));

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

        Http::globalOptions([
            'timeout' => (int) config('api.http.timeout', 10),
            'connect_timeout' => (int) config('api.http.connect_timeout', 3),
        ]);

        $slowQueryThreshold = (int) config('database.slow_query_ms', 500);
        if ($slowQueryThreshold > 0) {
            DB::whenQueryingForLongerThan($slowQueryThreshold, function (Connection $connection, QueryExecuted $query): void {
                Log::warning('database.slow_query', [
                    'connection' => $connection->getName(),
                    'time_ms' => $query->time,
                    'sql' => Str::limit($query->sql, 2000, ''),
                    'bindings_count' => count($query->bindings),
                    'tenant_id' => app(TenantContext::class)->id(),
                    'route' => app()->bound('request') ? request()->route()?->getName() : null,
                ]);
            });
        }
    }
}
