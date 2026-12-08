<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentTest extends TestCase
{
    public function test_student_management_screens_render(): void
    {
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
        $response = $this->get(route('school-admin.students.index'));

        $response->assertSuccessful();
        foreach (['Student A', 'ADM-001', '10-A', 'Student B', 'ADM-002', 'Student C', 'ADM-003', 'Student D', 'Transferred', 'Student E', 'Student F', 'Inactive', 'Showing', 'Reset filters'] as $content) {
            $response->assertSee($content, false);
        }
    }

    public function test_student_profile_exposes_all_requested_tabs(): void
    {
        $response = $this->get(route('school-admin.students.show', ['admissionNumber' => 'ADM-001']));

        $response->assertSuccessful();
        foreach (['Overview', 'Personal details', 'Guardian', 'Attendance', 'Academic', 'Examination', 'Fees', 'Documents', 'Transport', 'Hostel', 'Library', 'Activity', 'Student photo', 'ADM-001', '10-A', 'Roll number 01'] as $content) {
            $response->assertSee($content, false);
        }
    }
}
