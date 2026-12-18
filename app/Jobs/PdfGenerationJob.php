<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\Certificate;
use App\Models\School;
use App\Services\CertificatePdfService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PdfGenerationJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 4;

    public int $timeout = 300;

    public array $backoff = [5, 20, 60];

    public int $uniqueFor = 3600;

    public ?string $backgroundTaskId = null;

    public function __construct(public readonly int $certificateId, ?int $tenantId = null, ?string $backgroundTaskId = null)
    {
        $this->backgroundTaskId = $backgroundTaskId;
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('pdf');
    }

    public function uniqueId(): string
    {
        return 'certificate-pdf:'.($this->tenantId ?? 'unknown').':'.$this->certificateId;
    }

    public function handle(CertificatePdfService $pdf, TenantService $tenantFiles): void
    {
        $this->runInTenantContext(function () use ($pdf, $tenantFiles): void {
            $this->startBackgroundTask('Generating certificate PDF.');
            $certificate = Certificate::query()->findOrFail($this->certificateId);
            $school = School::query()->where('tenant_id', $certificate->tenant_id)->findOrFail($certificate->school_id);
            $path = $tenantFiles->storagePathForSchool($school, 'certificates/'.$certificate->certificate_number.'.pdf');
            $temporaryPath = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
            $disk = Storage::disk('local');

            try {
                $disk->put($temporaryPath, $pdf->render($certificate));
                if (! $disk->move($temporaryPath, $path)) {
                    throw new \RuntimeException('The certificate PDF could not be finalized.');
                }
                $certificate->forceFill(['disk' => 'local', 'path' => $path, 'status' => 'issued', 'generated_at' => now()])->save();
                $this->completeBackgroundTask(['file_path' => $path, 'file_name' => $certificate->certificate_number.'.pdf'], 'Certificate PDF is ready.');
            } catch (Throwable $exception) {
                $disk->delete($temporaryPath);
                throw $exception;
            }
        });
    }
}
