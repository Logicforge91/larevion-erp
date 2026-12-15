<?php

namespace App\Services;

use App\Events\CoursePublished;
use App\Jobs\SendCourseNotification;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourseService
{
    public function __construct(private readonly AuditService $auditService) {}

    /** @param array<string, mixed> $filters */
    public function paginateForViewer(School $school, User $viewer, array $filters): LengthAwarePaginator
    {
        $query = Course::query()
            ->where('school_id', $school->getKey())
            ->with(['academicYear:id,name', 'branch:id,name'])
            ->withCount(['modules', 'enrollments']);

        if ($this->isLearner($viewer)) {
            $query->where('status', 'published');
            $this->scopeToAccessibleEnrollments($query, $school, $viewer);
        } else {
            $query->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('status', $status));
        }

        return $query
            ->when($filters['search'] ?? null, function (Builder $builder, string $search): void {
                $term = '%'.$search.'%';
                $builder->where(fn (Builder $searchQuery): Builder => $searchQuery->where('title', 'like', $term)->orWhere('code', 'like', $term));
            })
            ->when($filters['academic_year_id'] ?? null, fn (Builder $builder, int $yearId): Builder => $builder->where('academic_year_id', $yearId))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 25), 1), 100));
    }

    public function findForViewer(School $school, User $viewer, int $courseId): Course
    {
        $isLearner = $this->isLearner($viewer);
        $relations = [
            'academicYear:id,name',
            'branch:id,name',
            'modules.lessons',
            'quizzes',
        ];
        if ($isLearner) {
            $relations['modules'] = fn (Builder $builder): Builder => $builder->where('status', 'published');
            $relations['modules.lessons'] = fn (Builder $builder): Builder => $builder->where('status', 'published');
            $relations['quizzes'] = fn (Builder $builder): Builder => $builder->where('status', 'published');
        }

        $query = Course::query()->where('school_id', $school->getKey())->with($relations);

        if ($isLearner) {
            $query->where('status', 'published');
            $this->scopeToAccessibleEnrollments($query, $school, $viewer);
        }

        return $query->findOrFail($courseId);
    }

    /** @param array<string, mixed> $payload */
    public function create(School $school, User $actor, array $payload): Course
    {
        $this->authorizeStaff($actor);
        if (isset($payload['branch_id'])) {
            $school->branches()->findOrFail($payload['branch_id']);
        }
        if (isset($payload['academic_year_id'])) {
            $school->academicYears()->findOrFail($payload['academic_year_id']);
        }

        $course = DB::transaction(function () use ($school, $actor, $payload): Course {
            $course = Course::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'branch_id' => $payload['branch_id'] ?? null,
                'academic_year_id' => $payload['academic_year_id'] ?? null,
                'created_by' => $actor->getKey(),
                'title' => $payload['title'],
                'code' => $payload['code'] ?? null,
                'description' => $payload['description'] ?? null,
                'thumbnail_path' => $payload['thumbnail_path'] ?? null,
                'status' => 'draft',
                'visibility' => $payload['visibility'] ?? 'school',
                'metadata' => $payload['metadata'] ?? null,
            ]);
            $this->auditService->record($school, 'course.created', Course::class, $course->getKey());

            return $course;
        });

        return $course->load(['academicYear:id,name', 'branch:id,name']);
    }

    public function publish(School $school, User $actor, int $courseId): Course
    {
        $course = Course::query()->where('school_id', $school->getKey())->with('modules.lessons')->findOrFail($courseId);
        $this->authorizeStaff($actor, $course);
        if ($course->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft courses can be published.']);
        }
        if ($course->modules->isEmpty() || $course->modules->flatMap->lessons->isEmpty()) {
            throw ValidationException::withMessages(['course' => 'A course must contain at least one module and lesson before publishing.']);
        }

        $published = DB::transaction(function () use ($course, $school, $actor): Course {
            $course->update(['status' => 'published', 'published_by' => $actor->getKey(), 'published_at' => now()]);
            $course->modules()->update(['status' => 'published']);
            $course->lessons()->update(['status' => 'published', 'published_at' => now()]);
            $this->auditService->record($school, 'course.published', Course::class, $course->getKey());

            return $course->refresh()->load(['modules.lessons', 'academicYear:id,name', 'branch:id,name']);
        });

        CoursePublished::dispatch($published);
        SendCourseNotification::dispatch($published->getKey());

        return $published;
    }

    public function enroll(School $school, User $actor, int $courseId, int $studentId): CourseEnrollment
    {
        $course = Course::query()->where('school_id', $school->getKey())->findOrFail($courseId);
        $this->authorizeStaff($actor, $course);
        abort_unless($course->status === 'published', 409, 'Only published courses can accept enrollments.');
        $student = $school->students()->findOrFail($studentId);

        $enrollment = DB::transaction(function () use ($school, $actor, $course, $student): CourseEnrollment {
            $enrollment = CourseEnrollment::query()->updateOrCreate(
                ['course_id' => $course->getKey(), 'student_id' => $student->getKey()],
                [
                    'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'enrolled_by' => $actor->getKey(),
                    'status' => 'active', 'enrolled_at' => now(), 'completed_at' => null,
                ],
            );
            $this->auditService->record($school, 'course.enrolled', CourseEnrollment::class, $enrollment->getKey(), ['course_id' => $course->getKey(), 'student_id' => $student->getKey()]);

            return $enrollment;
        });

        return $enrollment->load(['course:id,title,code', 'student:id,first_name,last_name,admission_number']);
    }

    public function studentForActor(School $school, User $actor): Student
    {
        abort_unless($actor->role === 'student', 403, 'Only student accounts can access student learning actions.');
        $student = $school->students()->where('user_id', $actor->getKey())->first();
        abort_unless($student, 403, 'This student account is not linked to a student profile.');

        return $student;
    }

    public function ensureEnrolled(School $school, Course $course, Student $student): CourseEnrollment
    {
        abort_unless((int) $course->school_id === (int) $school->getKey(), 404, 'Course not found.');

        return CourseEnrollment::query()->where('course_id', $course->getKey())->where('student_id', $student->getKey())->whereIn('status', ['active', 'completed'])->firstOrFail();
    }

    /** @return array<int, int> */
    public function studentIdsForViewer(School $school, User $viewer): array
    {
        if (! $this->isLearner($viewer)) {
            return [];
        }

        $students = $school->students();
        if ($viewer->role === 'student') {
            $students->where('user_id', $viewer->getKey());
        } else {
            $students->whereHas('guardians', fn (Builder $query): Builder => $query
                ->where('authorized_for_portal', true)
                ->whereHas('guardian', fn (Builder $guardianQuery): Builder => $guardianQuery->where('user_id', $viewer->getKey())));
        }

        return $students->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    public function authorizeStaff(User $actor, ?Course $course = null): void
    {
        abort_unless(in_array($actor->role, ['super_admin', 'school_admin', 'principal', 'teacher'], true), 403, 'Only authorized staff can manage courses.');
        if ($course && $actor->role === 'teacher') {
            abort_unless((int) $course->created_by === (int) $actor->getKey(), 403, 'You are not assigned to this course.');
        }
    }

    private function isLearner(User $viewer): bool
    {
        return in_array($viewer->role, ['student', 'parent'], true);
    }

    private function scopeToAccessibleEnrollments(Builder $query, School $school, User $viewer): void
    {
        $studentIds = $this->studentIdsForViewer($school, $viewer);
        if ($studentIds === []) {
            $query->whereKey(0);

            return;
        }

        $query->whereHas('enrollments', fn (Builder $enrollmentQuery): Builder => $enrollmentQuery
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['active', 'completed']));
    }
}
