<?php

namespace App\Providers;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Support\TenantCache;
use App\Support\TenantContext;
use App\Support\TenantUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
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
        $activeJobContexts = [];
        Queue::before(function (JobProcessing $event) use (&$activeJobContexts): void {
            $context = app(TenantContext::class);
            $tenantId = $event->job->payload()['tenant_id'] ?? null;
            $tenant = $tenantId ? Tenant::query()->findOrFail((int) $tenantId) : null;
            $context->push();
            $activeJobContexts[(string) $event->job->getJobId()] = true;
            if ($tenant) {
                $context->set($tenant);
            } else {
                $context->clear();
            }
        });
        $restoreQueueTenantContext = static function (JobProcessed|JobExceptionOccurred|JobFailed $event) use (&$activeJobContexts): void {
            $jobId = (string) $event->job->getJobId();
            if (! isset($activeJobContexts[$jobId])) {
                return;
            }

            unset($activeJobContexts[$jobId]);
            app(TenantContext::class)->restore();
        };
        Queue::after($restoreQueueTenantContext);
        Event::listen(JobExceptionOccurred::class, $restoreQueueTenantContext);
        Event::listen(JobFailed::class, $restoreQueueTenantContext);

        Event::listen('eloquent.saving: *', static function (string $event, array $payload): void {
            $record = $payload[0] ?? null;
            if ($record instanceof TenantMembership || ! $record instanceof Model || ! array_key_exists(TenantScope::class, $record->getGlobalScopes())) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null && in_array('tenant_id', $record->getFillable(), true)) {
                $record->setAttribute('tenant_id', $tenantId);
            }
        });
    }
}
