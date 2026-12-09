<?php

namespace App\Jobs;

use App\Models\CourseEnrollment;
use App\Notifications\CoursePublishedNotification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCourseNotification implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $courseId) {}

    public function handle(): void
    {
        CourseEnrollment::query()->withoutGlobalScopes()->where('course_id', $this->courseId)->where('status', 'active')->with('student.user')->chunkById(100, function ($enrollments): void {
            foreach ($enrollments as $enrollment) {
                if ($enrollment->student?->user) {
                    $enrollment->student->user->notify(new CoursePublishedNotification($enrollment->course));
                }
            }
        });
    }

    public function uniqueId(): string
    {
        return 'course-notification:'.$this->courseId;
    }
}
