<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\AssignmentSubmission;
use App\Notifications\AssignmentWorkflowNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAssignmentSubmittedNotification implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $submissionId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'assignment-submitted-notification:'.($this->tenantId ?? 'unknown').':'.$this->submissionId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $submission = AssignmentSubmission::query()
                ->with(['assignment.academicClass', 'assignment.academicSection', 'assignment.subject', 'assignment.teacher', 'assignment.creator', 'student'])
                ->find($this->submissionId);
            if (! $submission || ! $submission->assignment) {
                return;
            }

            $recipient = $submission->assignment->teacher ?: $submission->assignment->creator;
            if ($recipient?->is_active) {
                $recipient->notify(new AssignmentWorkflowNotification($submission->assignment, 'submitted', $submission));
            }
        });
    }
}
