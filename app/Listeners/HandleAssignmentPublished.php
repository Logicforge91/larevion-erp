<?php

namespace App\Listeners;

use App\Events\AssignmentPublished;
use App\Jobs\SendAssignmentPublishedNotifications;

class HandleAssignmentPublished
{
    /**
     * Queue notifications for the students and guardians of the assignment.
     */
    public function handle(AssignmentPublished $event): void
    {
        $tenantId = $event->assignment->getAttribute('tenant_id');

        SendAssignmentPublishedNotifications::dispatch(
            $event->assignment->getKey(),
            is_numeric($tenantId) ? (int) $tenantId : null,
        );
    }
}
