<?php

namespace App\Services;

use App\Events\AssignmentSubmitted;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmissionService
{
    public function __construct(
        private readonly AssignmentService $assignmentService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, UploadedFile>  $files
     */
    public function submit(School $school, User $actor, int $assignmentId, array $payload, array $files = []): AssignmentSubmission
    {
        $student = $this->assignmentService->studentForSubmission($school, $actor, isset($payload['student_id']) ? (int) $payload['student_id'] : null);
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $this->assignmentService->ensureStudentEligible($assignment, $student);
        abort_unless($assignment->status === 'published', 409, 'Only published assignments can receive submissions.');

        $submission = DB::transaction(function () use ($school, $assignment, $student, $payload): AssignmentSubmission {
            $lockedAssignment = Assignment::query()->where('school_id', $school->getKey())->lockForUpdate()->findOrFail($assignment->getKey());
            $existing = AssignmentSubmission::query()
                ->where('assignment_id', $lockedAssignment->getKey())
                ->where('student_id', $student->getKey())
                ->with('evaluation')
                ->lockForUpdate()
                ->first();
            if ($existing?->evaluation?->status === 'published') {
                throw ValidationException::withMessages(['submission' => 'Published feedback cannot be replaced.']);
            }
            if ($existing?->evaluation) {
                $existing->evaluation->delete();
            }

            $now = CarbonImmutable::now();
            $isLate = $now->greaterThan($lockedAssignment->due_at);
            if ($isLate && (! $lockedAssignment->allow_late_submissions || ($lockedAssignment->late_submission_until && $now->greaterThan($lockedAssignment->late_submission_until)))) {
                throw ValidationException::withMessages(['submission' => 'The assignment deadline has passed and late submissions are disabled.']);
            }

            $submission = $existing ?? new AssignmentSubmission;
            $submission->fill([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'assignment_id' => $lockedAssignment->getKey(),
                'student_id' => $student->getKey(),
                'content' => $payload['content'] ?? null,
                'status' => $isLate ? 'late' : 'submitted',
                'attempt' => $existing ? $existing->attempt + 1 : 1,
                'is_late' => $isLate,
                'submitted_at' => $now,
                'late_reason' => $payload['late_reason'] ?? null,
                'metadata' => $payload['metadata'] ?? null,
            ]);
            $submission->save();
            $this->auditService->record($school, 'assignment.submitted', AssignmentSubmission::class, $submission->getKey(), ['assignment_id' => $assignment->getKey(), 'student_id' => $student->getKey()]);

            return $submission->refresh();
        });

        if ($files !== []) {
            $this->assignmentService->attachFiles($school, $assignment, $actor, $files, $submission->getKey());
        }
        AssignmentSubmitted::dispatch($submission->load(['assignment', 'student']));

        return $submission->load(['attachments', 'evaluation']);
    }
}
