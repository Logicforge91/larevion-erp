<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\ExamType;
use App\Models\GradingSystem;
use App\Models\MarkApproval;
use App\Models\ReportCard;
use App\Models\ResultItem;
use App\Models\RevaluationRequest;
use App\Models\School;
use App\Models\StudentMark;
use App\Models\StudentResult;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExaminationService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly TeacherScopeService $teacherScopes,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createExamType(School $school, array $payload): ExamType
    {
        return ExamType::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'name' => $payload['name'],
            'code' => $payload['code'],
            'description' => $payload['description'] ?? null,
            'is_supplementary' => $payload['is_supplementary'] ?? false,
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createExam(School $school, User $actor, array $payload): Exam
    {
        return DB::transaction(function () use ($school, $actor, $payload): Exam {
            $gradingSystemId = $payload['grading_system_id'] ?? $school->gradingSystems()->where('is_default', true)->value('id');
            $exam = Exam::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'branch_id' => $payload['branch_id'] ?? null,
                'academic_year_id' => $payload['academic_year_id'],
                'academic_term_id' => $payload['academic_term_id'] ?? null,
                'exam_type_id' => $payload['exam_type_id'] ?? null,
                'grading_system_id' => $gradingSystemId,
                'name' => $payload['name'],
                'code' => $payload['code'],
                'starts_on' => $payload['starts_on'],
                'ends_on' => $payload['ends_on'],
                'status' => 'draft',
                'created_by' => $actor->getKey(),
            ]);

            foreach ($payload['subjects'] as $subjectPayload) {
                $this->createExamSubject($school, $exam, $subjectPayload);
            }

            $exam->load(['subjects.assessments', 'examType', 'gradingSystem']);
            $this->auditService->record($school, 'examination.created', Exam::class, $exam->getKey(), [
                'subject_count' => $exam->subjects->count(),
            ]);

            return $exam;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createExamSubject(School $school, Exam $exam, array $payload): ExamSubject
    {
        $subject = $school->subjects()->whereKey($payload['subject_id'])->firstOrFail();
        $academicClass = $school->academicClasses()->whereKey($payload['academic_class_id'])->firstOrFail();
        $academicSection = null;

        if (! empty($payload['academic_section_id'])) {
            $academicSection = $academicClass->sections()->whereKey($payload['academic_section_id'])->firstOrFail();
        }

        $maximumMarks = (float) $payload['maximum_marks'];
        $minimumMarks = (float) ($payload['minimum_marks'] ?? 0);
        abort_if($maximumMarks <= 0, 422, 'maximum_marks must be greater than zero.');
        abort_if($minimumMarks < 0 || $minimumMarks > $maximumMarks, 422, 'minimum_marks must be within the subject mark range.');

        $examSubject = $exam->subjects()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'subject_id' => $subject->getKey(),
            'academic_class_id' => $academicClass->getKey(),
            'academic_section_id' => $academicSection?->getKey(),
            'maximum_marks' => $maximumMarks,
            'minimum_marks' => $minimumMarks,
            'sort_order' => $payload['sort_order'] ?? 0,
        ]);

        $assessments = $payload['assessments'] ?? [[
            'name' => 'Final examination',
            'code' => 'final',
            'assessment_type' => 'external',
            'maximum_marks' => $maximumMarks,
            'minimum_marks' => $minimumMarks,
            'weightage' => 100,
            'is_required' => true,
        ]];
        $assessmentMaximum = 0;

        foreach ($assessments as $index => $assessmentPayload) {
            $assessmentMaximum += (float) $assessmentPayload['maximum_marks'];
            $assessmentMinimum = (float) ($assessmentPayload['minimum_marks'] ?? 0);
            $assessmentMaximumMarks = (float) $assessmentPayload['maximum_marks'];
            abort_if($assessmentMaximumMarks <= 0, 422, "subjects.{$examSubject->getKey()}.assessments.{$index}.maximum_marks must be greater than zero.");
            abort_if($assessmentMinimum < 0 || $assessmentMinimum > $assessmentMaximumMarks, 422, 'Assessment minimum marks must be within its maximum mark range.');

            $examSubject->assessments()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'exam_id' => $exam->getKey(),
                'name' => $assessmentPayload['name'],
                'code' => $assessmentPayload['code'],
                'assessment_type' => $assessmentPayload['assessment_type'] ?? 'external',
                'maximum_marks' => $assessmentMaximumMarks,
                'minimum_marks' => $assessmentMinimum,
                'weightage' => $assessmentPayload['weightage'] ?? 100,
                'is_required' => $assessmentPayload['is_required'] ?? true,
                'sort_order' => $assessmentPayload['sort_order'] ?? $index,
            ]);
        }

        abort_if(abs($assessmentMaximum - $maximumMarks) > 0.01, 422, 'Assessment maximum marks must equal the subject maximum marks.');

        return $examSubject;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createSchedule(School $school, int $examId, array $payload): ExamSchedule
    {
        $exam = $this->examQuery($school)->with('subjects.academicClass', 'subjects.academicSection')->findOrFail($examId);
        $examSubject = $exam->subjects->firstWhere('id', (int) $payload['exam_subject_id']);
        abort_unless($examSubject, 404, 'Exam subject not found.');

        $examDate = CarbonImmutable::parse($payload['exam_date']);
        abort_if($examDate->lt($exam->starts_on) || $examDate->gt($exam->ends_on), 422, 'The schedule date must be within the examination date range.');
        abort_if($exam->schedules()->where('exam_subject_id', $examSubject->getKey())->whereDate('exam_date', $examDate)->exists(), 422, 'This subject already has a schedule on that date.');

        $startsAt = CarbonImmutable::parse($payload['starts_at']);
        $endsAt = CarbonImmutable::parse($payload['ends_at']);
        abort_if($endsAt->lessThanOrEqualTo($startsAt), 422, 'ends_at must be after starts_at.');
        $room = $payload['room'] ?? null;

        $sameDaySchedules = $exam->schedules()->with('examSubject.academicClass', 'examSubject.academicSection')->whereDate('exam_date', $examDate)->get();
        foreach ($sameDaySchedules as $schedule) {
            $existingStartsAt = CarbonImmutable::parse($schedule->starts_at);
            $existingEndsAt = CarbonImmutable::parse($schedule->ends_at);
            $overlaps = $startsAt->lessThan($existingEndsAt) && $endsAt->greaterThan($existingStartsAt);
            if (! $overlaps) {
                continue;
            }

            $sameRoom = $room !== null && $schedule->room !== null && strcasecmp($room, $schedule->room) === 0;
            $sameClass = $schedule->examSubject?->academic_class_id === $examSubject->academic_class_id
                && $schedule->examSubject?->academic_section_id === $examSubject->academic_section_id;
            abort_if($sameRoom || $sameClass, 422, $sameRoom ? 'The examination room is already occupied during this period.' : 'The class already has an overlapping examination schedule.');
        }

        $schedule = ExamSchedule::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'exam_id' => $exam->getKey(),
            'exam_subject_id' => $examSubject->getKey(),
            'exam_date' => $examDate->toDateString(),
            'starts_at' => $startsAt->format('H:i:s'),
            'ends_at' => $endsAt->format('H:i:s'),
            'duration_minutes' => $payload['duration_minutes'] ?? $startsAt->diffInMinutes($endsAt),
            'room' => $room,
            'instructions' => $payload['instructions'] ?? null,
        ]);

        $exam->update(['status' => 'scheduled']);

        return $schedule->load('examSubject.subject');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createGradingSystem(School $school, array $payload): GradingSystem
    {
        $grades = collect($payload['grades'])->values();
        $this->validateGradeRanges($grades);

        return DB::transaction(function () use ($school, $payload, $grades): GradingSystem {
            if ($payload['is_default'] ?? false) {
                GradingSystem::query()->where('school_id', $school->getKey())->update(['is_default' => false]);
            }

            $gradingSystem = GradingSystem::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'name' => $payload['name'],
                'code' => $payload['code'],
                'pass_percentage' => $payload['pass_percentage'] ?? 40,
                'is_default' => $payload['is_default'] ?? false,
            ]);

            $gradingSystem->gradeRanges()->createMany($grades->map(fn (array $grade, int $index): array => [
                'minimum_percentage' => $grade['minimum_percentage'],
                'maximum_percentage' => $grade['maximum_percentage'],
                'grade' => $grade['grade'],
                'grade_point' => $grade['grade_point'] ?? null,
                'result_status' => $grade['result_status'] ?? 'pass',
                'sort_order' => $grade['sort_order'] ?? $index,
            ])->all());

            return $gradingSystem->load('gradeRanges');
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $grades
     */
    private function validateGradeRanges(Collection $grades): void
    {
        abort_if($grades->isEmpty(), 422, 'At least one grade range is required.');
        $ordered = $grades->sortBy('minimum_percentage')->values();

        foreach ($ordered as $index => $grade) {
            $minimum = (float) $grade['minimum_percentage'];
            $maximum = (float) $grade['maximum_percentage'];
            abort_if($minimum < 0 || $maximum > 100 || $minimum > $maximum, 422, 'Grade percentages must be between 0 and 100 with minimum no greater than maximum.');

            if ($index > 0 && $minimum <= (float) $ordered[$index - 1]['maximum_percentage']) {
                abort_if(true, 422, 'Grade percentage ranges cannot overlap.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return EloquentCollection<int, StudentMark>
     */
    public function bulkMarks(School $school, User $actor, int $examId, array $payload): EloquentCollection
    {
        return DB::transaction(function () use ($school, $actor, $examId, $payload): EloquentCollection {
            $exam = $this->examQuery($school)->with('subjects.assessments')->findOrFail($examId);
            $correctionReason = $payload['correction_reason'] ?? null;
            $correctedResults = [];
            $markIds = [];

            foreach ($payload['marks'] as $index => $markPayload) {
                $examSubject = $exam->subjects->firstWhere('id', (int) $markPayload['exam_subject_id']);
                abort_unless($examSubject, 404, "marks.{$index}.exam_subject_id is not part of this examination.");
                $assessment = $examSubject->assessments->firstWhere('id', (int) $markPayload['exam_assessment_id']);
                abort_unless($assessment, 404, "marks.{$index}.exam_assessment_id is not part of this examination subject.");
                $student = $school->students()->whereKey($markPayload['student_id'])->firstOrFail();
                $this->teacherScopes->assertCanTeachContext($school, $actor, (int) $examSubject->academic_class_id, (int) $examSubject->subject_id, $examSubject->academic_section_id ? (int) $examSubject->academic_section_id : null);
                $this->teacherScopes->assertStudentBelongsToContext($school, $student, (int) $examSubject->academic_class_id, $examSubject->academic_section_id ? (int) $examSubject->academic_section_id : null);
                $marks = $markPayload['marks'] ?? null;
                $status = $markPayload['status'] ?? ($marks === null ? 'missing' : 'entered');

                if ($status === 'entered' && $marks === null) {
                    $this->invalidMark($index, 'Entered marks are required; use missing, absent, or exempted when marks are unavailable.');
                }
                if ($status !== 'entered' && $marks !== null) {
                    $this->invalidMark($index, 'Absent, exempted, and missing marks must remain null.');
                }
                if ($marks !== null && (float) $marks > (float) $assessment->maximum_marks) {
                    $this->invalidMark($index, 'Marks cannot exceed the configured assessment maximum.');
                }
                if ($marks !== null && (float) $marks < 0) {
                    $this->invalidMark($index, 'Marks cannot be negative.');
                }

                $existingResult = StudentResult::query()->where('school_id', $school->getKey())->where('exam_id', $exam->getKey())->where('student_id', $student->getKey())->first();
                $isPublishedResultCorrection = $existingResult?->status === 'published' || ($existingResult && isset($correctedResults[$existingResult->getKey()]));
                if ($existingResult?->status === 'published') {
                    abort_if(blank($correctionReason), 422, 'correction_reason is required when changing published results.');
                    if (! isset($correctedResults[$existingResult->getKey()])) {
                        $before = $existingResult->only(['status', 'revision', 'total_marks', 'percentage', 'grade']);
                        $existingResult->update([
                            'status' => 'revised',
                            'revision' => $existingResult->revision + 1,
                            'published_at' => null,
                            'published_by' => null,
                            'approved_at' => null,
                            'approved_by' => null,
                        ]);
                        $existingResult->reportCard()->where('status', 'published')->update([
                            'status' => 'superseded',
                            'published_at' => null,
                        ]);
                        $this->auditService->record($school, 'examination.result_revision_created', StudentResult::class, $existingResult->getKey(), [
                            'reason' => $correctionReason,
                            'before' => $before,
                            'after' => $existingResult->fresh()->only(['status', 'revision']),
                        ]);
                        $correctedResults[$existingResult->getKey()] = true;
                    }
                }

                $existingMark = StudentMark::query()
                    ->where('school_id', $school->getKey())
                    ->where('exam_assessment_id', $assessment->getKey())
                    ->where('student_id', $student->getKey())
                    ->first();

                $mark = StudentMark::query()->updateOrCreate(
                    ['exam_assessment_id' => $assessment->getKey(), 'student_id' => $student->getKey()],
                    [
                        'tenant_id' => $school->tenant_id,
                        'school_id' => $school->getKey(),
                        'exam_id' => $exam->getKey(),
                        'exam_subject_id' => $examSubject->getKey(),
                        'marks' => $marks,
                        'status' => $status,
                        'verification_status' => 'pending',
                        'remarks' => $markPayload['remarks'] ?? null,
                        'entered_by' => $actor->getKey(),
                        'verified_by' => null,
                        'verified_at' => null,
                    ],
                );
                if ($isPublishedResultCorrection && $existingMark?->only(['marks', 'status', 'remarks']) !== $mark->only(['marks', 'status', 'remarks'])) {
                    $this->auditService->record($school, 'examination.mark_corrected', StudentMark::class, $mark->getKey(), [
                        'reason' => $correctionReason,
                        'before' => $existingMark?->only(['marks', 'status', 'remarks']),
                        'after' => $mark->only(['marks', 'status', 'remarks']),
                    ]);
                }
                $markIds[] = $mark->getKey();
            }

            $exam->update(['status' => 'marks_entry']);

            return StudentMark::query()->with('assessment', 'student')->whereIn('id', $markIds)->get();
        });
    }

    private function invalidMark(int $index, string $message): never
    {
        throw ValidationException::withMessages(['marks.'.$index.'.marks' => $message]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return EloquentCollection<int, StudentMark>
     */
    public function verifyMarks(School $school, User $actor, int $examId, array $payload): EloquentCollection
    {
        return DB::transaction(function () use ($school, $actor, $examId, $payload): EloquentCollection {
            $exam = $this->examQuery($school)->findOrFail($examId);
            abort_if(in_array($exam->status, ['approved', 'published'], true), 422, 'Published results require a correction workflow before marks can be verified.');
            $query = StudentMark::query()->where('school_id', $school->getKey())->where('exam_id', $exam->getKey());
            if (! empty($payload['exam_subject_id'])) {
                $query->where('exam_subject_id', $payload['exam_subject_id']);
            }

            $marks = $query->get();
            abort_if($marks->isEmpty(), 422, 'No marks are available for verification.');
            $status = $payload['status'] ?? 'verified';
            $verificationStatus = $status === 'verified' ? 'verified' : 'rejected';

            StudentMark::query()->whereKey($marks->modelKeys())->update([
                'verification_status' => $verificationStatus,
                'verified_by' => $actor->getKey(),
                'verified_at' => now(),
            ]);

            foreach ($marks->pluck('exam_subject_id')->unique() as $examSubjectId) {
                MarkApproval::query()->create([
                    'tenant_id' => $school->tenant_id,
                    'school_id' => $school->getKey(),
                    'exam_id' => $exam->getKey(),
                    'exam_subject_id' => $examSubjectId,
                    'status' => $verificationStatus,
                    'submitted_by' => $actor->getKey(),
                    'reviewed_by' => $actor->getKey(),
                    'reviewed_at' => now(),
                    'note' => $payload['note'] ?? null,
                ]);
            }

            $exam->update(['status' => $verificationStatus === 'verified' ? 'marks_verified' : 'marks_entry']);

            return StudentMark::query()->with('assessment', 'student')->whereKey($marks->modelKeys())->get();
        });
    }

    /**
     * @return EloquentCollection<int, StudentResult>
     */
    public function calculateResults(School $school, User $actor, int $examId): EloquentCollection
    {
        return DB::transaction(function () use ($school, $actor, $examId): EloquentCollection {
            $exam = $this->examQuery($school)->with(['gradingSystem.gradeRanges', 'subjects.subject', 'subjects.assessments'])->findOrFail($examId);
            abort_unless($exam->gradingSystem, 422, 'A grading system must be configured before results are calculated.');

            $marks = StudentMark::query()->with('assessment')->where('school_id', $school->getKey())->where('exam_id', $exam->getKey())->get();
            abort_if($marks->isEmpty(), 422, 'Marks must be entered before results are calculated.');
            abort_if($marks->contains(fn (StudentMark $mark): bool => $mark->verification_status !== 'verified'), 422, 'All marks must be verified before results are calculated.');

            $results = collect();
            foreach ($marks->pluck('student_id')->unique() as $studentId) {
                $studentMarks = $marks->where('student_id', $studentId);
                $items = [];
                foreach ($exam->subjects as $examSubject) {
                    $subjectMarks = $studentMarks->where('exam_subject_id', $examSubject->getKey());
                    if ($subjectMarks->isEmpty()) {
                        continue;
                    }

                    $requiredAssessments = $examSubject->assessments->where('is_required', true);
                    $missingRequired = $requiredAssessments->contains(fn ($assessment): bool => ! $subjectMarks->contains('exam_assessment_id', $assessment->getKey()));
                    $hasMissing = $missingRequired || $subjectMarks->contains('status', 'missing');
                    $hasAbsent = $subjectMarks->contains('status', 'absent');
                    $hasExempted = $subjectMarks->contains('status', 'exempted');
                    $hasNumericMarks = $subjectMarks->contains(fn (StudentMark $mark): bool => $mark->marks !== null);
                    $marksValue = $hasNumericMarks ? $subjectMarks->sum(fn (StudentMark $mark): float => $mark->marks === null ? 0 : (float) $mark->marks) : null;
                    $maximumMarks = (float) $examSubject->maximum_marks;
                    $percentage = $marksValue === null || $maximumMarks <= 0 ? null : round(($marksValue / $maximumMarks) * 100, 2);
                    $gradeRange = $percentage === null ? null : $this->gradeRange($exam->gradingSystem->gradeRanges, $percentage);

                    if ($hasMissing) {
                        $itemStatus = 'pending';
                    } elseif ($hasExempted && ! $hasAbsent && $subjectMarks->every(fn (StudentMark $mark): bool => $mark->status === 'exempted')) {
                        $itemStatus = 'exempted';
                    } elseif ($hasAbsent) {
                        $itemStatus = 'absent';
                    } else {
                        $itemStatus = $gradeRange?->result_status ?? 'pending';
                    }

                    $items[] = [
                        'exam_subject' => $examSubject,
                        'marks' => $marksValue,
                        'maximum_marks' => $maximumMarks,
                        'percentage' => $percentage,
                        'grade' => $gradeRange?->grade,
                        'grade_point' => $gradeRange?->grade_point,
                        'result_status' => $itemStatus,
                        'remarks' => $subjectMarks->pluck('remarks')->filter()->implode(' '),
                    ];
                }

                $pending = collect($items)->contains(fn (array $item): bool => $item['result_status'] === 'pending');
                $completedItems = collect($items)->filter(fn (array $item): bool => ! in_array($item['result_status'], ['pending', 'exempted'], true));
                $totalMarks = collect($items)->whereNotNull('marks')->sum(fn (array $item): float => (float) $item['marks']);
                $maximumMarks = $completedItems->sum(fn (array $item): float => (float) $item['maximum_marks']);
                $percentage = $maximumMarks > 0 ? round(($totalMarks / $maximumMarks) * 100, 2) : null;
                $overallRange = $percentage === null ? null : $this->gradeRange($exam->gradingSystem->gradeRanges, $percentage);
                $gradePointsMaximum = $completedItems->filter(fn (array $item): bool => $item['grade_point'] !== null)->sum(fn (array $item): float => (float) $item['maximum_marks']);
                $gpa = $gradePointsMaximum > 0
                    ? round($completedItems->filter(fn (array $item): bool => $item['grade_point'] !== null)->sum(fn (array $item): float => (float) $item['grade_point'] * (float) $item['maximum_marks']) / $gradePointsMaximum, 2)
                    : null;
                $resultStatus = $pending
                    ? 'pending'
                    : ($completedItems->isEmpty() ? 'exempted' : (collect($items)->contains(fn (array $item): bool => $item['result_status'] === 'fail') || $overallRange?->result_status === 'fail' ? 'fail' : 'pass'));

                $result = StudentResult::query()->where('school_id', $school->getKey())->where('exam_id', $exam->getKey())->where('student_id', $studentId)->first();
                abort_if($result?->status === 'approved' || $result?->status === 'published', 422, 'Published or approved results require a correction workflow before recalculation.');
                $result ??= new StudentResult([
                    'tenant_id' => $school->tenant_id,
                    'school_id' => $school->getKey(),
                    'exam_id' => $exam->getKey(),
                    'student_id' => $studentId,
                    'academic_year_id' => $exam->academic_year_id,
                    'revision' => 0,
                ]);
                $result->fill([
                    'status' => 'calculated',
                    'result_status' => $resultStatus,
                    'total_marks' => $totalMarks,
                    'maximum_marks' => $maximumMarks,
                    'percentage' => $percentage,
                    'gpa' => $gpa,
                    'grade' => $pending ? null : $overallRange?->grade,
                    'calculated_at' => now(),
                ])->save();
                $result->items()->delete();
                foreach ($items as $item) {
                    $result->items()->create([
                        'tenant_id' => $school->tenant_id,
                        'school_id' => $school->getKey(),
                        'exam_subject_id' => $item['exam_subject']->getKey(),
                        'subject_id' => $item['exam_subject']->subject_id,
                        'marks' => $item['marks'],
                        'maximum_marks' => $item['maximum_marks'],
                        'percentage' => $item['percentage'],
                        'grade' => $item['grade'],
                        'grade_point' => $item['grade_point'],
                        'result_status' => $item['result_status'],
                        'remarks' => $item['remarks'],
                    ]);
                }
                $results->push($result->fresh('items'));
            }

            $exam->update(['status' => 'results_calculated']);
            $this->auditService->record($school, 'examination.results.calculated', Exam::class, $exam->getKey(), [
                'result_count' => $results->count(),
                'actor_id' => $actor->getKey(),
            ]);

            return new EloquentCollection($results->all());
        });
    }

    private function gradeRange(Collection $ranges, float $percentage): ?object
    {
        return $ranges->first(fn ($range): bool => $percentage >= (float) $range->minimum_percentage && $percentage <= (float) $range->maximum_percentage);
    }

    /**
     * @return EloquentCollection<int, StudentResult>
     */
    public function approveResults(School $school, User $actor, int $examId): EloquentCollection
    {
        return DB::transaction(function () use ($school, $actor, $examId): EloquentCollection {
            $exam = $this->examQuery($school)->findOrFail($examId);
            $results = StudentResult::query()->where('school_id', $school->getKey())->where('exam_id', $exam->getKey())->get();
            abort_if($results->isEmpty(), 422, 'Results must be calculated before approval.');
            abort_if($results->contains(fn (StudentResult $result): bool => $result->status !== 'calculated' || $result->result_status === 'pending'), 422, 'All calculated results must be complete before approval.');

            $results->each(fn (StudentResult $result): bool => $result->update([
                'status' => 'approved', 'approved_by' => $actor->getKey(), 'approved_at' => now(),
            ]));
            $exam->update(['status' => 'approved', 'approved_by' => $actor->getKey(), 'approved_at' => now()]);
            $this->auditService->record($school, 'examination.results.approved', Exam::class, $exam->getKey(), ['result_count' => $results->count()]);

            return $results->fresh('items');
        });
    }

    /**
     * @return EloquentCollection<int, StudentResult>
     */
    public function publishResults(School $school, User $actor, int $examId): EloquentCollection
    {
        return DB::transaction(function () use ($school, $actor, $examId): EloquentCollection {
            $exam = $this->examQuery($school)->findOrFail($examId);
            $results = StudentResult::query()->where('school_id', $school->getKey())->where('exam_id', $exam->getKey())->get();
            abort_if($results->isEmpty(), 422, 'Results must be approved before publishing.');
            abort_if($results->contains(fn (StudentResult $result): bool => $result->status !== 'approved' || $result->result_status === 'pending'), 422, 'All results must be approved and complete before publishing.');

            $publishedAt = now();
            $results->each(function (StudentResult $result) use ($school, $actor, $exam, $publishedAt): void {
                $result->update(['status' => 'published', 'published_by' => $actor->getKey(), 'published_at' => $publishedAt]);
                $result->reportCard()->updateOrCreate(
                    ['exam_id' => $exam->getKey(), 'student_id' => $result->student_id, 'revision' => $result->revision],
                    [
                        'tenant_id' => $school->tenant_id,
                        'school_id' => $school->getKey(),
                        'status' => 'published',
                        'generated_by' => $actor->getKey(),
                        'generated_at' => $publishedAt,
                        'published_at' => $publishedAt,
                    ],
                );
            });
            $exam->update(['status' => 'published', 'published_by' => $actor->getKey(), 'result_published_at' => $publishedAt]);
            $this->auditService->record($school, 'examination.results.published', Exam::class, $exam->getKey(), ['result_count' => $results->count()]);

            return $results->fresh(['items', 'reportCard']);
        });
    }

    /**
     * @return EloquentCollection<int, StudentResult>
     */
    public function studentResults(School $school, int $studentId, bool $includePrivate): EloquentCollection
    {
        $student = $school->students()->findOrFail($studentId);
        $query = StudentResult::query()->with(['exam', 'items.subject', 'reportCard'])->where('school_id', $school->getKey())->where('student_id', $student->getKey());
        if (! $includePrivate) {
            $query->where('status', 'published');
        }

        return $query->latest()->get();
    }

    /**
     * @return EloquentCollection<int, ReportCard>
     */
    public function studentReportCards(School $school, int $studentId, bool $includePrivate): EloquentCollection
    {
        $student = $school->students()->findOrFail($studentId);
        $query = ReportCard::query()->with(['exam', 'studentResult.items.subject'])->where('school_id', $school->getKey())->where('student_id', $student->getKey());
        if (! $includePrivate) {
            $query->where('status', 'published');
        }

        return $query->latest()->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function performanceReport(School $school, int $examId): array
    {
        $exam = $this->examQuery($school)->findOrFail($examId);
        $items = ResultItem::query()->with('subject')->where('school_id', $school->getKey())->whereHas('studentResult', fn ($query) => $query->where('exam_id', $exam->getKey()))->get();
        $subjects = $items->groupBy('subject_id')->map(function (Collection $subjectItems): array {
            $graded = $subjectItems->whereNotNull('percentage');

            return [
                'subject' => $subjectItems->first()->subject?->only(['id', 'code', 'name']),
                'students' => $subjectItems->count(),
                'average_percentage' => round((float) $graded->avg('percentage'), 2),
                'pass_count' => $subjectItems->where('result_status', 'pass')->count(),
                'fail_count' => $subjectItems->where('result_status', 'fail')->count(),
                'pending_count' => $subjectItems->where('result_status', 'pending')->count(),
            ];
        })->values()->all();

        return ['exam' => $exam->only(['id', 'name', 'code', 'status']), 'subjects' => $subjects];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createRevaluationRequest(School $school, User $actor, array $payload): RevaluationRequest
    {
        $result = StudentResult::query()->where('school_id', $school->getKey())->whereKey($payload['student_result_id'])->firstOrFail();
        abort_unless($result->status === 'published', 422, 'Revaluation is available only after results are published.');
        $resultItem = null;

        if (! empty($payload['result_item_id'])) {
            $resultItem = $result->items()->whereKey($payload['result_item_id'])->firstOrFail();
            if ($payload['requested_marks'] !== null) {
                abort_if((float) $payload['requested_marks'] > (float) $resultItem->maximum_marks, 422, 'Requested marks cannot exceed the subject maximum.');
            }
        }

        $request = RevaluationRequest::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'exam_id' => $result->exam_id,
            'student_id' => $result->student_id,
            'student_result_id' => $result->getKey(),
            'result_item_id' => $resultItem?->getKey(),
            'reason' => $payload['reason'],
            'requested_marks' => $payload['requested_marks'] ?? null,
            'status' => 'pending',
            'requested_by' => $actor->getKey(),
        ]);
        $this->auditService->record($school, 'examination.revaluation.requested', RevaluationRequest::class, $request->getKey());

        return $request->load(['student', 'studentResult', 'resultItem']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function reviewRevaluationRequest(School $school, User $actor, int $requestId, array $payload): RevaluationRequest
    {
        $request = RevaluationRequest::query()->where('school_id', $school->getKey())->findOrFail($requestId);
        abort_unless($request->status === 'pending', 422, 'Only pending revaluation requests can be reviewed.');
        $before = $request->only(['status', 'reviewed_by', 'resolution_note']);
        $request->update([
            'status' => $payload['status'],
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
            'resolution_note' => $payload['resolution_note'] ?? null,
        ]);
        $this->auditService->record($school, 'examination.revaluation.reviewed', RevaluationRequest::class, $request->getKey(), [
            'before' => $before,
            'after' => $request->fresh()->only(['status', 'reviewed_by', 'resolution_note']),
        ]);

        return $request->fresh(['student', 'studentResult', 'resultItem']);
    }

    private function examQuery(School $school): Builder
    {
        return Exam::query()->where('school_id', $school->getKey());
    }
}
