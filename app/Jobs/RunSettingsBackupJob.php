<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class RunSettingsBackupJob implements ShouldQueue
{
    use Queueable, TracksBackgroundTask;

    public int $tries = 2;

    public int $timeout = 1800;

    public function __construct(public readonly string $backgroundTaskId)
    {
        $this->onQueue('maintenance');
    }

    public function handle(): void
    {
        $this->startBackgroundTask('Creating a database backup and file archive.');
        $exitCode = Artisan::call('db:backup', ['--include-files' => true]);
        if ($exitCode !== 0) {
            throw new \RuntimeException(Str::limit(trim(Artisan::output()) ?: 'The backup command failed.', 1000));
        }

        $this->completeBackgroundTask([], 'Backup completed successfully.');
    }
}
