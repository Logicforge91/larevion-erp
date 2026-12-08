<?php

namespace App\Providers;

use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\TenantUsage;
use App\Policies\TenantPolicy;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Gate::policy(Tenant::class, TenantPolicy::class);
        foreach ([TenantMembership::class, TenantSetting::class, TenantFeature::class, TenantUsage::class] as $model) {
            $model::creating(function ($record): void {
                if (! $record->tenant_id && app(TenantContext::class)->id()) {
                    $record->tenant_id = app(TenantContext::class)->id();
                }
            });
        }
    }
}
