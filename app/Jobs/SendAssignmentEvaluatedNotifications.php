<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\AssignmentEvaluation;
use App\Notifications\AssignmentWorkflowNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAssignmentEvaluatedNotifications implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $evaluationId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'assignment-evaluated-notifications:'.($this->tenantId ?? 'unknown').':'.$this->evaluationId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $evaluation = AssignmentEvaluation::query()
                ->with(['assignment.academicClass', 'assignment.academicSection', 'assignment.subject', 'submission.student.user', 'submission.student.guardians.guardian.user'])
                ->find($this->evaluationId);
            if (! $evaluation || $evaluation->status !== 'published' || ! $evaluation->submission?->student) {
                return;
            }

            $student = $evaluation->submission->student;
            $recipients = collect([$student->user])
                ->merge($student->guardians
                    ->filter(fn ($link): bool => $link->authorized_for_portal && $link->receives_academic_notices)
                    ->map(fn ($link) => $link->guardian?->user))
                ->filter(fn ($user): bool => $user !== null && $user->is_active)
                ->unique(fn ($user): int => (int) $user->getKey());

            foreach ($recipients as $recipient) {
                $recipient->notify(new AssignmentWorkflowNotification($evaluation->assignment, 'completed', $evaluation->submission->load('evaluation')));
            }
        });
    }
}
