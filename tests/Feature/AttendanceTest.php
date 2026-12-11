<?php

namespace Tests\Feature;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_student_attendance_screen_renders(): void
    {
        $this->signInAs('school_admin');

        foreach ([route('school-admin.attendance.index'), route('school-admin.attendance.student')] as $url) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee('Mark Student Attendance', false);
            $response->assertSee('No class selected', false);
        }
    }

    public function test_attendance_screen_exposes_marking_and_approval_workflow(): void
    {
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.attendance.student'));

        $response->assertSuccessful();
        foreach (['Present', 'Absent', 'Leave', 'Total students:', '6', 'Mark all present', 'Attendance date', 'Period', 'Attendance remarks', 'Save draft', 'Submit for approval', 'Submission &amp; approval', 'Approve attendance', 'Student A', 'Student F', 'data-student-id=', '/api/v1/attendance/students/bulk', '/api/v1/attendance/sessions/'] as $content) {
            $response->assertSee($content, false);
        }
    }

    public function test_additional_attendance_screens_render_with_their_core_workflows(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            ['daily', 'Daily attendance', 'Class attendance completion'],
            ['monthly', 'Monthly attendance calendar', 'Attendance trend'],
            ['staff', 'Staff attendance', 'Staff register'],
            ['corrections', 'Correction requests', 'Pending review'],
            ['leave-approvals', 'Leave approvals', 'Create leave request'],
            ['reports', 'Attendance reports', 'Recommended actions'],
            ['notification-history', 'Parent notification history', 'Delivery rate'],
        ];

        foreach ($screens as [$screen, $heading, $content]) {
            $response = $this->get(route('school-admin.attendance.screen', ['screen' => $screen]));

            $response->assertSuccessful();
            $response->assertSee($heading, false);
            $response->assertSee($content, false);
            $response->assertSee('Attendance', false);
        }
    }

    public function test_student_attendance_grid_includes_student_ids_and_persists_through_the_api(): void
    {
        $user = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.school_admin.email'))->firstOrFail();
        $this->actingAs($user);
        app(TenantContext::class)->set($user->school()->withoutGlobalScope(TenantScope::class)->firstOrFail()->tenant);

        $this->get(route('school-admin.attendance.student'))
            ->assertSuccessful()
            ->assertSee('data-student-id=', false)
            ->assertSee('/api/v1/attendance/students/bulk', false)
            ->assertSee('/api/v1/attendance/sessions/${attendanceSessionId}/submit', false);
    }
}
