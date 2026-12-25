<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lms_screens_use_dedicated_workflows(): void
    {
        [, , $admin] = $this->workspace();

        $this->actingAs($admin)
            ->get(route('school-admin.lms.screen', ['screen' => 'courses']))
            ->assertOk()
            ->assertSee('Create course')
            ->assertSee('Course catalogue')
            ->assertDontSee('Add courses');

        $this->actingAs($admin)
            ->get(route('school-admin.lms.screen', ['screen' => 'question-bank']))
            ->assertOk()
            ->assertSee('Create question bank');
    }

    public function test_admin_can_create_lesson_and_publish_course_from_the_web_workflow(): void
    {
        [$tenant, $school, $admin] = $this->workspace();

        $courseResponse = $this->actingAs($admin)->post(route('school-admin.lms.courses.store'), [
            'title' => 'Grade 8 Mathematics',
            'code' => 'MATH-08',
            'visibility' => 'school',
        ]);

        $courseResponse->assertRedirect(route('school-admin.lms.screen', ['screen' => 'courses']));
        $course = Course::query()->where('school_id', $school->id)->where('code', 'MATH-08')->firstOrFail();

        $this->actingAs($admin)->post(route('school-admin.lms.lessons.store'), [
            'course_id' => $course->id,
            'module_title' => 'Algebra basics',
            'title' => 'Linear equations',
            'lesson_type' => 'text',
            'content' => 'Solve equations using inverse operations.',
        ])->assertRedirect(route('school-admin.lms.screen', ['screen' => 'lessons']));

        $this->assertDatabaseHas('lessons', [
            'school_id' => $school->id,
            'course_id' => $course->id,
            'title' => 'Linear equations',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->post(route('school-admin.lms.courses.publish', ['course' => $course->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'tenant_id' => $tenant->id,
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('lessons', [
            'course_id' => $course->id,
            'title' => 'Linear equations',
            'status' => 'published',
        ]);
        $this->assertSame(1, Lesson::query()->where('course_id', $course->id)->count());
    }

    /** @return array{0: Tenant, 1: School, 2: User} */
    private function workspace(): array
    {
        $tenant = Tenant::create([
            'name' => 'LMS Tenant',
            'slug' => 'lms-tenant',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'LMS Academy',
            'slug' => 'lms-academy',
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);
        $admin = User::forceCreate([
            'name' => 'LMS Admin',
            'email' => 'lms-admin@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'school_id' => null,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        return [$tenant, $school, $admin];
    }
}
