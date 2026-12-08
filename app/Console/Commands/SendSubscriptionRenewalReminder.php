<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-subscription-renewal-reminder')]
#[Description('Command description')]
class SendSubscriptionRenewalReminder extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
