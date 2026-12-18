<?php

namespace App\Providers;

use App\Events\AssignmentEvaluated;
use App\Events\AssignmentPublished;
use App\Events\AssignmentSubmitted;
use App\Jobs\SendAssignmentEvaluatedNotifications;
use App\Jobs\SendAssignmentPublishedNotifications;
use App\Jobs\SendAssignmentSubmittedNotification;
use App\Notifications\StudentAbsenceNotification;
use App\Support\TenantContext;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            $tenantId = app(TenantContext::class)->id();
            if ($event->notification instanceof StudentAbsenceNotification && $tenantId !== null) {
                DB::table('attendance_notification_logs')
                    ->where('id', $event->notification->notificationLogId)
                    ->where('tenant_id', $tenantId)
                    ->update(['status' => 'sent', 'sent_at' => now(), 'updated_at' => now()]);
            }
        });
        Event::listen(NotificationFailed::class, function (NotificationFailed $event): void {
            $tenantId = app(TenantContext::class)->id();
            if ($event->notification instanceof StudentAbsenceNotification && $tenantId !== null) {
                DB::table('attendance_notification_logs')
                    ->where('id', $event->notification->notificationLogId)
                    ->where('tenant_id', $tenantId)
                    ->update([
                        'status' => 'failed',
                        'failure_reason' => $event->data['exception']->getMessage() ?? 'Delivery failed.',
                        'updated_at' => now(),
                    ]);
            }
        });
        Event::listen(AssignmentPublished::class, function (AssignmentPublished $event): void {
            SendAssignmentPublishedNotifications::dispatch($event->assignment->getKey(), $event->assignment->tenant_id);
        });
        Event::listen(AssignmentSubmitted::class, function (AssignmentSubmitted $event): void {
            SendAssignmentSubmittedNotification::dispatch($event->submission->getKey(), $event->submission->tenant_id);
        });
        Event::listen(AssignmentEvaluated::class, function (AssignmentEvaluated $event): void {
            SendAssignmentEvaluatedNotifications::dispatch($event->evaluation->getKey(), $event->evaluation->tenant_id);
        });
    }
}
