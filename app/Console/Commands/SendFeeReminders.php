<?php

namespace App\Console\Commands;

use App\Jobs\SendFeeReminder;
use App\Models\FeeInvoice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fees:send-reminders {--school= : Limit reminders to one school ID} {--days=0 : Include invoices due within this many days}')]
#[Description('Queue fee balance reminders for parents with open invoices.')]
class SendFeeReminders extends Command
{
    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $schoolId = $this->option('school');
        $cutoff = today()->addDays($days);
        $queued = 0;

        FeeInvoice::query()
            ->withoutGlobalScopes()
            ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
            ->whereColumn('amount_paid', '<', 'total')
            ->whereDate('due_date', '<=', $cutoff)
            ->when($schoolId, fn ($query) => $query->where('school_id', (int) $schoolId))
            ->select(['id', 'tenant_id'])
            ->chunkById(100, function ($invoices) use (&$queued): void {
                foreach ($invoices as $invoice) {
                    SendFeeReminder::dispatch($invoice->id, $invoice->tenant_id);
                    $queued++;
                }
            });

        $this->info("Queued {$queued} fee reminders.");

        return self::SUCCESS;
    }
}
