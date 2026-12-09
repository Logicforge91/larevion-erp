<?php

namespace Tests\Feature;

use App\Events\CoursePublished;
use App\Events\LessonCompleted;
use App\Events\QuizSubmitted;
use App\Jobs\SendCourseNotification;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LmsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_progress_and_automatic_quiz_lifecycle_is_tenant_scoped(): void
    {
        [$tenant, $school, $admin] = $this->createWorkspace('lms');
        $studentUser = $this->createMember($tenant, $school, 'student');
        $student = $school->students()->create([
            'user_id' => $studentUser->id, 'admission_number' => 'LMS-001', 'first_name' => 'Asha', 'class_name' => 'Grade 5', 'status' => 'active',
        ]);
        Event::fake([CoursePublished::class, LessonCompleted::class, QuizSubmitted::class]);
        Queue::fake([SendCourseNotification::class]);

        $courseResponse = $this->actingAs($admin)->postJson('/api/v1/courses', [
            'title' => 'Mathematics Foundations', 'code' => 'MATH-FOUNDATIONS', 'description' => 'Core mathematics lessons.',
        ]);
        $courseResponse->assertCreated();
        $course = Course::query()->findOrFail($courseResponse->json('data.id'));

        $lessonResponse = $this->actingAs($admin)->postJson('/api/v1/courses/'.$course->id.'/lessons', [
            'title' => 'Numbers and operations', 'content' => 'Learn the four basic operations.', 'module_title' => 'Module 1',
        ]);
        $lessonResponse->assertCreated();
        $lessonId = $lessonResponse->json('data.id');

        $this->actingAs($admin)->postJson('/api/v1/courses/'.$course->id.'/publish')->assertOk();
        Event::assertDispatched(CoursePublished::class);
        Queue::assertPushed(SendCourseNotification::class, fn (SendCourseNotification $job): bool => $job->courseId === $course->id);
        $this->actingAs($admin)->postJson('/api/v1/courses/'.$course->id.'/enroll', ['student_id' => $student->id])->assertCreated();

        $this->actingAs($studentUser)->postJson('/api/v1/lessons/'.$lessonId.'/progress', ['progress_percent' => 100])->assertOk();
        Event::assertDispatched(LessonCompleted::class);
        $this->assertDatabaseHas('lesson_progress', ['lesson_id' => $lessonId, 'student_id' => $student->id, 'status' => 'completed']);

        $quizResponse = $this->actingAs($admin)->postJson('/api/v1/quizzes', [
            'course_id' => $course->id, 'title' => 'Operations quiz', 'attempts_allowed' => 2,
            'show_correct_answers' => true, 'questions' => [[
                'prompt' => 'What is 2 + 2?', 'question_type' => 'single_choice', 'marks' => 1, 'evaluation_mode' => 'automatic',
                'options' => [['option_text' => '3', 'is_correct' => false], ['option_text' => '4', 'is_correct' => true]],
            ]],
        ]);
        $quizResponse->assertCreated();
        $quizId = $quizResponse->json('data.id');
        $question = Question::query()->where('quiz_id', $quizId)->firstOrFail();
        $correctOption = QuestionOption::query()->where('question_id', $question->id)->where('is_correct', true)->firstOrFail();
        $this->actingAs($admin)->postJson('/api/v1/quizzes/'.$quizId.'/publish')->assertOk();

        $startResponse = $this->actingAs($studentUser)->postJson('/api/v1/quizzes/'.$quizId.'/attempts');
        $startResponse->assertCreated()->assertJsonMissingPath('quiz.questions.0.options.0.is_correct');
        $attemptId = $startResponse->json('data.id');
        $submitResponse = $this->actingAs($studentUser)->postJson('/api/v1/quiz-attempts/'.$attemptId.'/submit', [
            'answers' => [['question_id' => $question->id, 'selected_option_id' => $correctOption->id]],
        ]);
        $submitResponse->assertOk()->assertJsonPath('data.status', 'evaluated')->assertJsonPath('data.score', '1.00')->assertJsonPath('quiz.questions.0.options.1.is_correct', true);
        Event::assertDispatched(QuizSubmitted::class);

        [, , $otherAdmin] = $this->createWorkspace('other-lms');
        $this->actingAs($otherAdmin)->getJson('/api/v1/courses/'.$course->id)->assertNotFound();
    }

    public function test_manual_quiz_does_not_reveal_answers_until_evaluation(): void
    {
        [$tenant, $school, $admin] = $this->createWorkspace('manual-lms');
        $studentUser = $this->createMember($tenant, $school, 'student');
        $this->createStudent($school, $studentUser, 'LMS-002');
        $quizResponse = $this->actingAs($admin)->postJson('/api/v1/quizzes', [
            'title' => 'Written response quiz', 'show_correct_answers' => true, 'evaluation_policy' => 'manual', 'questions' => [[
                'prompt' => 'Explain one benefit of practice.', 'question_type' => 'essay', 'marks' => 5, 'evaluation_mode' => 'manual',
            ]],
        ]);
        $quizId = $quizResponse->json('data.id');
        $questionId = Question::query()->where('quiz_id', $quizId)->value('id');
        $this->actingAs($admin)->postJson('/api/v1/quizzes/'.$quizId.'/publish')->assertOk();
        $student = Student::query()->where('admission_number', 'LMS-002')->firstOrFail();
        $attempt = $this->actingAs($studentUser)->postJson('/api/v1/quizzes/'.$quizId.'/attempts')->json('data.id');
        $submit = $this->actingAs($studentUser)->postJson('/api/v1/quiz-attempts/'.$attempt.'/submit', [
            'answers' => [['question_id' => $questionId, 'answer_text' => 'Practice builds confidence.']],
        ]);
        $submit->assertOk()->assertJsonPath('data.status', 'submitted')->assertJsonMissingPath('quiz.questions.0.answer_key')->assertJsonMissingPath('data.answers.0.is_correct');
        $this->actingAs($admin)->postJson('/api/v1/quiz-attempts/'.$attempt.'/evaluate', [
            'answers' => [['question_id' => $questionId, 'marks_awarded' => 4, 'feedback' => 'Good explanation.']],
        ])->assertOk()->assertJsonPath('data.status', 'evaluated')->assertJsonPath('data.answers.0.is_correct', false);
        $this->assertDatabaseHas('quiz_answers', ['quiz_attempt_id' => $attempt, 'marks_awarded' => 4, 'evaluation_status' => 'graded']);
    }

    /** @return array{0: Tenant, 1: School, 2: User} */
    private function createWorkspace(string $prefix): array
    {
        $tenant = Tenant::query()->create(['name' => $prefix.' workspace', 'slug' => $prefix.'-'.fake()->unique()->slug(), 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => $prefix.' school', 'slug' => $prefix.'-'.fake()->unique()->slug(), 'status' => 'active']);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $admin->id, 'role' => 'school_admin', 'status' => 'active']);
        DB::table('subscriptions')->insert([
            'tenant_id' => $tenant->id, 'school_id' => $school->id, 'subscription_plan_id' => DB::table('subscription_plans')->where('code', 'starter')->value('id'),
            'billing_interval' => 'monthly', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$tenant, $school, $admin];
    }

    private function createMember(Tenant $tenant, School $school, string $role): User
    {
        $user = User::factory()->create(['school_id' => $school->id, 'role' => $role]);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role, 'status' => 'active']);

        return $user;
    }

    private function createStudent(School $school, User $user, string $admissionNumber): Student
    {
        return $school->students()->create(['user_id' => $user->id, 'admission_number' => $admissionNumber, 'first_name' => 'Student', 'class_name' => 'Grade 5', 'status' => 'active']);
    }
}
