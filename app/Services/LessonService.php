<?php

namespace App\Services;

use App\Jobs\ProcessCourseMedia;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LessonService
{
    public function __construct(
        private readonly CourseService $courseService,
        private readonly AuditService $auditService,
    ) {}

    /** @return Collection<int, Lesson> */
    public function forCourse(School $school, User $viewer, int $courseId): Collection
    {
        $course = $this->courseService->findForViewer($school, $viewer, $courseId);

        return Lesson::query()->where('school_id', $school->getKey())->where('course_id', $course->getKey())
            ->with('module:id,title,course_id')->when(in_array($viewer->role, ['student', 'parent'], true), fn ($query) => $query->where('status', 'published'))
            ->orderBy('course_module_id')->orderBy('sort_order')->get();
    }

    /** @param array<string, mixed> $payload */
    public function create(School $school, User $actor, int $courseId, array $payload): Lesson
    {
        $course = Course::query()->where('school_id', $school->getKey())->findOrFail($courseId);
        $this->courseService->authorizeStaff($actor, $course);

        $lesson = DB::transaction(function () use ($school, $course, $payload): Lesson {
            $module = $this->moduleForPayload($school, $course, $payload);
            $lesson = Lesson::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'course_id' => $course->getKey(),
                'course_module_id' => $module->getKey(),
                'title' => $payload['title'],
                'description' => $payload['description'] ?? null,
                'content' => $payload['content'] ?? null,
                'lesson_type' => $payload['lesson_type'] ?? 'text',
                'media_path' => $payload['media_path'] ?? null,
                'media_url' => $payload['media_url'] ?? null,
                'media_processing_status' => isset($payload['media_path']) ? 'pending' : 'ready',
                'sort_order' => $payload['sort_order'] ?? ((int) $module->lessons()->max('sort_order') + 1),
                'duration_minutes' => $payload['duration_minutes'] ?? null,
                'status' => 'draft',
                'metadata' => $payload['metadata'] ?? null,
            ]);
            $this->auditService->record($school, 'lesson.created', Lesson::class, $lesson->getKey(), ['course_id' => $course->getKey()]);

            return $lesson;
        });

        if ($lesson->media_path) {
            ProcessCourseMedia::dispatch($lesson->getKey());
        }

        return $lesson->load('module:id,title,course_id');
    }

    /** @param array<string, mixed> $payload */
    private function moduleForPayload(School $school, Course $course, array $payload): CourseModule
    {
        if (isset($payload['course_module_id'])) {
            return CourseModule::query()->where('school_id', $school->getKey())->where('course_id', $course->getKey())->findOrFail($payload['course_module_id']);
        }

        $nextOrder = (int) $course->modules()->max('sort_order') + 1;

        return CourseModule::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'course_id' => $course->getKey(),
            'title' => $payload['module_title'] ?? 'Module '.$nextOrder,
            'description' => $payload['module_description'] ?? null,
            'sort_order' => $nextOrder,
            'status' => 'draft',
        ]);
    }
}
