<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\Assignment;
use App\Models\Student;
use App\Notifications\AssignmentWorkflowNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAssignmentPublishedNotifications implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $assignmentId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'assignment-published-notifications:'.($this->tenantId ?? 'unknown').':'.$this->assignmentId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $assignment = Assignment::query()
                ->with(['academicClass', 'academicSection', 'subject'])
                ->find($this->assignmentId);
            if (! $assignment || $assignment->status !== 'published') {
                return;
            }

            Student::query()
                ->where('school_id', $assignment->school_id)
                ->where('status', 'active')
                ->where('class_name', $assignment->academicClass?->name)
                ->where('academic_year_id', $assignment->academic_year_id)
                ->when($assignment->academicSection, fn ($query) => $query->where('section', $assignment->academicSection->name))
                ->when($assignment->branch_id, fn ($query) => $query->where('branch_id', $assignment->branch_id))
                ->with(['user', 'guardians.guardian.user'])
                ->chunkById(100, function ($students) use ($assignment): void {
                    foreach ($students as $student) {
                        $recipients = collect([$student->user])
                            ->merge($student->guardians
                                ->filter(fn ($link): bool => $link->authorized_for_portal && $link->receives_academic_notices)
                                ->map(fn ($link) => $link->guardian?->user))
                            ->filter(fn ($user): bool => $user !== null && $user->is_active)
                            ->unique(fn ($user): int => (int) $user->getKey());

                        foreach ($recipients as $recipient) {
                            $recipient->notify(new AssignmentWorkflowNotification($assignment, 'published'));
                        }
                    }
                });
        });
    }
}
