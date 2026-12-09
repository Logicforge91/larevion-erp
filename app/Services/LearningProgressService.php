<?php

namespace App\Services;

use App\Events\LessonCompleted;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LearningProgressService
{
    public function __construct(
        private readonly CourseService $courseService,
        private readonly AuditService $auditService,
    ) {}

    /** @param array<string, mixed> $payload */
    public function markLesson(School $school, User $actor, int $lessonId, array $payload): LessonProgress
    {
        $student = $this->courseService->studentForActor($school, $actor);
        $lesson = Lesson::query()->where('school_id', $school->getKey())->with('course')->findOrFail($lessonId);
        $course = $lesson->course;
        abort_unless($course && $course->status === 'published', 409, 'Only published course lessons can be completed.');
        $this->courseService->ensureEnrolled($school, $course, $student);

        $progressPercent = (float) $payload['progress_percent'];
        $status = $progressPercent >= 100 ? 'completed' : ($progressPercent > 0 ? 'in_progress' : 'not_started');
        $completedNow = false;
        $progress = DB::transaction(function () use ($school, $student, $lesson, $course, $progressPercent, $status, &$completedNow): LessonProgress {
            $existing = LessonProgress::query()->where('lesson_id', $lesson->getKey())->where('student_id', $student->getKey())->first();
            $wasCompleted = $existing?->status === 'completed';
            $progress = LessonProgress::query()->updateOrCreate(
                ['lesson_id' => $lesson->getKey(), 'student_id' => $student->getKey()],
                [
                    'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'course_id' => $course->getKey(),
                    'status' => $status, 'progress_percent' => $progressPercent,
                    'started_at' => $existing?->started_at ?? ($progressPercent > 0 ? now() : null),
                    'completed_at' => $status === 'completed' ? ($existing?->completed_at ?? now()) : null,
                    'last_accessed_at' => now(),
                ],
            );
            if ($status === 'completed' && ! $wasCompleted) {
                $completedNow = true;
                $this->auditService->record($school, 'lesson.completed', LessonProgress::class, $progress->getKey(), ['lesson_id' => $lesson->getKey(), 'student_id' => $student->getKey()]);
            }

            return $progress;
        });

        if ($completedNow) {
            LessonCompleted::dispatch($progress->load(['lesson', 'student']));
        }
        if ($progress->status === 'completed') {
            $this->completeEnrollmentIfReady($course, $student->getKey());
        }

        return $progress->load(['lesson:id,title,course_id', 'course:id,title', 'student:id,first_name,last_name']);
    }

    /** @return Collection<int, LessonProgress> */
    public function forCourse(School $school, User $actor, int $courseId): Collection
    {
        $student = $this->courseService->studentForActor($school, $actor);
        $course = Course::query()->where('school_id', $school->getKey())->findOrFail($courseId);
        $this->courseService->ensureEnrolled($school, $course, $student);

        return LessonProgress::query()->where('course_id', $course->getKey())->where('student_id', $student->getKey())->with('lesson:id,title,course_id')->get();
    }

    private function completeEnrollmentIfReady(Course $course, int $studentId): void
    {
        $lessonCount = $course->lessons()->where('status', 'published')->count();
        $completedCount = LessonProgress::query()->where('course_id', $course->getKey())->where('student_id', $studentId)->where('status', 'completed')->count();
        if ($lessonCount > 0 && $lessonCount === $completedCount) {
            $course->enrollments()->where('student_id', $studentId)->where('status', 'active')->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }
}
