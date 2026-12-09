<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:generate-recurring-invoices')]
#[Description('Create invoices for subscriptions reaching their renewal date.')]
class GenerateRecurringInvoices extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->generateRecurringInvoices();
        $this->info("{$count} recurring invoices generated.");

        return self::SUCCESS;
    }
}
