<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\FeeInvoice;
use App\Notifications\FeeDueReminderNotification;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendFeeReminder implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $invoiceId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'fee-reminder:'.($this->tenantId ?? 'unknown').':'.$this->invoiceId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $invoice = FeeInvoice::query()
                ->with(['student.guardians.guardian.user', 'school'])
                ->find($this->invoiceId);
            if (! $invoice || in_array($invoice->status, ['draft', 'cancelled', 'paid'], true)) {
                return;
            }

            $outstandingMinor = max(0, Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid));
            if ($outstandingMinor === 0) {
                return;
            }

            foreach ($invoice->student?->guardians ?? [] as $link) {
                if ($link->receives_financial_notices && $link->guardian?->user) {
                    $link->guardian->user->notify(new FeeDueReminderNotification($invoice));
                }
            }
        });
    }
}
