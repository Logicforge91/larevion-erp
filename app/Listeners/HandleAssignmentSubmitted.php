<?php

namespace App\Listeners;

use App\Events\AssignmentSubmitted;
use App\Jobs\SendAssignmentSubmittedNotification;

class HandleAssignmentSubmitted
{
    /**
     * Queue the notification for the responsible teacher.
     */
    public function handle(AssignmentSubmitted $event): void
    {
        $tenantId = $event->submission->getAttribute('tenant_id');

        SendAssignmentSubmittedNotification::dispatch(
            $event->submission->getKey(),
            is_numeric($tenantId) ? (int) $tenantId : null,
        );
    }
}
