<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\Tenant;
use App\Policies\StudentPolicy;
use App\Policies\TenantPolicy;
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
        Gate::policy(Student::class, StudentPolicy::class);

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
