<?php

namespace App\Services;

use App\Events\QuizSubmitted;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizService
{
    public function __construct(
        private readonly CourseService $courseService,
        private readonly AuditService $auditService,
    ) {}

    /** @param array<string, mixed> $filters */
    public function paginateForViewer(School $school, User $viewer, array $filters): LengthAwarePaginator
    {
        $query = Quiz::query()->where('school_id', $school->getKey())->with('course:id,title,code')->withCount('questions');
        if ($this->isLearner($viewer)) {
            $query->where('status', 'published');
            $this->scopeToAccessibleCourses($query, $school, $viewer);
        } else {
            $query->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('status', $status));
        }

        return $query
            ->when($filters['course_id'] ?? null, fn (Builder $builder, int $courseId): Builder => $builder->where('course_id', $courseId))
            ->when($filters['search'] ?? null, fn (Builder $builder, string $search): Builder => $builder->where('title', 'like', '%'.$search.'%'))
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(min(max((int) ($filters['per_page'] ?? 25), 1), 100));
    }

    public function findForViewer(School $school, User $viewer, int $quizId): Quiz
    {
        $query = Quiz::query()->where('school_id', $school->getKey())->with('course:id,title,code');
        if ($this->isLearner($viewer)) {
            $query->where('status', 'published');
            $this->scopeToAccessibleCourses($query, $school, $viewer);
        }

        return $query->findOrFail($quizId);
    }

    /** @param array<string, mixed> $payload */
    public function create(School $school, User $actor, array $payload): Quiz
    {
        $this->authorizeStaff($actor);
        $bankQuestionIds = collect($payload['question_bank_question_ids'] ?? [])->map(fn (mixed $id): int => (int) $id)->unique()->values();
        $bankQuestions = Question::query()
            ->with('options')
            ->where('school_id', $school->getKey())
            ->whereIn('id', $bankQuestionIds)
            ->whereNotNull('question_bank_id')
            ->whereHas('questionBank', fn (Builder $query): Builder => $query->where('school_id', $school->getKey())->where('status', '!=', 'archived'))
            ->get();

        if ($bankQuestions->count() !== $bankQuestionIds->count()) {
            throw ValidationException::withMessages(['question_bank_question_ids' => 'Every selected question must belong to an active question bank in this school.']);
        }
        if (empty($payload['questions']) && $bankQuestions->isEmpty()) {
            throw ValidationException::withMessages(['questions' => 'At least one quiz question is required.']);
        }

        $questionDefinitions = collect($payload['questions'] ?? []);
        foreach ($bankQuestions as $bankQuestion) {
            $questionDefinitions->push([
                'question_type' => $bankQuestion->question_type,
                'prompt' => $bankQuestion->prompt,
                'marks' => $bankQuestion->marks,
                'evaluation_mode' => $bankQuestion->evaluation_mode,
                'answer_key' => $bankQuestion->answer_key,
                'options' => $bankQuestion->options->map(fn ($option): array => [
                    'option_text' => $option->option_text,
                    'is_correct' => $option->is_correct,
                ])->all(),
            ]);
        }
        $course = null;
        if (isset($payload['course_id'])) {
            $course = Course::query()->where('school_id', $school->getKey())->findOrFail($payload['course_id']);
        }
        if (isset($payload['course_module_id'])) {
            abort_unless($course && $course->modules()->whereKey($payload['course_module_id'])->exists(), 422, 'The selected module does not belong to the course.');
        }
        if (isset($payload['lesson_id'])) {
            abort_unless($course && $course->lessons()->whereKey($payload['lesson_id'])->exists(), 422, 'The selected lesson does not belong to the course.');
        }

        $quiz = DB::transaction(function () use ($school, $actor, $payload, $questionDefinitions, $bankQuestionIds): Quiz {
            $quiz = Quiz::query()->create([
                'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(),
                'course_id' => $payload['course_id'] ?? null, 'course_module_id' => $payload['course_module_id'] ?? null,
                'lesson_id' => $payload['lesson_id'] ?? null, 'created_by' => $actor->getKey(), 'title' => $payload['title'],
                'description' => $payload['description'] ?? null, 'status' => 'draft',
                'attempts_allowed' => $payload['attempts_allowed'] ?? 1, 'time_limit_minutes' => $payload['time_limit_minutes'] ?? null,
                'pass_percentage' => $payload['pass_percentage'] ?? null, 'evaluation_policy' => $payload['evaluation_policy'] ?? 'immediate',
                'show_correct_answers' => $payload['show_correct_answers'] ?? false, 'reveal_answers_at' => $payload['reveal_answers_at'] ?? null,
                'metadata' => $payload['metadata'] ?? null,
            ]);
            foreach ($questionDefinitions as $index => $questionData) {
                $question = $quiz->questions()->create([
                    'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(),
                    'question_type' => $questionData['question_type'] ?? 'single_choice', 'prompt' => $questionData['prompt'],
                    'marks' => $questionData['marks'] ?? 1, 'sort_order' => $questionData['sort_order'] ?? ($index + 1),
                    'evaluation_mode' => $questionData['evaluation_mode'] ?? 'automatic', 'answer_key' => $questionData['answer_key'] ?? null,
                ]);
                foreach ($questionData['options'] ?? [] as $optionIndex => $optionData) {
                    $question->options()->create([
                        'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'option_text' => $optionData['option_text'],
                        'sort_order' => $optionData['sort_order'] ?? ($optionIndex + 1), 'is_correct' => $optionData['is_correct'] ?? false,
                    ]);
                }
            }
            $this->auditService->record($school, 'quiz.created', Quiz::class, $quiz->getKey(), [
                'question_bank_question_count' => $bankQuestionIds->count(),
            ]);

            return $quiz;
        });

        return $quiz->load(['course:id,title,code', 'questions.options']);
    }

    public function publish(School $school, User $actor, int $quizId): Quiz
    {
        $quiz = Quiz::query()->where('school_id', $school->getKey())->with('questions')->findOrFail($quizId);
        $this->authorizeStaff($actor, $quiz);
        if ($quiz->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft quizzes can be published.']);
        }
        if ($quiz->questions->isEmpty()) {
            throw ValidationException::withMessages(['questions' => 'A quiz must contain at least one question before publishing.']);
        }

        $published = DB::transaction(function () use ($quiz, $school, $actor): Quiz {
            $quiz->update(['status' => 'published', 'published_by' => $actor->getKey(), 'published_at' => now()]);
            $this->auditService->record($school, 'quiz.published', Quiz::class, $quiz->getKey());

            return $quiz->refresh()->load(['course:id,title,code', 'questions.options']);
        });

        return $published;
    }

    public function startAttempt(School $school, User $actor, int $quizId): QuizAttempt
    {
        $student = $this->courseService->studentForActor($school, $actor);
        $quiz = $this->findForViewer($school, $actor, $quizId);
        if ($quiz->course_id) {
            $course = Course::query()->where('school_id', $school->getKey())->findOrFail($quiz->course_id);
            $this->courseService->ensureEnrolled($school, $course, $student);
        }
        $existing = $quiz->attempts()->where('student_id', $student->getKey())->where('status', 'in_progress')->latest('id')->first();
        if ($existing) {
            return $existing->load('quiz.questions.options');
        }
        $attemptNumber = ((int) $quiz->attempts()->where('student_id', $student->getKey())->max('attempt_number')) + 1;
        abort_unless($attemptNumber <= $quiz->attempts_allowed, 409, 'The allowed number of quiz attempts has been reached.');

        return QuizAttempt::query()->create([
            'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'quiz_id' => $quiz->getKey(),
            'student_id' => $student->getKey(), 'attempt_number' => $attemptNumber, 'status' => 'in_progress', 'started_at' => now(),
        ])->load('quiz.questions.options');
    }

    /** @param array<string, mixed> $payload */
    public function submitAttempt(School $school, User $actor, int $attemptId, array $payload): QuizAttempt
    {
        $student = $this->courseService->studentForActor($school, $actor);
        $attempt = QuizAttempt::query()->where('school_id', $school->getKey())->with('quiz.questions.options')->findOrFail($attemptId);
        abort_unless((int) $attempt->student_id === (int) $student->getKey(), 403, 'You can only submit your own quiz attempt.');
        abort_unless($attempt->status === 'in_progress', 409, 'This quiz attempt has already been submitted.');
        $quiz = $attempt->quiz;
        if ($quiz->time_limit_minutes && $attempt->started_at->addMinutes($quiz->time_limit_minutes)->isPast()) {
            throw ValidationException::withMessages(['attempt' => 'The quiz time limit has expired.']);
        }

        $submitted = DB::transaction(function () use ($school, $attempt, $quiz, $payload): QuizAttempt {
            $questionMap = $quiz->questions->keyBy('id');
            $score = 0.0;
            $totalMarks = (float) $quiz->questions->sum(fn (Question $question): float => (float) $question->marks);
            $hasManualEvaluation = false;
            foreach ($payload['answers'] as $answerData) {
                $question = $questionMap->get((int) $answerData['question_id']);
                abort_unless($question, 422, 'The answer includes a question that does not belong to this quiz.');
                $selectedIds = $this->selectedOptionIds($answerData);
                $allowedIds = $question->options->modelKeys();
                abort_unless(collect($selectedIds)->diff($allowedIds)->isEmpty(), 422, 'The answer includes an option that does not belong to its question.');
                $isAutomatic = $question->evaluation_mode === 'automatic';
                $isCorrect = $isAutomatic ? $this->isCorrect($question, $selectedIds, $answerData['answer_text'] ?? null) : null;
                $marksAwarded = $isAutomatic && $isCorrect ? (float) $question->marks : ($isAutomatic ? 0 : null);
                if ($isAutomatic) {
                    $score += $marksAwarded;
                } else {
                    $hasManualEvaluation = true;
                }
                $attempt->answers()->updateOrCreate(
                    ['question_id' => $question->getKey()],
                    [
                        'tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(),
                        'selected_option_id' => count($selectedIds) === 1 ? $selectedIds[0] : null,
                        'answer_text' => count($selectedIds) > 1 ? json_encode($selectedIds, JSON_THROW_ON_ERROR) : ($answerData['answer_text'] ?? null),
                        'marks_awarded' => $marksAwarded, 'is_correct' => $isCorrect,
                        'evaluation_status' => $isAutomatic ? 'auto_graded' : 'manual_review', 'feedback' => null,
                    ],
                );
            }
            $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : null;
            $attempt->update([
                'status' => $hasManualEvaluation ? 'submitted' : 'evaluated', 'submitted_at' => now(),
                'evaluated_at' => $hasManualEvaluation ? null : now(), 'score' => $score, 'percentage' => $percentage,
                'passed' => $hasManualEvaluation || $quiz->pass_percentage === null ? null : $percentage >= (float) $quiz->pass_percentage,
            ]);
            $this->auditService->record($school, 'quiz.submitted', QuizAttempt::class, $attempt->getKey(), ['quiz_id' => $quiz->getKey(), 'student_id' => $attempt->student_id]);

            return $attempt->refresh()->load(['quiz.questions.options', 'answers.question', 'answers.selectedOption']);
        });

        QuizSubmitted::dispatch($submitted);

        return $submitted;
    }

    /** @param array<string, mixed> $payload */
    public function evaluateAttempt(School $school, User $actor, int $attemptId, array $payload): QuizAttempt
    {
        $attempt = QuizAttempt::query()->where('school_id', $school->getKey())->with(['quiz.questions.options', 'answers'])->findOrFail($attemptId);
        $this->authorizeStaff($actor, $attempt->quiz);
        abort_unless(in_array($attempt->status, ['submitted', 'evaluated'], true), 409, 'Only submitted quiz attempts can be evaluated.');
        $marksByQuestion = collect($payload['answers'] ?? [])->keyBy(fn (array $answer): int => (int) $answer['question_id']);

        DB::transaction(function () use ($attempt, $marksByQuestion, $school): void {
            foreach ($attempt->answers as $answer) {
                $evaluation = $marksByQuestion->get((int) $answer->question_id);
                if (! $evaluation) {
                    continue;
                }
                $maxMarks = (float) $answer->question()->value('marks');
                $marks = (float) $evaluation['marks_awarded'];
                abort_unless($marks >= 0 && $marks <= $maxMarks, 422, 'Marks cannot exceed the question maximum.');
                $answer->update(['marks_awarded' => $marks, 'evaluation_status' => 'graded', 'feedback' => $evaluation['feedback'] ?? null, 'is_correct' => $marks >= $maxMarks]);
            }
            $totalMarks = (float) $attempt->quiz->questions->sum(fn (Question $question): float => (float) $question->marks);
            $score = (float) $attempt->answers()->sum('marks_awarded');
            $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : null;
            $attempt->update(['status' => 'evaluated', 'evaluated_at' => now(), 'score' => $score, 'percentage' => $percentage, 'passed' => $attempt->quiz->pass_percentage === null ? null : $percentage >= (float) $attempt->quiz->pass_percentage]);
            $this->auditService->record($school, 'quiz.evaluated', QuizAttempt::class, $attempt->getKey(), ['quiz_id' => $attempt->quiz_id]);
        });

        return $attempt->refresh()->load(['quiz.questions.options', 'answers.question', 'answers.selectedOption']);
    }

    /** @return array<int, array<string, mixed>> */
    public function attemptsForViewer(School $school, User $viewer, int $quizId): array
    {
        $quiz = $this->findForViewer($school, $viewer, $quizId);
        $query = QuizAttempt::query()->where('quiz_id', $quiz->getKey())->with(['quiz.questions.options', 'answers.question', 'answers.selectedOption']);
        if ($viewer->role === 'student') {
            $student = $this->courseService->studentForActor($school, $viewer);
            $query->where('student_id', $student->getKey());
        } elseif (! in_array($viewer->role, ['super_admin', 'school_admin', 'principal', 'teacher'], true)) {
            abort(403, 'You are not authorized to view quiz attempts.');
        }

        return $query->latest('id')->get()->map(fn (QuizAttempt $attempt): array => $this->presentAttempt($attempt, $viewer))->all();
    }

    /** @return array<string, mixed> */
    public function presentQuiz(Quiz $quiz, User $viewer, ?QuizAttempt $attempt = null): array
    {
        $quiz->loadMissing(['course:id,title,code', 'questions.options']);
        $reveal = $this->canRevealAnswers($quiz, $viewer, $attempt);

        return [
            'id' => $quiz->getKey(), 'title' => $quiz->title, 'description' => $quiz->description, 'status' => $quiz->status,
            'course' => $quiz->course ? ['id' => $quiz->course->getKey(), 'title' => $quiz->course->title, 'code' => $quiz->course->code] : null,
            'attempts_allowed' => $quiz->attempts_allowed, 'time_limit_minutes' => $quiz->time_limit_minutes,
            'pass_percentage' => $quiz->pass_percentage, 'evaluation_policy' => $quiz->evaluation_policy,
            'show_correct_answers' => $quiz->show_correct_answers, 'questions' => $quiz->questions->map(function (Question $question) use ($reveal): array {
                $data = ['id' => $question->getKey(), 'question_type' => $question->question_type, 'prompt' => $question->prompt, 'marks' => $question->marks, 'sort_order' => $question->sort_order, 'options' => $question->options->map(function ($option) use ($reveal): array {
                    $data = ['id' => $option->getKey(), 'option_text' => $option->option_text, 'sort_order' => $option->sort_order];
                    if ($reveal) {
                        $data['is_correct'] = (bool) $option->getAttribute('is_correct');
                    }

                    return $data;
                })->values()->all()];
                if ($reveal) {
                    $data['answer_key'] = $question->getAttribute('answer_key');
                }

                return $data;
            })->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function presentAttempt(QuizAttempt $attempt, User $viewer): array
    {
        $attempt->loadMissing(['quiz.questions.options', 'answers.question', 'answers.selectedOption']);
        $reveal = $this->canRevealAnswers($attempt->quiz, $viewer, $attempt);

        return [
            'id' => $attempt->getKey(), 'quiz_id' => $attempt->quiz_id, 'student_id' => $attempt->student_id,
            'attempt_number' => $attempt->attempt_number, 'status' => $attempt->status, 'started_at' => $attempt->started_at,
            'submitted_at' => $attempt->submitted_at, 'evaluated_at' => $attempt->evaluated_at, 'score' => $attempt->score,
            'percentage' => $attempt->percentage, 'passed' => $attempt->passed,
            'answers' => $attempt->answers->map(function (QuizAnswer $answer) use ($reveal): array {
                $data = ['question_id' => $answer->question_id, 'selected_option_id' => $answer->selected_option_id, 'answer_text' => $answer->answer_text, 'evaluation_status' => $answer->evaluation_status];
                if ($reveal) {
                    $data['marks_awarded'] = $answer->getAttribute('marks_awarded');
                    $data['is_correct'] = $answer->getAttribute('is_correct');
                    $data['feedback'] = $answer->feedback;
                }

                return $data;
            })->values()->all(),
        ];
    }

    private function canRevealAnswers(Quiz $quiz, User $viewer, ?QuizAttempt $attempt): bool
    {
        if (in_array($viewer->role, ['super_admin', 'school_admin', 'principal'], true)) {
            return true;
        }
        if ($viewer->role === 'teacher') {
            return (int) $quiz->created_by === (int) $viewer->getKey();
        }
        if ($viewer->role !== 'student' || ! $attempt || ! in_array($attempt->status, ['submitted', 'evaluated'], true) || ! $quiz->show_correct_answers) {
            return false;
        }
        if ($quiz->reveal_answers_at && $quiz->reveal_answers_at->isFuture()) {
            return false;
        }

        return $quiz->evaluation_policy !== 'manual' || $attempt->status === 'evaluated';
    }

    private function isLearner(User $viewer): bool
    {
        return in_array($viewer->role, ['student', 'parent'], true);
    }

    private function scopeToAccessibleCourses(Builder $query, School $school, User $viewer): void
    {
        $studentIds = $this->courseService->studentIdsForViewer($school, $viewer);
        if ($studentIds === []) {
            $query->whereKey(0);

            return;
        }

        $query->whereNotNull('course_id')->whereHas('course', function (Builder $courseQuery) use ($studentIds): void {
            $courseQuery
                ->where('status', 'published')
                ->whereHas('enrollments', fn (Builder $enrollmentQuery): Builder => $enrollmentQuery
                    ->whereIn('student_id', $studentIds)
                    ->whereIn('status', ['active', 'completed']));
        });
    }

    /** @param array<string, mixed> $answerData @return array<int, int> */
    private function selectedOptionIds(array $answerData): array
    {
        $ids = $answerData['selected_option_ids'] ?? [];
        if (isset($answerData['selected_option_id'])) {
            $ids[] = $answerData['selected_option_id'];
        }

        return collect($ids)->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();
    }

    private function isCorrect(Question $question, array $selectedIds, mixed $answerText): bool
    {
        if ($question->options->isNotEmpty()) {
            $expectedIds = $question->options->where('is_correct', true)->modelKeys();

            return collect($expectedIds)->map(fn ($id): int => (int) $id)->sort()->values()->all() === collect($selectedIds)->map(fn ($id): int => (int) $id)->sort()->values()->all();
        }

        $expected = mb_strtolower(trim((string) ($question->answer_key['answer'] ?? '')));

        return $expected !== '' && $expected === mb_strtolower(trim((string) $answerText));
    }

    private function authorizeStaff(User $actor, ?Quiz $quiz = null): void
    {
        abort_unless(in_array($actor->role, ['super_admin', 'school_admin', 'principal', 'teacher'], true), 403, 'Only authorized staff can manage quizzes.');
        if ($quiz && $actor->role === 'teacher') {
            abort_unless((int) $quiz->created_by === (int) $actor->getKey(), 403, 'You are not assigned to this quiz.');
        }
    }
}
