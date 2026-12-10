<?php

namespace Tests\Feature;

use Tests\TestCase;

class TimetableTest extends TestCase
{
    public function test_class_timetable_screens_render(): void
    {
        $this->withoutMiddleware();

        foreach ([route('school-admin.timetable.index'), route('school-admin.timetable.class')] as $url) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee('Class Timetable', false);
            $response->assertSee('No timetable records found', false);
        }
    }

    public function test_class_timetable_exposes_scheduling_workflows(): void
    {
        $this->withoutMiddleware();

        $response = $this->get(route('school-admin.timetable.class'));

        $response->assertSuccessful();
        foreach (['Teacher availability', 'Classrooms', 'Conflict validation', 'Print schedule', 'No timetable records found', 'Configure periods and class subjects, then generate a draft.'] as $content) {
            $response->assertSee($content, false);
        }

        $response->assertSee('data-timetable-filter', false)
            ->assertSee('data-print-timetable', false);
        $response->assertDontSee('Class 10 – Section A', false);
        $response->assertDontSee('Math', false);
    }
}
