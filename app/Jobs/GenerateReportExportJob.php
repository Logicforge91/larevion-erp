<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Services\SchoolAdmin\ReportExportService;
use App\Services\SchoolAdmin\ReportService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateReportExportJob implements ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 900;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    /** @param array<string, mixed> $filters */
    public function __construct(
        public readonly int $schoolId,
        public readonly string $screen,
        public readonly string $format,
        public readonly array $filters,
        public readonly string $backgroundTaskId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('exports');
    }

    public function uniqueId(): string
    {
        return 'report-export:'.($this->tenantId ?? 'unknown').':'.$this->backgroundTaskId;
    }

    public function handle(ReportService $reports, ReportExportService $exporter, TenantService $tenantFiles): void
    {
        $this->runInTenantContext(function () use ($reports, $exporter, $tenantFiles): void {
            $this->startBackgroundTask('Preparing '.$reports->definitions()[$this->screen]['title'].' export.');
            $school = School::query()->findOrFail($this->schoolId);
            $definition = $reports->definitions()[$this->screen] ?? abort(404);
            $query = $reports->query($school, $this->screen, $this->filters);
            $total = (clone $query)->count();
            $processed = 0;
            $rows = (function () use ($query, &$processed, $total): \Generator {
                foreach ($query->cursor() as $row) {
                    $processed++;
                    if ($processed === 1 || $processed % 500 === 0 || $processed === $total) {
                        $this->updateBackgroundProgress($processed, $total, 'Processed '.$processed.' of '.$total.' report rows.');
                    }
                    yield (array) $row;
                }
            })();

            $extension = $this->format === 'pdf' ? 'pdf' : 'xls';
            $path = $tenantFiles->storagePathForSchool($school, 'reports/'.$this->screen.'-'.$this->backgroundTaskId.'.'.$extension);
            $content = $this->format === 'pdf'
                ? $exporter->renderPdf($school, $definition, $rows)
                : $exporter->renderExcel($school, $definition, $rows);
            Storage::disk('local')->put($path, $content);

            $this->completeBackgroundTask([
                'file_path' => $path,
                'file_name' => $this->screen.'-'.$school->getKey().'-'.now()->format('YmdHis').'.'.$extension,
            ], ucfirst($this->format).' report export is ready.');
        });
    }
}
