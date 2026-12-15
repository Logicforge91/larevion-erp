<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\Assignment;
use App\Models\Student;
use App\Notifications\AssignmentDeadlineReminderNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAssignmentDeadlineReminder implements ShouldBeUnique, ShouldQueue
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
        return 'assignment-deadline-reminder:'.($this->tenantId ?? 'unknown').':'.$this->assignmentId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $assignment = Assignment::query()->with(['academicClass', 'academicSection'])->find($this->assignmentId);
            if (! $assignment || $assignment->status !== 'published') {
                return;
            }

            Student::query()
                ->where('school_id', $assignment->school_id)
                ->where('status', 'active')
                ->where('class_name', $assignment->academicClass?->name)
                ->when($assignment->academicSection, fn ($query) => $query->where('section', $assignment->academicSection->name))
                ->whereDoesntHave('assignmentSubmissions', fn ($query) => $query->where('assignment_id', $assignment->getKey()))
                ->with('user')
                ->chunkById(100, function ($students) use ($assignment): void {
                    foreach ($students as $student) {
                        if ($student->user) {
                            $student->user->notify(new AssignmentDeadlineReminderNotification($assignment));
                        }
                    }
                });
        });
    }
}
