<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_student_management_screens_render(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            [route('school-admin.students.index'), 'Students'],
            [route('school-admin.students.create'), 'Add Student'],
            [route('school-admin.students.show', ['admissionNumber' => 'ADM-001']), 'Student A'],
        ];

        foreach ($screens as [$url, $heading]) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee($heading, false);
            $response->assertSee('Students', false);
        }
    }

    public function test_student_list_contains_the_six_demo_records_and_filters(): void
    {
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.students.index'));

        $response->assertSuccessful();
        foreach (['Student A', 'ADM-001', '10-A', 'Student B', 'ADM-002', 'Student C', 'ADM-003', 'Student D', 'Transferred', 'Student E', 'Student F', 'Inactive', 'Showing', 'Reset filters'] as $content) {
            $response->assertSee($content, false);
        }
    }

    public function test_school_admin_can_register_a_student_from_the_web_form(): void
    {
        $actor = User::query()->where('email', 'test@example.com')->firstOrFail();

        $response = $this->actingAs($actor)->post(route('school-admin.students.store'), [
            'first_name' => 'New',
            'last_name' => 'Learner',
            'date_of_birth' => '2014-05-10',
            'guardian_name' => 'New Guardian',
            'guardian_phone' => '+94 77 555 0101',
            'guardian_email' => 'guardian@example.com',
        ]);

        $response
            ->assertRedirect(route('school-admin.students.index'))
            ->assertSessionHas('status', 'Student registered successfully.');

        $student = Student::query()->where('first_name', 'New')->where('last_name', 'Learner')->firstOrFail();

        $this->assertSame($actor->school_id, $student->school_id);
        $this->assertNotEmpty($student->admission_number);
        $this->assertSame('New Guardian', $student->guardian_name);
        $this->assertDatabaseHas('student_status_histories', [
            'student_id' => $student->id,
            'to_status' => 'active',
        ]);
    }

    public function test_student_profile_exposes_all_requested_tabs(): void
    {
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.students.show', ['admissionNumber' => 'ADM-001']));

        $response->assertSuccessful();
        foreach (['Overview', 'Personal details', 'Guardian', 'Attendance', 'Academic', 'Examination', 'Fees', 'Documents', 'Transport', 'Hostel', 'Library', 'Activity', 'Student photo', 'ADM-001', '10-A', 'Roll number 01'] as $content) {
            $response->assertSee($content, false);
        }
    }
}
