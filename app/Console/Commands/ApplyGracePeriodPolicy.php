<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:apply-grace-policy')]
#[Description('Suspend tenant access after the subscription grace period.')]
class ApplyGracePeriodPolicy extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->applyGracePeriodPolicy();
        $this->info("{$count} expired subscriptions were suspended.");

        return self::SUCCESS;
    }
}
