<?php

namespace App\Providers;

use App\Events\AssignmentEvaluated;
use App\Events\AssignmentPublished;
use App\Events\AssignmentSubmitted;
use App\Listeners\HandleAssignmentEvaluated;
use App\Listeners\HandleAssignmentPublished;
use App\Listeners\HandleAssignmentSubmitted;
use App\Listeners\RecordStudentAbsenceNotificationDelivery;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(NotificationSent::class, RecordStudentAbsenceNotificationDelivery::class);
        Event::listen(NotificationFailed::class, RecordStudentAbsenceNotificationDelivery::class);
        Event::listen(AssignmentPublished::class, HandleAssignmentPublished::class);
        Event::listen(AssignmentSubmitted::class, HandleAssignmentSubmitted::class);
        Event::listen(AssignmentEvaluated::class, HandleAssignmentEvaluated::class);
    }
}
