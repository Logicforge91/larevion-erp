<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_academic_management_screens_render(): void
    {
        $this->signInAs('school_admin');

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
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'promotion']));

        $response->assertSuccessful();
        foreach (['Source class', 'Destination class', 'Promotion workflow', 'Eligibility', 'Review promotion'] as $content) {
            $response->assertSee($content, false);
        }

        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'curriculum']));
        foreach (['Overall completion', '0%', 'No curriculum units configured'] as $content) {
            $response->assertSee($content, false);
        }
    }
}
