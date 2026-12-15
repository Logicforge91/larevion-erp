<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Failed-job monitor (scheduled hourly from routes/console.php).
 *
 * Summarises `failed_jobs` over a trailing window grouped by
 * connection/queue/job class, logs the summary, and exits non-zero
 * when the count reaches the alert threshold so external cron/uptime
 * monitoring fires. Inspect or retry individual failures with
 * `queue:failed`, `queue:retry` and `queue:prune-failed`.
 */
#[Signature('failed-jobs:report {--hours=24 : Trailing window in hours} {--threshold= : Failure count that exits non-zero (default: config queue.failed.monitor_threshold)}')]
#[Description('Report failed queue jobs in a trailing window; exit non-zero over the alert threshold.')]
class ReportFailedJobs extends Command
{
    public function handle(): int
    {
        if (! Schema::hasTable('failed_jobs')) {
            $this->warn('failed_jobs table does not exist yet; nothing to report.');

            return self::SUCCESS;
        }

        $hours = max(1, (int) $this->option('hours'));
        $threshold = $this->option('threshold') !== null && $this->option('threshold') !== ''
            ? (int) $this->option('threshold')
            : (int) config('queue.failed.monitor_threshold', 25);
        $since = now()->subHours($hours);

        $rows = DB::table('failed_jobs')
            ->where('failed_at', '>=', $since)
            ->orderByDesc('failed_at')
            ->limit(10000)
            ->get(['connection', 'queue', 'payload', 'failed_at']);

        $total = $rows->count();

        $grouped = $rows
            ->groupBy(fn ($row): string => $row->connection.'|'.$row->queue.'|'.$this->jobName($row->payload ?? ''))
            ->map(fn ($group) => $group->count())
            ->sortDesc();

        $this->info("Failed jobs in the last {$hours}h: {$total} (alert threshold: {$threshold}).");

        if ($total > 0) {
            $this->table(
                ['Connection | Queue | Job', 'Failures'],
                $grouped->map(fn (int $count, string $key): array => [$key, $count])->values()->all(),
            );
        }

        Log::log($total >= $threshold ? 'error' : 'info', 'queue.failed_jobs_report', [
            'window_hours' => $hours,
            'total' => $total,
            'threshold' => $threshold,
            'by_job' => $grouped->all(),
        ]);

        if ($total >= $threshold) {
            $this->error("Failed-job alert threshold reached ({$total} >= {$threshold}).");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function jobName(string $payload): string
    {
        $decoded = json_decode($payload, true);

        if (is_array($decoded)) {
            return (string) ($decoded['displayName'] ?? $decoded['data']['commandName'] ?? 'unknown');
        }

        return 'unknown';
    }
}
