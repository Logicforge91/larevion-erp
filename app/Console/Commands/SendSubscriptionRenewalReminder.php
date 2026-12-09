<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:send-renewal-reminders')]
#[Description('Email school owners about subscriptions renewing soon.')]
class SendSubscriptionRenewalReminder extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->sendRenewalReminders();
        $this->info("Renewal reminders sent for {$count} subscriptions.");

        return self::SUCCESS;
    }
}
