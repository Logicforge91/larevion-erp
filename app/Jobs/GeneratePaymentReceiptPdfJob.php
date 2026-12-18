<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\PaymentReceipt;
use App\Models\School;
use App\Services\PaymentReceiptPdfService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GeneratePaymentReceiptPdfJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $schoolId, public readonly int $receiptId, public readonly string $backgroundTaskId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('pdf');
    }

    public function uniqueId(): string
    {
        return 'payment-receipt-pdf:'.($this->tenantId ?? 'unknown').':'.$this->receiptId;
    }

    public function handle(PaymentReceiptPdfService $pdf, TenantService $tenantFiles): void
    {
        $this->runInTenantContext(function () use ($pdf, $tenantFiles): void {
            $this->startBackgroundTask('Generating payment receipt PDF.');
            $school = School::query()->findOrFail($this->schoolId);
            $receipt = PaymentReceipt::query()->where('school_id', $school->getKey())->whereKey($this->receiptId)->firstOrFail();
            $path = $tenantFiles->storagePathForSchool($school, 'receipts/'.$receipt->receipt_number.'-'.$this->backgroundTaskId.'.pdf');
            Storage::disk('local')->put($path, $pdf->render($receipt, $school));
            $this->completeBackgroundTask(['file_path' => $path, 'file_name' => $receipt->receipt_number.'.pdf'], 'Payment receipt PDF is ready.');
        });
    }
}
