<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\TenantUsage;
use App\Notifications\StudentAbsenceNotification;
use App\Policies\StudentPolicy;
use App\Policies\TenantPolicy;
use App\Support\TenantContext;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->notification instanceof StudentAbsenceNotification) {
                DB::table('attendance_notification_logs')->where('id', $event->notification->notificationLogId)->update(['status' => 'sent', 'sent_at' => now(), 'updated_at' => now()]);
            }
        });
        Event::listen(NotificationFailed::class, function (NotificationFailed $event): void {
            if ($event->notification instanceof StudentAbsenceNotification) {
                DB::table('attendance_notification_logs')->where('id', $event->notification->notificationLogId)->update([
                    'status' => 'failed',
                    'failure_reason' => $event->data['exception']->getMessage() ?? 'Delivery failed.',
                    'updated_at' => now(),
                ]);
            }
        });
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        foreach ([TenantMembership::class, TenantSetting::class, TenantFeature::class, TenantUsage::class] as $model) {
            $model::creating(function ($record): void {
                if (! $record->tenant_id && app(TenantContext::class)->id()) {
                    $record->tenant_id = app(TenantContext::class)->id();
                }
            });
        }
    }
}
