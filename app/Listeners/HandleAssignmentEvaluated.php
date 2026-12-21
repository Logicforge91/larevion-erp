<?php

namespace App\Listeners;

use App\Events\AssignmentEvaluated;
use App\Jobs\SendAssignmentEvaluatedNotifications;

class HandleAssignmentEvaluated
{
    /**
     * Queue the notification for the student and authorized guardians.
     */
    public function handle(AssignmentEvaluated $event): void
    {
        $tenantId = $event->evaluation->getAttribute('tenant_id');

        SendAssignmentEvaluatedNotifications::dispatch(
            $event->evaluation->getKey(),
            is_numeric($tenantId) ? (int) $tenantId : null,
        );
    }
}
