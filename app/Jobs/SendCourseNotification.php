<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\CourseEnrollment;
use App\Notifications\CoursePublishedNotification;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCourseNotification implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 180;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $courseId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            CourseEnrollment::query()->where('course_id', $this->courseId)->where('status', 'active')->with('student.user')->chunkById(100, function ($enrollments): void {
                foreach ($enrollments as $enrollment) {
                    if ($enrollment->student?->user) {
                        $enrollment->student->user->notify(new CoursePublishedNotification($enrollment->course));
                    }
                }
            });
        });
    }

    public function uniqueId(): string
    {
        return 'course-notification:'.($this->tenantId ?? 'unknown').':'.$this->courseId;
    }
}
