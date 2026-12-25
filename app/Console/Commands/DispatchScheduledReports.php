<?php

namespace App\Console\Commands;

use App\Jobs\GenerateReportExportJob;
use App\Models\ReportSchedule;
use App\Models\User;
use App\Services\BackgroundTaskService;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('app:dispatch-scheduled-reports')]
#[Description('Queue due school report schedules')]
class DispatchScheduledReports extends Command
{
    public function handle(BackgroundTaskService $tasks): int
    {
        $queued = 0;
        ReportSchedule::query()->withoutGlobalScopes()
            ->where('is_active', true)
            ->where('next_run_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function (Collection $rows) use ($tasks, &$queued): void {
                foreach ($rows as $row) {
                    $schedule = (new ReportSchedule)->newFromBuilder((array) $row);
                    $task = $tasks->create(
                        'report_export',
                        User::query()->withoutGlobalScopes()->find($schedule->created_by),
                        $schedule->tenant_id,
                        $schedule->school_id,
                    );
                    GenerateReportExportJob::dispatch(
                        $schedule->school_id,
                        $schedule->screen,
                        $schedule->format,
                        $schedule->filters ?? [],
                        $task->getKey(),
                        $schedule->tenant_id,
                    );
                    $schedule->forceFill([
                        'last_run_at' => now(),
                        'next_run_at' => $this->nextRun($schedule->next_run_at, $schedule->frequency),
                    ])->save();
                    $queued++;
                }
            });

        $this->info("Queued {$queued} scheduled report(s).");

        return self::SUCCESS;
    }

    private function nextRun(?CarbonInterface $current, string $frequency): CarbonInterface
    {
        $run = $current ?? now();

        return match ($frequency) {
            'daily' => $run->addDay(),
            'weekly' => $run->addWeek(),
            default => $run->addMonth(),
        };
    }
}
