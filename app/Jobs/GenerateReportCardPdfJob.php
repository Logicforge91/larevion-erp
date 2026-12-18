<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\ReportCard;
use App\Models\School;
use App\Services\ReportCardPdfService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateReportCardPdfJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $schoolId, public readonly int $reportCardId, public readonly string $backgroundTaskId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('pdf');
    }

    public function uniqueId(): string
    {
        return 'report-card-pdf:'.($this->tenantId ?? 'unknown').':'.$this->reportCardId;
    }

    public function handle(ReportCardPdfService $pdf, TenantService $tenantFiles): void
    {
        $this->runInTenantContext(function () use ($pdf, $tenantFiles): void {
            $this->startBackgroundTask('Generating report-card PDF.');
            $school = School::query()->findOrFail($this->schoolId);
            $record = ReportCard::query()->where('school_id', $school->getKey())->whereKey($this->reportCardId)->firstOrFail();
            $path = $tenantFiles->storagePathForSchool($school, 'reports/report-card-'.$record->getKey().'-'.$this->backgroundTaskId.'.pdf');
            Storage::disk('local')->put($path, $pdf->render($record));
            $this->completeBackgroundTask(['file_path' => $path, 'file_name' => 'report-card-'.$record->getKey().'.pdf'], 'Report-card PDF is ready.');
        });
    }
}
