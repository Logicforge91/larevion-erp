<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\Payment;
use App\Notifications\FeePaymentReceivedNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendFeePaymentNotifications implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $paymentId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'fee-payment-notifications:'.($this->tenantId ?? 'unknown').':'.$this->paymentId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $payment = Payment::query()
                ->with(['student.guardians.guardian.user', 'invoice', 'receipt'])
                ->find($this->paymentId);
            if (! $payment || $payment->status !== 'succeeded') {
                return;
            }

            foreach ($payment->student?->guardians ?? [] as $link) {
                $recipient = $link->guardian?->user;
                if (! $recipient || ! $recipient->is_active || ! $link->authorized_for_portal || ! $link->receives_financial_notices) {
                    continue;
                }

                $recipient->notify(new FeePaymentReceivedNotification($payment));
            }
        });
    }
}
