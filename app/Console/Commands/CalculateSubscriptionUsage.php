<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:calculate-usage')]
#[Description('Snapshot student, branch, and user usage for each tenant.')]
class CalculateSubscriptionUsage extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptions): int
    {
        $count = $subscriptions->calculateUsage();
        $this->info("{$count} subscription usage records updated.");

        return self::SUCCESS;
    }
}
