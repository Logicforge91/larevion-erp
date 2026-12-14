<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\Tenant;
use App\Policies\StudentPolicy;
use App\Policies\TenantPolicy;
use App\Support\WorkspaceRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::share('hasViteAssets', file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')));

        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        View::composer('layouts.edunexa', WorkspaceRegistry::composeLayout(...));
    }
}
