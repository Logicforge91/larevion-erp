<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:calculate-subscription-usage')]
#[Description('Command description')]
class CalculateSubscriptionUsage extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
