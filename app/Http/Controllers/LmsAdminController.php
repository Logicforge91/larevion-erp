<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuestionBank;
use App\Models\Quiz;
use App\Models\School;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\CourseService;
use App\Services\EvaluationService;
use App\Services\LessonService;
use App\Services\PermissionService;
use App\Services\QuestionBankService;
use App\Services\QuizService;
use App\Services\TenantService;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class LmsAdminController extends Controller
{
    /** @var list<string> */
    private const SCREENS = ['courses', 'lessons', 'study-materials', 'homework', 'quizzes', 'question-bank', 'submissions'];

    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly PermissionService $permissions,
    ) {}

    public function index(Request $request): View
    {
        return $this->show($request, 'courses');
    }

    public function showCourse(Request $request, int $course, CourseService $courses): View
    {
        $this->authorizeLms($request->user(), 'lms.view');
        $school = $this->school();
        $record = $courses->findForViewer($school, $request->user(), $course)
            ->load(['enrollments.student:id,first_name,last_name,admission_number,status']);

        return view('lms.admin.detail', [
            'type' => 'course',
            'title' => $record->getAttribute('title'),
            'school' => $school,
            'course' => $record,
            'lessons' => $record->lessons()->with('module:id,title')->get(),
            'canEnroll' => $this->allows($request->user(), 'lms.enroll'),
            'students' => $school->students()->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get(),
        ]);
    }

    public function showQuestionBank(Request $request, int $questionBank, QuestionBankService $questionBanks): View
    {
        $this->authorizeLms($request->user(), 'lms.view');
        $school = $this->school();
        $record = $questionBanks->findForViewer($school, $request->user(), $questionBank);

        return view('lms.admin.detail', [
            'type' => 'question-bank',
            'title' => $record->getAttribute('name'),
            'school' => $school,
            'questionBank' => $record,
            'canCreate' => $this->allows($request->user(), 'lms.create'),
        ]);
    }

    public function showQuiz(Request $request, int $quiz, QuizService $quizzes): View
    {
        $this->authorizeLms($request->user(), 'lms.view');
        $school = $this->school();
        $record = $quizzes->findForViewer($school, $request->user(), $quiz);
        $attempts = $quizzes->attemptsForViewer($school, $request->user(), $quiz);
        $studentIds = collect($attempts)->pluck('student_id')->filter()->unique()->values();

        return view('lms.admin.detail', [
            'type' => 'quiz',
            'title' => $record->getAttribute('title'),
            'school' => $school,
            'quiz' => $quizzes->presentQuiz($record, $request->user()),
            'attempts' => $attempts,
            'students' => $school->students()->whereIn('id', $studentIds)->get()->keyBy('id'),
            'canEvaluate' => $this->allows($request->user(), 'lms.evaluate'),
        ]);
    }

    public function evaluateQuizAttempt(Request $request, int $attempt, QuizService $quizzes): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.evaluate');
        $data = $request->validate([
            'quiz_id' => ['required', 'integer'],
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.marks_awarded' => ['required', 'numeric', 'min:0'],
            'answers.*.feedback' => ['nullable', 'string', 'max:10000'],
        ]);
        $evaluated = $quizzes->evaluateAttempt($this->school(), $request->user(), $attempt, $data);

        return to_route('school-admin.lms.quizzes.show', ['quiz' => $evaluated->getAttribute('quiz_id')])->with('status', 'Quiz attempt evaluated.');
    }

    public function show(Request $request, string $screen): View
    {
        abort_unless(in_array($screen, self::SCREENS, true), 404);

        $school = $this->school();
        $this->authorizeLms($request->user(), 'lms.view');

        return view('lms.admin.index', [
            'school' => $school,
            'screen' => $screen,
            'screens' => self::SCREENS,
            'courses' => $this->courses($school),
            'lessons' => $this->lessons($school, $request),
            'assignments' => $this->assignments($school),
            'quizzes' => $this->quizzes($school),
            'questionBanks' => $this->questionBanks($school),
            'submissions' => $this->submissions($school),
            'academicYears' => $school->academicYears()->orderByDesc('is_current')->orderByDesc('id')->get(),
            'branches' => $school->branches()->where('is_active', true)->orderBy('name')->get(),
            'academicClasses' => $school->academicClasses()->where('is_active', true)->with('sections')->orderBy('name')->get(),
            'subjects' => $school->subjects()->where('is_active', true)->orderBy('name')->get(),
            'teachers' => $school->users()->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(),
            'students' => $school->students()->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get(),
            'canCreate' => $this->allows($request->user(), 'lms.create'),
            'canPublish' => $this->allows($request->user(), 'lms.publish'),
            'canEnroll' => $this->allows($request->user(), 'lms.enroll'),
            'canEvaluate' => $this->allows($request->user(), 'lms.evaluate'),
        ]);
    }

    public function storeCourse(Request $request, CourseService $courses): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $school = $this->school();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'title' => ['required', 'string', 'max:200'],
            'code' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:30000'],
            'visibility' => ['required', Rule::in(['school', 'class', 'private'])],
        ]);
        $courses->create($school, $request->user(), $data);

        return to_route('school-admin.lms.screen', ['screen' => 'courses'])->with('status', 'Course created as a draft.');
    }

    public function publishCourse(Request $request, int $course, CourseService $courses): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.publish');
        $courses->publish($this->school(), $request->user(), $course);

        return back()->with('status', 'Course published and lessons made available to enrolled students.');
    }

    public function enrollStudent(Request $request, int $course, CourseService $courses): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.enroll');
        $school = $this->school();
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
        ]);
        $courses->enroll($school, $request->user(), $course, (int) $data['student_id']);

        return back()->with('status', 'Student enrolled in the course.');
    }

    public function storeLesson(Request $request, LessonService $lessons, TenantService $tenantFiles): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $school = $this->school();
        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('school_id', $school->getKey())],
            'course_module_id' => ['nullable', 'integer'],
            'module_title' => ['nullable', 'string', 'max:200'],
            'module_description' => ['nullable', 'string', 'max:10000'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'content' => ['nullable', 'string', 'max:100000'],
            'lesson_type' => ['required', Rule::in(['text', 'video', 'document', 'link'])],
            'media_url' => ['nullable', 'url', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'media' => ['nullable', 'file', 'mimes:mp4,webm,pdf,doc,docx,jpg,jpeg,png', 'max:51200'],
        ]);
        $media = $request->file('media');
        if ($media instanceof UploadedFile) {
            $data['media_path'] = $media->store($tenantFiles->storagePathForSchool($school, 'lms/lessons'), 'local');
        }
        $lessons->create($school, $request->user(), (int) $data['course_id'], $data);

        return to_route('school-admin.lms.screen', ['screen' => 'lessons'])->with('status', 'Lesson saved as a draft.');
    }

    public function storeCourseLesson(Request $request, int $course, LessonService $lessons, TenantService $tenantFiles): RedirectResponse
    {
        $request->merge(['course_id' => $course]);

        return $this->storeLesson($request, $lessons, $tenantFiles);
    }

    public function storeHomework(Request $request, AssignmentService $assignments): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $school = $this->school();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'assignment_type' => ['required', 'string', 'max:30'],
            'due_at' => ['required', 'date'],
            'allow_late_submissions' => ['sometimes', 'boolean'],
            'late_submission_until' => ['nullable', 'date', 'after:due_at'],
            'max_marks' => ['nullable', 'numeric', 'gt:0'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
        $assignment = $assignments->create($school, $request->user(), $data);
        $assignments->attachFiles($school, $assignment, $request->user(), $this->uploadedFiles($request));

        return to_route('school-admin.lms.screen', ['screen' => 'homework'])->with('status', 'Homework saved as a draft.');
    }

    public function publishHomework(Request $request, int $assignment, AssignmentService $assignments): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.publish');
        $assignments->publish($this->school(), $request->user(), $assignment);

        return back()->with('status', 'Homework published.');
    }

    public function storeQuestionBank(Request $request, QuestionBankService $questionBanks): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $school = $this->school();
        $data = $request->validate([
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:200'],
            'code' => ['required', 'string', 'max:60', Rule::unique('question_banks', 'code')->where('school_id', $school->getKey())],
            'description' => ['nullable', 'string', 'max:20000'],
            'question' => ['required', 'array'],
            'question.question_type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay'])],
            'question.prompt' => ['required', 'string', 'max:10000'],
            'question.marks' => ['nullable', 'numeric', 'gt:0'],
            'question.evaluation_mode' => ['required', Rule::in(['automatic', 'manual'])],
            'question.options' => ['nullable', 'array'],
            'question.options.*.option_text' => ['required', 'string', 'max:2000'],
            'question.options.*.is_correct' => ['sometimes', 'boolean'],
        ]);
        $data['questions'] = [$this->questionPayload($data['question'])];
        $questionBanks->create($school, $request->user(), $data);

        return to_route('school-admin.lms.screen', ['screen' => 'question-bank'])->with('status', 'Question bank created with the first question.');
    }

    public function addQuestion(Request $request, int $questionBank, QuestionBankService $questionBanks): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $data = $request->validate([
            'question_type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay'])],
            'prompt' => ['required', 'string', 'max:10000'],
            'marks' => ['nullable', 'numeric', 'gt:0'],
            'evaluation_mode' => ['required', Rule::in(['automatic', 'manual'])],
            'options' => ['nullable', 'array'],
            'options.*.option_text' => ['required', 'string', 'max:2000'],
            'options.*.is_correct' => ['sometimes', 'boolean'],
        ]);
        $questionBanks->addQuestions($this->school(), $request->user(), $questionBank, ['questions' => [$this->questionPayload($data)]]);

        return back()->with('status', 'Question added to the bank.');
    }

    public function storeQuiz(Request $request, QuizService $quizzes): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.create');
        $school = $this->school();
        $data = $request->validate([
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('school_id', $school->getKey())],
            'course_module_id' => ['nullable', 'integer'],
            'lesson_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'attempts_allowed' => ['nullable', 'integer', 'min:1', 'max:20'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'pass_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'evaluation_policy' => ['required', Rule::in(['immediate', 'manual'])],
            'show_correct_answers' => ['sometimes', 'boolean'],
            'question_bank_question_ids' => ['nullable', 'array'],
            'question_bank_question_ids.*' => ['integer', 'distinct'],
            'question' => ['nullable', 'array'],
            'question.question_type' => ['nullable', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay'])],
            'question.prompt' => ['nullable', 'string', 'max:10000'],
            'question.marks' => ['nullable', 'numeric', 'gt:0'],
            'question.evaluation_mode' => ['nullable', Rule::in(['automatic', 'manual'])],
            'question.options' => ['nullable', 'array'],
            'question.options.*.option_text' => ['required', 'string', 'max:2000'],
            'question.options.*.is_correct' => ['sometimes', 'boolean'],
        ]);
        $question = data_get($data, 'question.prompt') ? $this->questionPayload($data['question']) : null;
        unset($data['question']);
        if ($question) {
            $data['questions'] = [$question];
        }
        $quizzes->create($school, $request->user(), $data);

        return to_route('school-admin.lms.screen', ['screen' => 'quizzes'])->with('status', 'Quiz saved as a draft.');
    }

    public function publishQuiz(Request $request, int $quiz, QuizService $quizzes): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.publish');
        $quizzes->publish($this->school(), $request->user(), $quiz);

        return back()->with('status', 'Quiz published.');
    }

    public function evaluateSubmission(Request $request, int $submission, EvaluationService $evaluations): RedirectResponse
    {
        $this->authorizeLms($request->user(), 'lms.evaluate');
        $school = $this->school();
        $record = AssignmentSubmission::query()->where('school_id', $school->getKey())->with('assignment')->findOrFail($submission);
        $data = $request->validate([
            'marks' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:10000'],
            'publish_feedback' => ['sometimes', 'boolean'],
        ]);
        $data['submission_id'] = $record->getKey();
        $evaluations->evaluate($school, $request->user(), (int) $record->getAttribute('assignment_id'), $data);

        return back()->with('status', 'Submission evaluation saved.');
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace first.');

        return $school;
    }

    private function authorizeLms(User $user, string $permission): void
    {
        abort_unless($this->allows($user, $permission), 403, 'Permission denied.');
    }

    private function allows(User $user, string $permission): bool
    {
        return $this->permissions->hasPlatformAccess($user) || $this->permissions->allowsAnyScope($user, $permission);
    }

    /** @return Collection<int, Course> */
    private function courses(School $school): Collection
    {
        return Course::query()->where('school_id', $school->getKey())->with(['academicYear:id,name', 'branch:id,name'])->withCount(['modules', 'lessons', 'enrollments'])->latest('id')->get();
    }

    /** @return Collection<int, Lesson> */
    private function lessons(School $school, Request $request): Collection
    {
        $courseId = $request->integer('course_id');
        if (! $courseId) {
            $courseId = Course::query()->where('school_id', $school->getKey())->latest('id')->value('id');
        }

        return $courseId ? Course::query()->where('school_id', $school->getKey())->whereKey($courseId)->firstOrFail()->lessons()->with('module:id,title')->get() : collect();
    }

    /** @return Collection<int, Assignment> */
    private function assignments(School $school): Collection
    {
        return Assignment::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'academicSection:id,name', 'subject:id,name', 'teacher:id,name'])->withCount('submissions')->latest('id')->get();
    }

    /** @return Collection<int, Quiz> */
    private function quizzes(School $school): Collection
    {
        return Quiz::query()->where('school_id', $school->getKey())->with('course:id,title')->withCount(['questions', 'attempts'])->latest('id')->get();
    }

    /** @return Collection<int, QuestionBank> */
    private function questionBanks(School $school): Collection
    {
        return QuestionBank::query()->where('school_id', $school->getKey())->with(['subject:id,name', 'academicClass:id,name'])->withCount('questions')->latest('id')->get();
    }

    /** @return Collection<int, AssignmentSubmission> */
    private function submissions(School $school): Collection
    {
        return AssignmentSubmission::query()->where('school_id', $school->getKey())->with(['assignment:id,title,max_marks', 'student:id,first_name,last_name,admission_number', 'evaluation'])->latest('submitted_at')->latest('id')->get();
    }

    /** @return list<UploadedFile> */
    private function uploadedFiles(Request $request): array
    {
        $files = $request->file('attachments', []);
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        return is_array($files) ? array_values($files) : [];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function questionPayload(array $data): array
    {
        $options = collect($data['options'] ?? [])->filter(fn (mixed $option): bool => is_array($option) && filled($option['option_text'] ?? null))->values()->map(fn (array $option, int $index): array => [
            'option_text' => $option['option_text'],
            'sort_order' => $index + 1,
            'is_correct' => (bool) ($option['is_correct'] ?? false),
        ])->all();

        return [
            'question_type' => $data['question_type'] ?? 'single_choice',
            'prompt' => $data['prompt'],
            'marks' => $data['marks'] ?? 1,
            'evaluation_mode' => $data['evaluation_mode'] ?? 'automatic',
            'options' => $options,
        ];
    }
}
