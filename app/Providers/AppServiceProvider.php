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
use App\Support\WorkspaceRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
    }
}
