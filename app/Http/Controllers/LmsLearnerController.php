<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CourseService;
use App\Services\LearningProgressService;
use App\Services\PermissionService;
use App\Services\QuizService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LmsLearnerController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function course(Request $request, int $course, CourseService $courses, LearningProgressService $progress): View
    {
        $user = $this->studentUser($request);
        $school = $this->school($user);
        $record = $courses->findForViewer($school, $user, $course);

        return view('lms.learner.course', [
            'school' => $school,
            'course' => $record,
            'lessons' => $record->modules()->with('lessons')->get()->flatMap(function (Model $module): array {
                $lessons = $module->getRelationValue('lessons');

                return $lessons instanceof Collection ? $lessons->all() : [];
            }),
            'progress' => $progress->forCourse($school, $user, $course)->keyBy('lesson_id'),
        ]);
    }

    public function progress(Request $request, int $lesson, LearningProgressService $progress): RedirectResponse
    {
        $user = $this->studentUser($request);
        $this->authorize($user, 'lms.progress');
        $data = $request->validate(['progress_percent' => ['required', 'numeric', 'min:0', 'max:100']]);
        $record = $progress->markLesson($this->school($user), $user, $lesson, $data);

        return to_route('student.lms.courses.show', ['course' => $record->getAttribute('course_id')])->with('status', 'Lesson progress saved.');
    }

    public function quiz(Request $request, int $quiz, QuizService $quizzes): View
    {
        $user = $this->studentUser($request);
        $school = $this->school($user);
        $record = $quizzes->findForViewer($school, $user, $quiz);
        $attempts = $quizzes->attemptsForViewer($school, $user, $quiz);
        $activeAttemptRecord = null;
        $activeAttempt = null;
        if ($request->integer('attempt')) {
            $studentId = Student::query()->where('school_id', $school->getKey())->where('user_id', $user->getKey())->value('id');
            $activeAttemptRecord = QuizAttempt::query()
                ->where('school_id', $school->getKey())
                ->where('quiz_id', $quiz)
                ->where('student_id', $studentId)
                ->findOrFail($request->integer('attempt'));
            $activeAttempt = $quizzes->presentAttempt($activeAttemptRecord, $user);
        }

        return view('lms.learner.quiz', [
            'school' => $school,
            'quiz' => $quizzes->presentQuiz($record, $user, $activeAttemptRecord),
            'attempts' => $attempts,
            'activeAttempt' => $activeAttempt,
        ]);
    }

    public function startQuizAttempt(Request $request, int $quiz, QuizService $quizzes): RedirectResponse
    {
        $user = $this->studentUser($request);
        $this->authorize($user, 'lms.submit');
        $attempt = $quizzes->startAttempt($this->school($user), $user, $quiz);

        return to_route('student.lms.quizzes.show', ['quiz' => $quiz, 'attempt' => $attempt->getKey()])->with('status', 'Quiz attempt started.');
    }

    public function submitQuizAttempt(Request $request, int $attempt, QuizService $quizzes): RedirectResponse
    {
        $user = $this->studentUser($request);
        $this->authorize($user, 'lms.submit');
        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.selected_option_id' => ['nullable', 'integer'],
            'answers.*.selected_option_ids' => ['nullable', 'array'],
            'answers.*.selected_option_ids.*' => ['integer'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:20000'],
        ]);
        $record = $quizzes->submitAttempt($this->school($user), $user, $attempt, $data);

        return to_route('student.lms.quizzes.show', ['quiz' => $record->getAttribute('quiz_id')])->with('status', 'Quiz submitted successfully.');
    }

    private function studentUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->getAttribute('role') === 'student', 403, 'Only student accounts can access learner LMS actions.');
        abort_unless($this->permissions->allowsAnyScope($user, 'lms.view'), 403, 'Permission denied.');

        return $user;
    }

    private function school(User $user): School
    {
        $student = Student::query()->where('user_id', $user->getKey())->with('school')->firstOrFail();
        $school = $student->getRelationValue('school');
        abort_unless($school instanceof School, 404, 'Student school workspace is unavailable.');

        return $school;
    }

    private function authorize(User $user, string $permission): void
    {
        abort_unless($this->permissions->allowsAnyScope($user, $permission), 403, 'Permission denied.');
    }
}
