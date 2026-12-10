<?php

namespace App\Jobs;

use App\Models\Certificate;
use App\Models\School;
use App\Services\CertificatePdfService;
use App\Services\TenantService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PdfGenerationJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [5, 20, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $certificateId) {}

    public function uniqueId(): string
    {
        return 'certificate-pdf:'.$this->certificateId;
    }

    public function handle(CertificatePdfService $pdf, TenantService $tenantFiles): void
    {
        $certificate = Certificate::withoutGlobalScopes()->findOrFail($this->certificateId);
        $school = School::withoutGlobalScopes()->where('tenant_id', $certificate->tenant_id)->findOrFail($certificate->school_id);
        $path = $tenantFiles->storagePathForSchool($school, 'certificates/'.$certificate->certificate_number.'.pdf');
        $temporaryPath = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        $disk = Storage::disk('local');

        try {
            $disk->put($temporaryPath, $pdf->render($certificate));
            if (! $disk->move($temporaryPath, $path)) {
                throw new \RuntimeException('The certificate PDF could not be finalized.');
            }
            $certificate->forceFill(['disk' => 'local', 'path' => $path, 'status' => 'issued', 'generated_at' => now()])->save();
        } catch (Throwable $exception) {
            $disk->delete($temporaryPath);
            throw $exception;
        }
    }
}
