<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every scheduled command runs on exactly one server
// (onOneServer takes a cache lock — Redis in production) and never
// overlaps itself (withoutOverlapping, mutex advanced every 3 hours
// so a hung run cannot block the task forever). Names make each
// mutex stable and greppable in `schedule:list` output.
Schedule::command('subscriptions:check-expired')
    ->hourly()->name('subscriptions.check-expired')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('subscriptions:apply-grace-policy')
    ->hourly()->name('subscriptions.apply-grace-policy')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('subscriptions:send-renewal-reminders')
    ->daily()->name('subscriptions.send-renewal-reminders')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('subscriptions:generate-recurring-invoices')
    ->daily()->name('subscriptions.generate-recurring-invoices')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('subscriptions:calculate-usage')
    ->daily()->name('subscriptions.calculate-usage')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('fees:generate-invoices')
    ->daily()->name('fees.generate-invoices')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('fees:send-reminders')
    ->daily()->name('fees.send-reminders')
    ->onOneServer()->withoutOverlapping(180);
Schedule::command('app:dispatch-scheduled-reports')
    ->everyMinute()->name('reports.dispatch-scheduled')
    ->onOneServer()->withoutOverlapping(10);

// Queue observability: alert (non-zero exit) when failures spike,
// and prune the failed_jobs table so it cannot grow unbounded.
Schedule::command('failed-jobs:report --hours=24')
    ->hourly()->name('queue.failed-jobs-report')
    ->onOneServer()->withoutOverlapping(30);
Schedule::command('queue:prune-failed --hours=168')
    ->daily()->name('queue.prune-failed')
    ->onOneServer()->withoutOverlapping(180);

// Daily database + public-files backup (config/backup.php: disk,
// retention, checksum sidecars). Point BACKUP_DISK at S3 in production
// so the backup does not live on the same host as the database.
Schedule::command('db:backup --include-files')
    ->dailyAt('02:15')->name('db.backup')
    ->onOneServer()->withoutOverlapping(180);

// Refresh application caches automatically each night. Platform admins can
// run the same flow manually from System Settings.
Schedule::command('app:cache-clear')
    ->dailyAt('03:00')->name('app.cache-refresh')
    ->onOneServer()->withoutOverlapping(30);

// Performance observability: keep the metric store bounded and emit a
// structured alert when the recent request window crosses its thresholds.
Schedule::command('app:performance-report --minutes=60')
    ->everyFifteenMinutes()->name('performance.report')
    ->onOneServer()->withoutOverlapping(10);
Schedule::command('app:prune-performance-metrics')
    ->dailyAt('03:30')->name('performance.prune')
    ->onOneServer()->withoutOverlapping(30);
