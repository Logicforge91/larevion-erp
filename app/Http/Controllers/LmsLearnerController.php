<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\CourseService;
use App\Services\LearningProgressService;
use App\Services\PermissionService;
use App\Services\QuizService;
use App\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsLearnerController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function course(Request $request, int $course, CourseService $courses, LearningProgressService $progress): View
    {
        $user = $this->studentUser($request, ['student.courses.view', 'lms.view']);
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

    public function assignments(Request $request, AssignmentService $assignments): View
    {
        $user = $this->studentUser($request, ['student.assignments.view', 'lms.view']);
        $school = $this->school($user);

        return view('lms.learner.assignments', [
            'assignments' => $assignments->paginateForViewer($school, $user, [
                'search' => $request->string('search')->toString() ?: null,
                'assignment_type' => $request->string('assignment_type')->toString() ?: null,
                'per_page' => 25,
            ]),
        ]);
    }

    public function assignment(Request $request, int $assignment, AssignmentService $assignments): View
    {
        $user = $this->studentUser($request, ['student.assignments.view', 'lms.view']);
        $record = $assignments->findForViewer($this->school($user), $user, $assignment);
        $submissions = $record->getRelationValue('submissions');

        return view('lms.learner.assignment', [
            'assignment' => $record,
            'submission' => $submissions instanceof Collection ? $submissions->first() : null,
        ]);
    }

    public function submitAssignment(Request $request, int $assignment, SubmissionService $submissions): RedirectResponse
    {
        $user = $this->studentUser($request, ['student.assignments.view', 'student.assignments.manage', 'lms.view']);
        $this->authorizeAny($user, ['student.assignments.manage', 'lms.submit']);
        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:20000', 'required_without:attachments'],
            'late_reason' => ['nullable', 'string', 'max:1000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);

        $submissions->submit($this->school($user), $user, $assignment, $data, $this->uploadedFiles($request));

        return to_route('student.lms.assignments.show', ['assignment' => $assignment])->with('status', 'Assignment submitted successfully.');
    }

    public function downloadAssignmentAttachment(Request $request, int $assignment, int $attachment, AssignmentService $assignments): StreamedResponse
    {
        $user = $this->studentUser($request, ['student.assignments.view', 'lms.view']);

        return $assignments->downloadAttachment($this->school($user), $user, $assignment, $attachment);
    }

    public function progress(Request $request, int $lesson, LearningProgressService $progress): RedirectResponse
    {
        $user = $this->studentUser($request, ['student.courses.view', 'lms.view']);
        $this->authorizeAny($user, ['student.courses.view', 'lms.progress']);
        $data = $request->validate(['progress_percent' => ['required', 'numeric', 'min:0', 'max:100']]);
        $record = $progress->markLesson($this->school($user), $user, $lesson, $data);

        return to_route('student.lms.courses.show', ['course' => $record->getAttribute('course_id')])->with('status', 'Lesson progress saved.');
    }

    public function quiz(Request $request, int $quiz, QuizService $quizzes): View
    {
        $user = $this->studentUser($request, ['student.online_examination.view', 'lms.view']);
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
        $user = $this->studentUser($request, ['student.online_examination.view', 'lms.view']);
        $this->authorizeAny($user, ['student.online_examination.view', 'lms.submit']);
        $attempt = $quizzes->startAttempt($this->school($user), $user, $quiz);

        return to_route('student.lms.quizzes.show', ['quiz' => $quiz, 'attempt' => $attempt->getKey()])->with('status', 'Quiz attempt started.');
    }

    public function submitQuizAttempt(Request $request, int $attempt, QuizService $quizzes): RedirectResponse
    {
        $user = $this->studentUser($request, ['student.online_examination.view', 'lms.view']);
        $this->authorizeAny($user, ['student.online_examination.view', 'lms.submit']);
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

    /**
     * @param  list<string>  $permissions
     */
    private function studentUser(Request $request, array $permissions): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->getAttribute('role') === 'student', 403, 'Only student accounts can access learner LMS actions.');
        abort_unless(collect($permissions)->contains(fn (string $permission): bool => $this->permissions->allowsAnyScope($user, $permission)), 403, 'Permission denied.');

        return $user;
    }

    private function school(User $user): School
    {
        $student = Student::query()->where('user_id', $user->getKey())->with('school')->firstOrFail();
        $school = $student->getRelationValue('school');
        abort_unless($school instanceof School, 404, 'Student school workspace is unavailable.');

        return $school;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function authorizeAny(User $user, array $permissions): void
    {
        abort_unless(collect($permissions)->contains(fn (string $permission): bool => $this->permissions->allowsAnyScope($user, $permission)), 403, 'Permission denied.');
    }

    /** @return array<int, UploadedFile> */
    private function uploadedFiles(Request $request): array
    {
        $files = $request->file('attachments', []);

        return is_array($files) ? array_values($files) : [];
    }
}
