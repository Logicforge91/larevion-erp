<?php

namespace App\Providers;

use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\TenantUsage;
use App\Support\TenantCache;
use App\Support\TenantContext;
use App\Support\TenantUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class TenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(TenantCache::class);
    }

    public function boot(): void
    {
        Auth::provider('tenant_eloquent', function (Application $app, array $config): TenantUserProvider {
            return new TenantUserProvider($app['hash'], $config['model'], $app->make(TenantContext::class));
        });

        Queue::createPayloadUsing(fn (string $connection, ?string $queue, array $payload): array => [
            'tenant_id' => app(TenantContext::class)->id(),
        ]);
        Queue::before(function (JobProcessing $event): void {
            $context = app(TenantContext::class);
            $tenantId = $event->job->payload()['tenant_id'] ?? null;
            $tenant = $tenantId ? Tenant::query()->findOrFail((int) $tenantId) : null;
            $context->push();
            if ($tenant) {
                $context->set($tenant);
            } else {
                $context->clear();
            }
        });
        $restoreQueueTenantContext = static function (): void {
            app(TenantContext::class)->restore();
        };
        Queue::after($restoreQueueTenantContext);
        Event::listen(JobExceptionOccurred::class, $restoreQueueTenantContext);

        foreach ([TenantMembership::class, TenantSetting::class, TenantFeature::class, TenantUsage::class] as $model) {
            $model::creating(function ($record): void {
                if (! $record->tenant_id && ($tenantId = app(TenantContext::class)->id())) {
                    $record->tenant_id = $tenantId;
                }
            });
        }
    }
}
