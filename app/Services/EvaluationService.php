<?php

namespace App\Services;

use App\Events\AssignmentEvaluated;
use App\Models\Assignment;
use App\Models\AssignmentEvaluation;
use App\Models\AssignmentSubmission;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvaluationService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly AssignmentService $assignmentService,
    ) {}

    /** @param array<string, mixed> $payload */
    public function evaluate(School $school, User $actor, int $assignmentId, array $payload): AssignmentEvaluation
    {
        $assignment = Assignment::query()->where('school_id', $school->getKey())->findOrFail($assignmentId);
        $this->assignmentService->authorizeStaffAssignment($school, $actor, $assignment);
        $submission = AssignmentSubmission::query()
            ->where('school_id', $school->getKey())
            ->where('assignment_id', $assignment->getKey())
            ->with('evaluation')
            ->findOrFail($payload['submission_id']);
        abort_unless(in_array($submission->status, ['submitted', 'late', 'evaluated'], true), 409, 'This submission is not ready for evaluation.');
        if ($submission->evaluation?->status === 'published') {
            throw ValidationException::withMessages(['submission_id' => 'Published feedback cannot be edited.']);
        }

        $marks = (float) $payload['marks'];
        if ($assignment->max_marks !== null && $marks > (float) $assignment->max_marks) {
            throw ValidationException::withMessages(['marks' => 'Marks cannot exceed the assignment maximum.']);
        }
        $publishFeedback = (bool) ($payload['publish_feedback'] ?? false);

        $evaluation = DB::transaction(function () use ($school, $actor, $assignment, $submission, $marks, $payload, $publishFeedback): AssignmentEvaluation {
            $lockedSubmission = AssignmentSubmission::query()->whereKey($submission->getKey())->lockForUpdate()->firstOrFail();
            $evaluation = AssignmentEvaluation::query()->firstOrNew(['submission_id' => $lockedSubmission->getKey()]);
            $evaluation->fill([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'assignment_id' => $assignment->getKey(),
                'submission_id' => $lockedSubmission->getKey(),
                'evaluator_id' => $actor->getKey(),
                'marks' => $marks,
                'feedback' => $payload['feedback'] ?? null,
                'status' => $publishFeedback ? 'published' : 'draft',
                'evaluated_at' => now(),
                'published_at' => $publishFeedback ? now() : null,
                'metadata' => $payload['metadata'] ?? null,
            ]);
            $evaluation->save();
            $lockedSubmission->update(['status' => $publishFeedback ? 'completed' : 'evaluated']);
            if ($publishFeedback) {
                $assignment->update(['feedback_published' => true]);
            }
            $this->auditService->record($school, $publishFeedback ? 'assignment.feedback.published' : 'assignment.evaluated', AssignmentEvaluation::class, $evaluation->getKey(), ['assignment_id' => $assignment->getKey(), 'submission_id' => $submission->getKey()]);

            return $evaluation->refresh();
        });

        AssignmentEvaluated::dispatch($evaluation->load(['assignment', 'submission.student']));

        return $evaluation;
    }
}
