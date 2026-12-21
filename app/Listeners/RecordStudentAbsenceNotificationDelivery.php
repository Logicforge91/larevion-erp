<?php

namespace App\Listeners;

use App\Models\AttendanceNotificationLog;
use App\Notifications\StudentAbsenceNotification;
use App\Support\TenantContext;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Throwable;

class RecordStudentAbsenceNotificationDelivery
{
    /**
     * Record the final delivery state for an absence notification.
     */
    public function handle(NotificationSent|NotificationFailed $event): void
    {
        $tenantId = app(TenantContext::class)->id();

        if (! $event->notification instanceof StudentAbsenceNotification || $tenantId === null) {
            return;
        }

        $attributes = $event instanceof NotificationSent
            ? ['status' => 'sent', 'sent_at' => now(), 'updated_at' => now()]
            : [
                'status' => 'failed',
                'failure_reason' => $this->failureReason($event->data['exception'] ?? null),
                'updated_at' => now(),
            ];

        AttendanceNotificationLog::query()
            ->where('id', $event->notification->notificationLogId)
            ->where('tenant_id', $tenantId)
            ->update($attributes);
    }

    private function failureReason(mixed $exception): string
    {
        return $exception instanceof Throwable ? $exception->getMessage() : 'Delivery failed.';
    }
}
