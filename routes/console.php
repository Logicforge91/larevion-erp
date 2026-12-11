<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:check-expired')->hourly()->withoutOverlapping();
Schedule::command('subscriptions:apply-grace-policy')->hourly()->withoutOverlapping();
Schedule::command('subscriptions:send-renewal-reminders')->daily()->withoutOverlapping();
Schedule::command('subscriptions:generate-recurring-invoices')->daily()->withoutOverlapping();
Schedule::command('subscriptions:calculate-usage')->daily()->withoutOverlapping();
Schedule::command('fees:generate-invoices')->daily()->withoutOverlapping();
Schedule::command('fees:send-reminders')->daily()->withoutOverlapping();
