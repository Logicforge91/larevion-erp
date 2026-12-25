<?php

namespace App\Console\Commands;

use App\Services\PerformanceTelemetryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:performance-report {--minutes=60 : Time window to inspect}')]
#[Description('Report slow requests, errors, and duplicate query alerts.')]
class PerformanceReport extends Command
{
    public function handle(PerformanceTelemetryService $telemetry): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $report = $telemetry->report($minutes);
        $summary = $report['summary'];

        $this->table(['Metric', 'Value'], [
            ['Requests', $summary['requests']],
            ['Slow requests', $summary['slow_requests']],
            ['Error rate', $summary['error_rate_percent'].'%'],
            ['Average duration', $summary['average_duration_ms'].' ms'],
            ['P95 duration', $summary['p95_duration_ms'].' ms'],
            ['Duplicate queries', $summary['duplicate_queries']],
        ]);

        foreach ($report['alerts'] as $alert) {
            $this->error($alert);
        }

        return $report['alerts'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
