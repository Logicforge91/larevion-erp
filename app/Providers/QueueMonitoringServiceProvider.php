<?php

namespace App\Providers;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Observability for the queue: every job that exhausts its retries
 * (and lands in `failed_jobs`) is logged at error level with enough
 * context to act on — job class, connection/queue, tenant, and the
 * exception. The scheduled `failed-jobs:report` command aggregates
 * these for alerting; this listener is the per-failure trail.
 */
class QueueMonitoringServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(JobFailed::class, function (JobFailed $event): void {
            $payload = [];

            try {
                $payload = $event->job->payload();
            } catch (Throwable) {
                $payload = [];
            }

            Log::error('queue.job_failed', [
                'job' => $payload['displayName'] ?? $payload['data']['commandName'] ?? 'unknown',
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'tenant_id' => $payload['tenant_id'] ?? null,
                'exception' => $event->exception::class,
                'message' => $event->exception->getMessage(),
            ]);
        });
    }
}
