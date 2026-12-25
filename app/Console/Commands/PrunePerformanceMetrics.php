<?php

namespace App\Console\Commands;

use App\Services\PerformanceTelemetryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:prune-performance-metrics {--days= : Retain metrics for this many days}')]
#[Description('Remove expired performance metrics according to the retention policy.')]
class PrunePerformanceMetrics extends Command
{
    public function handle(PerformanceTelemetryService $telemetry): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('performance.retention_days', 14)));
        $deleted = $telemetry->prune($days);
        $this->info("Pruned {$deleted} performance metrics older than {$days} days.");

        return self::SUCCESS;
    }
}
