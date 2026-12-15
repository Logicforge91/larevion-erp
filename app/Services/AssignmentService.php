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
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly TenantService $tenantService,
        private readonly TeacherScopeService $teacherScopes,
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

        $paginator = $query->orderBy('due_at')->orderByDesc('id')->paginate(min(max((int) ($filters['per_page'] ?? 25), 1), 100));
        if ($students !== null) {
            $paginator->getCollection()->each(function (Assignment $assignment): void {
                $assignment->setAttribute('workflow_status', $this->workflowStatus($assignment));
            });
        }

        return $paginator;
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

        $assignment = $query->findOrFail($assignmentId);
        if ($students !== null) {
            $assignment->setAttribute('workflow_status', $this->workflowStatus($assignment));
        }

        return $assignment;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(School $school, User $actor, array $payload): Assignment
    {
        $this->validateScope($school, $payload);
        $teacherId = $payload['teacher_id'] ?? ($actor->role === 'teacher' ? $actor->getKey() : null);
        if ($actor->role === 'teacher') {
            abort_unless((int) $teacherId === (int) $actor->getKey(), 403, 'Teachers can only create assignments for themselves.');
            $this->assertTeacherCanManageContext($school, $actor, $payload);
        }
        $dueAt = CarbonImmutable::parse($payload['due_at']);
        $lateUntil = isset($payload['late_submission_until']) ? CarbonImmutable::parse($payload['late_submission_until']) : null;
        if ($lateUntil && $lateUntil->lessThanOrEqualTo($dueAt)) {
            throw ValidationException::withMessages(['late_submission_until' => 'The late submission deadline must be after the due date.']);
        }

        return DB::transaction(function () use ($school, $actor, $payload, $teacherId, $dueAt, $lateUntil): Assignment {
            $assignment = Assignment::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'branch_id' => $payload['branch_id'] ?? null,
                'academic_year_id' => $payload['academic_year_id'],
                'academic_class_id' => $payload['academic_class_id'],
                'academic_section_id' => $payload['academic_section_id'] ?? null,
                'subject_id' => $payload['subject_id'],
                'teacher_id' => $teacherId,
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

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(School $school, User $actor, int $assignmentId, array $payload): Assignment
    {
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $this->authorizeStaffAssignment($school, $actor, $assignment);
        abort_unless($assignment->status === 'draft', 409, 'Only draft assignments can be edited.');

        $context = array_merge([
            'branch_id' => $assignment->branch_id,
            'academic_year_id' => $assignment->academic_year_id,
            'academic_class_id' => $assignment->academic_class_id,
            'academic_section_id' => $assignment->academic_section_id,
            'subject_id' => $assignment->subject_id,
            'teacher_id' => $assignment->teacher_id,
            'title' => $assignment->title,
            'description' => $assignment->description,
            'instructions' => $assignment->instructions,
            'assignment_type' => $assignment->assignment_type,
            'due_at' => $assignment->due_at?->toDateTimeString(),
            'allow_late_submissions' => $assignment->allow_late_submissions,
            'late_submission_until' => $assignment->late_submission_until?->toDateTimeString(),
            'max_marks' => $assignment->max_marks,
        ], $payload);
        $this->validateScope($school, $context);

        $teacherId = $context['teacher_id'] ?? null;
        if ($actor->role === 'teacher') {
            abort_unless((int) $teacherId === (int) $actor->getKey(), 403, 'Teachers can only edit their own assignments.');
            $this->assertTeacherCanManageContext($school, $actor, $context);
        }

        $dueAt = CarbonImmutable::parse($context['due_at']);
        $lateUntil = isset($context['late_submission_until']) && $context['late_submission_until'] !== null
            ? CarbonImmutable::parse($context['late_submission_until'])
            : null;
        if ($lateUntil && $lateUntil->lessThanOrEqualTo($dueAt)) {
            throw ValidationException::withMessages(['late_submission_until' => 'The late submission deadline must be after the due date.']);
        }

        $assignment->update([
            'branch_id' => $context['branch_id'] ?? null,
            'academic_year_id' => $context['academic_year_id'],
            'academic_class_id' => $context['academic_class_id'],
            'academic_section_id' => $context['academic_section_id'] ?? null,
            'subject_id' => $context['subject_id'],
            'teacher_id' => $teacherId,
            'title' => $context['title'],
            'description' => $context['description'],
            'instructions' => $context['instructions'],
            'assignment_type' => $context['assignment_type'],
            'due_at' => $dueAt,
            'allow_late_submissions' => (bool) ($context['allow_late_submissions'] ?? false),
            'late_submission_until' => $lateUntil,
            'max_marks' => $context['max_marks'],
        ]);

        $this->auditService->record($school, 'assignment.updated', Assignment::class, $assignment->getKey());

        return $assignment->refresh()->load(['academicClass', 'academicSection', 'subject', 'teacher', 'attachments']);
    }

    public function delete(School $school, User $actor, int $assignmentId): void
    {
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $this->authorizeStaffAssignment($school, $actor, $assignment);
        abort_unless($assignment->status === 'draft', 409, 'Only draft assignments can be deleted.');
        abort_if($assignment->submissions()->exists(), 409, 'An assignment with submissions cannot be deleted.');

        $attachments = $assignment->attachments()->get(['id', 'disk', 'path']);
        DB::transaction(function () use ($assignment, $school): void {
            $assignment->delete();
            $this->auditService->record($school, 'assignment.deleted', Assignment::class, $assignment->getKey());
        });
        foreach ($attachments as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }
    }

    public function downloadAttachment(School $school, User $viewer, int $assignmentId, int $attachmentId): StreamedResponse
    {
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $attachment = $assignment->attachments()->with('submission.student')->whereKey($attachmentId)->firstOrFail();

        if (in_array($viewer->role, ['student', 'parent'], true)) {
            abort_unless($assignment->status === 'published', 404);
            $students = $this->accessibleStudents($school, $viewer, null);
            if ($attachment->submission_id !== null) {
                abort_unless($students->contains('id', $attachment->submission?->student_id), 404);
            } else {
                $authorizedAssignment = Assignment::query()->whereKey($assignment->getKey());
                $this->scopeToStudents($authorizedAssignment, $school, $students);
                abort_unless($authorizedAssignment->exists(), 404);
            }
        } else {
            $this->authorizeStaffAssignment($school, $viewer, $assignment);
        }

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404, 'Assignment file not found.');

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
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
        abort_unless($assignment->branch_id === null || (int) $assignment->branch_id === (int) $student->branch_id, 403, 'This assignment is not assigned to the student\'s branch.');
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
        $this->assertTeacherCanManageContext($school, $actor, [
            'academic_class_id' => $assignment->academic_class_id,
            'academic_section_id' => $assignment->academic_section_id,
            'subject_id' => $assignment->subject_id,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function validateScope(School $school, array $payload): void
    {
        $academicYear = $school->academicYears()->findOrFail($payload['academic_year_id']);
        $academicClass = $school->academicClasses()->findOrFail($payload['academic_class_id']);
        abort_unless($academicClass->academic_year_id === null || (int) $academicClass->academic_year_id === (int) $academicYear->getKey(), 422, 'The class does not belong to the selected academic year.');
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

    /** @param array<string, mixed> $payload */
    private function assertTeacherCanManageContext(School $school, User $teacher, array $payload): void
    {
        $this->teacherScopes->assertCanTeachContext($school, $teacher, (int) $payload['academic_class_id'], (int) $payload['subject_id'], isset($payload['academic_section_id']) && $payload['academic_section_id'] !== null ? (int) $payload['academic_section_id'] : null);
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
        $classes = AcademicClass::query()->where('school_id', $school->getKey())->get(['id', 'academic_year_id', 'name']);
        $sections = AcademicSection::query()->where('school_id', $school->getKey())->get(['id', 'academic_class_id', 'name']);
        $contexts = $students->map(function (Student $student) use ($classes, $sections): ?array {
            $academicClass = $classes->first(fn (AcademicClass $item): bool => $item->name === $student->class_name
                && ($item->academic_year_id === null || (int) $item->academic_year_id === (int) $student->academic_year_id));
            if (! $academicClass) {
                return null;
            }
            $section = $sections->first(fn (AcademicSection $item): bool => (int) $item->academic_class_id === (int) $academicClass->getKey() && $item->name === $student->section);

            return [
                'class_id' => $academicClass->getKey(),
                'section_id' => $section?->getKey(),
                'academic_year_id' => $student->academic_year_id,
                'branch_id' => $student->branch_id,
            ];
        })->filter()->values();
        if ($contexts->isEmpty()) {
            $query->whereKey(0);

            return;
        }

        $query->where(function (Builder $assignmentQuery) use ($contexts): void {
            foreach ($contexts as $index => $context) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $assignmentQuery->{$method}(function (Builder $scope) use ($context): void {
                    $scope->where('academic_class_id', $context['class_id'])
                        ->where(function (Builder $yearScope) use ($context): void {
                            if ($context['academic_year_id'] === null) {
                                $yearScope->whereNull('academic_year_id');

                                return;
                            }

                            $yearScope->where('academic_year_id', $context['academic_year_id']);
                        })
                        ->where(function (Builder $sectionScope) use ($context): void {
                            $sectionScope->whereNull('academic_section_id');
                            if ($context['section_id'] !== null) {
                                $sectionScope->orWhere('academic_section_id', $context['section_id']);
                            }
                        })
                        ->where(function (Builder $branchScope) use ($context): void {
                            $branchScope->whereNull('branch_id');
                            if ($context['branch_id'] !== null) {
                                $branchScope->orWhere('branch_id', $context['branch_id']);
                            }
                        });
                });
            }
        });
    }

    private function workflowStatus(Assignment $assignment): string
    {
        if ($assignment->status === 'draft') {
            return 'draft';
        }

        $submission = $assignment->submissions->first();
        if (! $submission) {
            return $assignment->status;
        }

        return match ($submission->status) {
            'completed' => 'completed',
            'evaluated' => 'evaluated',
            default => 'submitted',
        };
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
