<?php

namespace App\Services;

use App\Events\AssignmentPublished;
use App\Jobs\ProcessAssignmentAttachment;
use App\Jobs\SendAssignmentDeadlineReminder;
use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\Assignment;
use App\Models\AssignmentAttachment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly TenantService $tenantService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForViewer(School $school, User $viewer, array $filters): LengthAwarePaginator
    {
        $query = Assignment::query()
            ->where('school_id', $school->getKey())
            ->with(['academicYear:id,name', 'academicClass:id,name', 'academicSection:id,name', 'subject:id,code,name', 'teacher:id,name'])
            ->withCount(['submissions', 'attachments']);
        $this->scopeStaffAssignments($query, $viewer);

        $students = $this->accessibleStudents($school, $viewer, isset($filters['student_id']) ? (int) $filters['student_id'] : null);
        if ($students !== null) {
            $this->scopeToStudents($query, $school, $students);
            $query->where('status', 'published');
            $query->with(['submissions' => function ($submissionQuery) use ($students): void {
                $submissionQuery->whereIn('student_id', $students->modelKeys())->with(['evaluation' => function ($evaluationQuery): void {
                    $evaluationQuery->where('status', 'published');
                }]);
            }]);
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('status', $status))
            ->when($filters['assignment_type'] ?? null, fn (Builder $builder, string $type): Builder => $builder->where('assignment_type', $type))
            ->when($filters['academic_year_id'] ?? null, fn (Builder $builder, int $yearId): Builder => $builder->where('academic_year_id', $yearId))
            ->when($filters['search'] ?? null, function (Builder $builder, string $search): void {
                $term = '%'.$search.'%';
                $builder->where(function (Builder $searchQuery) use ($term): void {
                    $searchQuery->where('title', 'like', $term)->orWhere('description', 'like', $term);
                });
            });

        return $query->orderBy('due_at')->orderByDesc('id')->paginate($filters['per_page'] ?? 25);
    }

    public function findForViewer(School $school, User $viewer, int $assignmentId, ?int $studentId = null): Assignment
    {
        $query = Assignment::query()
            ->where('school_id', $school->getKey())
            ->with([
                'academicYear:id,name', 'academicClass:id,name', 'academicSection:id,name', 'subject:id,code,name',
                'teacher:id,name', 'creator:id,name', 'attachments' => fn ($attachmentQuery) => $attachmentQuery->whereNull('submission_id'),
            ])
            ->withCount(['submissions', 'attachments']);
        $this->scopeStaffAssignments($query, $viewer);
        $students = $this->accessibleStudents($school, $viewer, $studentId);

        if ($students !== null) {
            $this->scopeToStudents($query, $school, $students);
            $query->where('status', 'published')->with(['submissions' => function ($submissionQuery) use ($students): void {
                $submissionQuery->whereIn('student_id', $students->modelKeys())->with(['attachments', 'evaluation' => function ($evaluationQuery): void {
                    $evaluationQuery->where('status', 'published');
                }]);
            }]);
        } else {
            $query->with(['submissions.student', 'submissions.evaluation', 'submissions.attachments']);
        }

        return $query->findOrFail($assignmentId);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(School $school, User $actor, array $payload): Assignment
    {
        $this->validateScope($school, $payload);
        $dueAt = CarbonImmutable::parse($payload['due_at']);
        $lateUntil = isset($payload['late_submission_until']) ? CarbonImmutable::parse($payload['late_submission_until']) : null;
        if ($lateUntil && $lateUntil->lessThanOrEqualTo($dueAt)) {
            throw ValidationException::withMessages(['late_submission_until' => 'The late submission deadline must be after the due date.']);
        }

        return DB::transaction(function () use ($school, $actor, $payload, $dueAt, $lateUntil): Assignment {
            $assignment = Assignment::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'branch_id' => $payload['branch_id'] ?? null,
                'academic_year_id' => $payload['academic_year_id'],
                'academic_class_id' => $payload['academic_class_id'],
                'academic_section_id' => $payload['academic_section_id'] ?? null,
                'subject_id' => $payload['subject_id'],
                'teacher_id' => $payload['teacher_id'] ?? ($actor->role === 'teacher' ? $actor->getKey() : null),
                'created_by' => $actor->getKey(),
                'title' => $payload['title'],
                'description' => $payload['description'] ?? null,
                'instructions' => $payload['instructions'] ?? null,
                'assignment_type' => $payload['assignment_type'] ?? 'homework',
                'status' => 'draft',
                'due_at' => $dueAt,
                'allow_late_submissions' => $payload['allow_late_submissions'] ?? false,
                'late_submission_until' => $lateUntil,
                'max_marks' => $payload['max_marks'] ?? null,
            ]);
            $this->auditService->record($school, 'assignment.created', Assignment::class, $assignment->getKey());

            return $assignment->load(['academicClass', 'academicSection', 'subject']);
        });
    }

    public function publish(School $school, User $actor, int $assignmentId): Assignment
    {
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $this->authorizeStaffAssignment($school, $actor, $assignment);
        if ($assignment->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft assignments can be published.']);
        }
        if ($assignment->due_at->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['due_at' => 'The due date must be in the future before publishing.']);
        }

        $published = DB::transaction(function () use ($assignment, $actor, $school): Assignment {
            $assignment->update([
                'status' => 'published',
                'assigned_at' => $assignment->assigned_at ?? now(),
                'published_by' => $actor->getKey(),
                'published_at' => now(),
            ]);
            $this->auditService->record($school, 'assignment.published', Assignment::class, $assignment->getKey());

            return $assignment->refresh()->load(['academicClass', 'academicSection', 'subject', 'attachments']);
        });

        AssignmentPublished::dispatch($published);
        SendAssignmentDeadlineReminder::dispatch($published->getKey())->delay($published->due_at->copy()->subDay());

        return $published;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return Collection<int, AssignmentAttachment>
     */
    public function attachFiles(School $school, Assignment $assignment, User $actor, array $files, ?int $submissionId = null): Collection
    {
        abort_unless((int) $assignment->school_id === (int) $school->getKey(), 404, 'Assignment not found.');
        if ($submissionId !== null) {
            $submission = $assignment->submissions()->with('student')->whereKey($submissionId)->firstOrFail();
            if ($actor->role === 'student') {
                abort_unless((int) $submission->student?->user_id === (int) $actor->getKey(), 403, 'You can only attach files to your own submission.');
            } else {
                $this->authorizeStaffAssignment($school, $actor, $assignment);
            }
        } else {
            $this->authorizeStaffAssignment($school, $actor, $assignment);
        }

        return collect($files)->map(function (UploadedFile $file) use ($school, $assignment, $actor, $submissionId): AssignmentAttachment {
            $path = $file->store($this->tenantService->storagePathForSchool($school, 'assignments/'.$assignment->getKey()), 'local');
            $attachment = AssignmentAttachment::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'assignment_id' => $assignment->getKey(),
                'submission_id' => $submissionId,
                'uploaded_by' => $actor->getKey(),
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'processing_status' => 'pending',
            ]);
            ProcessAssignmentAttachment::dispatch($attachment->getKey());

            return $attachment;
        });
    }

    public function studentForSubmission(School $school, User $actor, ?int $requestedStudentId = null): Student
    {
        abort_unless($actor->role === 'student', 403, 'Only student accounts can submit assignments.');
        $student = $school->students()->where('user_id', $actor->getKey())->first();
        abort_unless($student, 403, 'This student account is not linked to a student profile.');
        abort_unless($requestedStudentId === null || $requestedStudentId === (int) $student->getKey(), 403, 'You can only submit work for your own student profile.');

        return $student;
    }

    public function ensureStudentEligible(Assignment $assignment, Student $student): void
    {
        $assignment->loadMissing(['academicClass', 'academicSection']);
        abort_unless((int) $assignment->school_id === (int) $student->school_id, 404, 'Assignment not found.');
        abort_unless($assignment->academicClass?->name === $student->class_name, 403, 'This assignment is not assigned to the student\'s class.');
        if ($assignment->academic_section_id !== null) {
            abort_unless($assignment->academicSection?->name === $student->section, 403, 'This assignment is not assigned to the student\'s section.');
        }
        if ($assignment->academic_year_id !== null && $student->academic_year_id !== null) {
            abort_unless((int) $assignment->academic_year_id === (int) $student->academic_year_id, 403, 'This assignment is not assigned to the student\'s academic year.');
        }
    }

    public function authorizeStaffAssignment(School $school, User $actor, Assignment $assignment): void
    {
        abort_unless((int) $assignment->school_id === (int) $school->getKey(), 404, 'Assignment not found.');
        if (in_array($actor->role, ['super_admin', 'school_admin', 'principal'], true)) {
            return;
        }

        abort_unless($actor->role === 'teacher', 403, 'Only authorized assignment staff can perform this action.');
        abort_unless((int) $assignment->teacher_id === (int) $actor->getKey() || (int) $assignment->created_by === (int) $actor->getKey(), 403, 'You are not assigned to this assignment.');
    }

    /** @param array<string, mixed> $payload */
    private function validateScope(School $school, array $payload): void
    {
        $school->academicYears()->findOrFail($payload['academic_year_id']);
        $academicClass = $school->academicClasses()->findOrFail($payload['academic_class_id']);
        if (isset($payload['academic_section_id'])) {
            $academicClass->sections()->findOrFail($payload['academic_section_id']);
        }
        $school->subjects()->findOrFail($payload['subject_id']);
        if (isset($payload['branch_id'])) {
            $school->branches()->findOrFail($payload['branch_id']);
        }
        if (isset($payload['teacher_id'])) {
            $school->users()->where('role', 'teacher')->findOrFail($payload['teacher_id']);
        }
    }

    /** @return Collection<int, Student>|null */
    private function accessibleStudents(School $school, User $viewer, ?int $studentId): ?Collection
    {
        if (! in_array($viewer->role, ['student', 'parent'], true)) {
            return null;
        }

        if ($viewer->role === 'student') {
            $query = $school->students()->where('user_id', $viewer->getKey());
            if ($studentId !== null) {
                $query->whereKey($studentId);
            }
            $students = $query->get();
            abort_unless($students->isNotEmpty(), 404, 'Student profile not found.');

            return $students;
        }

        $query = $school->students()->whereHas('guardians', function ($guardianQuery) use ($viewer): void {
            $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn ($userQuery) => $userQuery->where('user_id', $viewer->getKey()));
        });
        if ($studentId !== null) {
            $query->whereKey($studentId);
        }
        $students = $query->get();
        abort_unless($students->isNotEmpty(), 404, 'Linked student profile not found.');

        return $students;
    }

    /** @param Collection<int, Student> $students */
    private function scopeToStudents(Builder $query, School $school, Collection $students): void
    {
        $classes = AcademicClass::query()->where('school_id', $school->getKey())->get(['id', 'name'])->keyBy('name');
        $sections = AcademicSection::query()->where('school_id', $school->getKey())->get(['id', 'academic_class_id', 'name']);
        $contexts = $students->map(function (Student $student) use ($classes, $sections): ?array {
            $academicClass = $classes->get($student->class_name);
            if (! $academicClass) {
                return null;
            }
            $section = $sections->first(fn (AcademicSection $item): bool => (int) $item->academic_class_id === (int) $academicClass->getKey() && $item->name === $student->section);

            return ['class_id' => $academicClass->getKey(), 'section_id' => $section?->getKey()];
        })->filter();
        if ($contexts->isEmpty()) {
            $query->whereKey(0);

            return;
        }

        $query->where(function (Builder $assignmentQuery) use ($contexts): void {
            foreach ($contexts as $index => $context) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $assignmentQuery->{$method}(function (Builder $scope) use ($context): void {
                    $scope->where('academic_class_id', $context['class_id'])
                        ->where(function (Builder $sectionScope) use ($context): void {
                            $sectionScope->whereNull('academic_section_id');
                            if ($context['section_id'] !== null) {
                                $sectionScope->orWhere('academic_section_id', $context['section_id']);
                            }
                        });
                });
            }
        });
    }

    private function scopeStaffAssignments(Builder $query, User $viewer): void
    {
        if ($viewer->role !== 'teacher') {
            return;
        }

        $query->where(function (Builder $assignmentQuery) use ($viewer): void {
            $assignmentQuery->where('teacher_id', $viewer->getKey())->orWhere('created_by', $viewer->getKey());
        });
    }
}
