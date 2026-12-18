<?php

namespace App\Jobs\Concerns;

use App\Services\BackgroundTaskService;
use Throwable;

trait TracksBackgroundTask
{
    protected function startBackgroundTask(?string $message = null): void
    {
        if ($this->backgroundTaskId !== null) {
            app(BackgroundTaskService::class)->start($this->backgroundTaskId, $message);
        }
    }

    protected function updateBackgroundProgress(int $processed, ?int $total = null, ?string $message = null): void
    {
        if ($this->backgroundTaskId !== null) {
            app(BackgroundTaskService::class)->progress($this->backgroundTaskId, $processed, $total, $message);
        }
    }

    /** @param array<string, mixed> $result */
    protected function completeBackgroundTask(array $result = [], ?string $message = null): void
    {
        if ($this->backgroundTaskId !== null) {
            app(BackgroundTaskService::class)->complete($this->backgroundTaskId, $result, $message);
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->backgroundTaskId !== null) {
            app(BackgroundTaskService::class)->fail($this->backgroundTaskId, $exception ?? 'The background operation failed.');
        }
    }
}
