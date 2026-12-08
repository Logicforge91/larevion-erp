<?php

namespace Tests\Feature;

use Tests\TestCase;

class AcademicTest extends TestCase
{
    public function test_academic_management_screens_render(): void
    {
        $screens = [
            [route('school-admin.academics.index'), 'Academic year'],
            [route('school-admin.academics.screen', ['screen' => 'terms']), 'Terms'],
            [route('school-admin.academics.screen', ['screen' => 'classes']), 'Classes'],
            [route('school-admin.academics.screen', ['screen' => 'sections']), 'Sections'],
            [route('school-admin.academics.screen', ['screen' => 'subjects']), 'Subjects'],
            [route('school-admin.academics.screen', ['screen' => 'allocation']), 'Subject allocation'],
            [route('school-admin.academics.screen', ['screen' => 'curriculum']), 'Curriculum'],
            [route('school-admin.academics.screen', ['screen' => 'calendar']), 'Academic calendar'],
            [route('school-admin.academics.screen', ['screen' => 'promotion']), 'Student promotion'],
        ];

        foreach ($screens as [$url, $heading]) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee($heading, false);
            $response->assertSee('Academics', false);
        }
    }

    public function test_academic_screens_expose_the_requested_management_data(): void
    {
        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'promotion']));

        $response->assertSuccessful();
        foreach (['Source class', 'Destination class', 'Student A', 'ADM-001', 'Eligibility', 'Review promotion'] as $content) {
            $response->assertSee($content, false);
        }

        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'curriculum']));
        foreach (['Mathematics', 'Science', 'English Language', 'Overall completion', '74%'] as $content) {
            $response->assertSee($content, false);
        }
    }
}
