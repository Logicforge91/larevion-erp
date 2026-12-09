<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:check-expired')]
#[Description('Move expired subscriptions into their grace period.')]
class CheckExpiredSubscriptions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->checkExpired();
        $this->info("{$count} subscriptions entered the grace period.");

        return self::SUCCESS;
    }
}
