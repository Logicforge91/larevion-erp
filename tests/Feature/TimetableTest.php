<?php

namespace Tests\Feature;

use Tests\TestCase;

class TimetableTest extends TestCase
{
    public function test_class_timetable_screens_render(): void
    {
        foreach ([route('school-admin.timetable.index'), route('school-admin.timetable.class')] as $url) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee('Class Timetable', false);
            $response->assertSee('Class 10 – Section A', false);
        }
    }

    public function test_class_timetable_exposes_scheduling_workflows(): void
    {
        $response = $this->get(route('school-admin.timetable.class'));

        $response->assertSuccessful();
        foreach (['9:00', 'Math', 'English', 'Science', 'Lunch', 'Computer', 'Drag a lesson', 'Teacher availability', 'Classrooms', 'Conflict warnings', 'Manage substitution', 'Preview', 'Print', 'PDF download', 'Publish timetable', 'Draft timetable'] as $content) {
            $response->assertSee($content, false);
        }
    }
}
