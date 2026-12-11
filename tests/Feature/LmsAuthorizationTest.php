<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Quiz;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CourseService;
use App\Services\QuizService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_only_sees_enrolled_published_courses_and_quizzes(): void
    {
        $tenant = Tenant::query()->create(['name' => 'LMS tenant', 'slug' => 'lms-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'role' => 'student']);
        $student = Student::query()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'admission_number' => 'LMS-001',
            'first_name' => 'LMS',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $enrolledCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'created_by' => $studentUser->id,
            'title' => 'Enrolled course',
            'code' => 'LMS-ENROLLED',
            'status' => 'published',
            'visibility' => 'private',
        ]);
        $unassignedCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'created_by' => $studentUser->id,
            'title' => 'Unassigned course',
            'code' => 'LMS-UNASSIGNED',
            'status' => 'published',
            'visibility' => 'school',
        ]);
        CourseEnrollment::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'course_id' => $enrolledCourse->id,
            'student_id' => $student->id,
            'enrolled_by' => $studentUser->id,
            'status' => 'active',
        ]);
        $enrolledQuiz = Quiz::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'course_id' => $enrolledCourse->id,
            'created_by' => $studentUser->id,
            'title' => 'Enrolled quiz',
            'status' => 'published',
        ]);
        Quiz::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'course_id' => $unassignedCourse->id,
            'created_by' => $studentUser->id,
            'title' => 'Unassigned quiz',
            'status' => 'published',
        ]);

        app(TenantContext::class)->set($tenant);

        $courses = app(CourseService::class)->paginateForViewer($school, $studentUser, [])->getCollection();
        $quizzes = app(QuizService::class)->paginateForViewer($school, $studentUser, [])->getCollection();

        $this->assertSame([$enrolledCourse->id], $courses->modelKeys());
        $this->assertSame([$enrolledQuiz->id], $quizzes->modelKeys());
    }

    public function test_student_cannot_open_a_published_course_without_enrollment(): void
    {
        $tenant = Tenant::query()->create(['name' => 'LMS detail tenant', 'slug' => 'lms-detail-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'role' => 'student']);
        Student::query()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'admission_number' => 'LMS-002',
            'first_name' => 'Detail',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'created_by' => $studentUser->id,
            'title' => 'Private course',
            'code' => 'LMS-PRIVATE',
            'status' => 'published',
            'visibility' => 'private',
        ]);

        app(TenantContext::class)->set($tenant);

        $this->expectException(ModelNotFoundException::class);

        app(CourseService::class)->findForViewer($school, $studentUser, $course->id);
    }
}
