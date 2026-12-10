<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\School;
use App\Services\CourseService;
use App\Services\LearningProgressService;
use App\Services\LessonService;
use App\Services\QuestionBankService;
use App\Services\QuizService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class LmsManagementController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function courses(Request $request, CourseService $courses): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'status' => [Rule::in(['draft', 'published', 'archived'])],
            'academic_year_id' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'between:10,100'],
        ]);

        return response()->json(['data' => $courses->paginateForViewer($this->school($request), $request->user(), $filters)]);
    }

    public function storeCourse(Request $request, CourseService $courses): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'title' => ['required', 'string', 'max:200'], 'code' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:30000'], 'visibility' => [Rule::in(['school', 'class', 'private'])],
            'metadata' => ['nullable', 'array'],
        ]);

        return response()->json(['data' => $courses->create($school, $request->user(), $data)], 201);
    }

    public function showCourse(Request $request, int $id, CourseService $courses): JsonResponse
    {
        return response()->json(['data' => $courses->findForViewer($this->school($request), $request->user(), $id)]);
    }

    public function publishCourse(Request $request, int $id, CourseService $courses): JsonResponse
    {
        return response()->json(['data' => $courses->publish($this->school($request), $request->user(), $id)]);
    }

    public function enroll(Request $request, int $id, CourseService $courses): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate(['student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())]]);

        return response()->json(['data' => $courses->enroll($school, $request->user(), $id, (int) $data['student_id'])], 201);
    }

    public function lessons(Request $request, int $id, LessonService $lessons): JsonResponse
    {
        return response()->json(['data' => $lessons->forCourse($this->school($request), $request->user(), $id)]);
    }

    public function storeLesson(Request $request, int $id, LessonService $lessons, TenantService $tenantFiles): JsonResponse
    {
        $data = $request->validate([
            'course_module_id' => ['nullable', 'integer'], 'module_title' => ['nullable', 'string', 'max:200'],
            'module_description' => ['nullable', 'string', 'max:10000'], 'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'], 'content' => ['nullable', 'string', 'max:100000'],
            'lesson_type' => [Rule::in(['text', 'video', 'document', 'link'])], 'media_url' => ['nullable', 'url', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:1'], 'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'metadata' => ['nullable', 'array'], 'media' => ['nullable', 'file', 'mimes:mp4,webm,pdf,doc,docx,jpg,jpeg,png', 'max:51200'],
        ]);
        $school = $this->school($request);
        if ($request->file('media') instanceof UploadedFile) {
            $data['media_path'] = $request->file('media')->store($tenantFiles->storagePathForSchool($school, 'lms/lessons'), 'local');
        }

        return response()->json(['data' => $lessons->create($school, $request->user(), $id, $data)], 201);
    }

    public function progress(Request $request, int $id, LearningProgressService $progress): JsonResponse
    {
        $data = $request->validate(['progress_percent' => ['required', 'numeric', 'min:0', 'max:100']]);

        return response()->json(['data' => $progress->markLesson($this->school($request), $request->user(), $id, $data)]);
    }

    public function courseProgress(Request $request, int $id, LearningProgressService $progress): JsonResponse
    {
        return response()->json(['data' => $progress->forCourse($this->school($request), $request->user(), $id)]);
    }

    public function questionBanks(Request $request, QuestionBankService $questionBanks): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [Rule::in(['draft', 'active', 'archived'])],
            'subject_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'between:10,100'],
        ]);

        return response()->json(['data' => $questionBanks->paginateForViewer($this->school($request), $request->user(), $filters)]);
    }

    public function storeQuestionBank(Request $request, QuestionBankService $questionBanks): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate(array_merge([
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:200'],
            'code' => ['required', 'string', 'max:60', Rule::unique('question_banks', 'code')->where('school_id', $school->getKey())],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => [Rule::in(['draft', 'active', 'archived'])],
            'metadata' => ['nullable', 'array'],
        ], $this->questionBankQuestionRules()));

        return response()->json(['data' => $questionBanks->create($school, $request->user(), $data)], 201);
    }

    public function showQuestionBank(Request $request, int $id, QuestionBankService $questionBanks): JsonResponse
    {
        return response()->json(['data' => $questionBanks->findForViewer($this->school($request), $request->user(), $id)]);
    }

    public function addQuestionBankQuestions(Request $request, int $id, QuestionBankService $questionBanks): JsonResponse
    {
        $data = $request->validate($this->questionBankQuestionRules());

        return response()->json(['data' => $questionBanks->addQuestions($this->school($request), $request->user(), $id, $data)], 201);
    }

    public function quizzes(Request $request, QuizService $quizzes): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'status' => [Rule::in(['draft', 'published', 'archived'])],
            'course_id' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'between:10,100'],
        ]);

        return response()->json(['data' => $quizzes->paginateForViewer($this->school($request), $request->user(), $filters)]);
    }

    public function storeQuiz(Request $request, QuizService $quizzes): JsonResponse
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer'], 'course_module_id' => ['nullable', 'integer'], 'lesson_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:20000'],
            'attempts_allowed' => ['nullable', 'integer', 'min:1', 'max:20'], 'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'pass_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'], 'evaluation_policy' => [Rule::in(['immediate', 'manual'])],
            'show_correct_answers' => ['sometimes', 'boolean'], 'reveal_answers_at' => ['nullable', 'date'], 'metadata' => ['nullable', 'array'],
            'questions' => ['nullable', 'array', 'min:1'], 'questions.*.question_type' => [Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay'])],
            'questions.*.prompt' => ['required', 'string', 'max:10000'], 'questions.*.marks' => ['nullable', 'numeric', 'gt:0'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:1'], 'questions.*.evaluation_mode' => [Rule::in(['automatic', 'manual'])],
            'questions.*.answer_key' => ['nullable', 'array'], 'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.option_text' => ['required', 'string', 'max:2000'], 'questions.*.options.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.options.*.is_correct' => ['sometimes', 'boolean'],
            'question_bank_question_ids' => ['nullable', 'array', 'min:1'],
            'question_bank_question_ids.*' => ['integer', 'distinct'],
        ]);

        return response()->json(['data' => $quizzes->create($this->school($request), $request->user(), $data)], 201);
    }

    public function showQuiz(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        $quiz = Quiz::query()->where('school_id', $this->school($request)->getKey())->findOrFail($id);

        return response()->json(['data' => $quizzes->presentQuiz($quiz, $request->user())]);
    }

    public function publishQuiz(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        return response()->json(['data' => $quizzes->publish($this->school($request), $request->user(), $id)]);
    }

    public function attempts(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        return response()->json(['data' => $quizzes->attemptsForViewer($this->school($request), $request->user(), $id)]);
    }

    public function startAttempt(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        $attempt = $quizzes->startAttempt($this->school($request), $request->user(), $id);

        return response()->json(['data' => $quizzes->presentAttempt($attempt, $request->user()), 'quiz' => $quizzes->presentQuiz($attempt->quiz, $request->user(), $attempt)], 201);
    }

    public function submitAttempt(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required', 'array'], 'answers.*.question_id' => ['required', 'integer'],
            'answers.*.selected_option_id' => ['nullable', 'integer'], 'answers.*.selected_option_ids' => ['nullable', 'array'],
            'answers.*.selected_option_ids.*' => ['integer'], 'answers.*.answer_text' => ['nullable', 'string', 'max:20000'],
        ]);
        $attempt = $quizzes->submitAttempt($this->school($request), $request->user(), $id, $data);

        return response()->json(['data' => $quizzes->presentAttempt($attempt, $request->user()), 'quiz' => $quizzes->presentQuiz($attempt->quiz, $request->user(), $attempt)]);
    }

    public function evaluateAttempt(Request $request, int $id, QuizService $quizzes): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required', 'array'], 'answers.*.question_id' => ['required', 'integer'],
            'answers.*.marks_awarded' => ['required', 'numeric', 'min:0'], 'answers.*.feedback' => ['nullable', 'string', 'max:10000'],
        ]);
        $attempt = $quizzes->evaluateAttempt($this->school($request), $request->user(), $id, $data);

        return response()->json(['data' => $quizzes->presentAttempt($attempt, $request->user()), 'quiz' => $quizzes->presentQuiz($attempt->quiz, $request->user(), $attempt)]);
    }

    private function school(Request $request): School
    {
        $tenant = $this->tenantContext->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned for LMS management.');

        return $tenant->schools()->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function questionBankQuestionRules(): array
    {
        return [
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_type' => [Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay'])],
            'questions.*.prompt' => ['required', 'string', 'max:10000'],
            'questions.*.marks' => ['nullable', 'numeric', 'gt:0'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.evaluation_mode' => [Rule::in(['automatic', 'manual'])],
            'questions.*.answer_key' => ['nullable', 'array'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.option_text' => ['required', 'string', 'max:2000'],
            'questions.*.options.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.options.*.is_correct' => ['sometimes', 'boolean'],
        ];
    }
}
