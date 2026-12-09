<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExaminationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_examination_workflow_screens_are_route_backed(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            'dashboard' => 'Exam dashboard',
            'create' => 'Create examination',
            'timetable' => 'Exam timetable',
            'marks' => 'Marks entry',
            'grades' => 'Grade setup',
            'verification' => 'Marks verification',
            'publishing' => 'Result publishing',
            'report-card' => 'Report card',
            'performance' => 'Performance report',
        ];

        $this->get('/school-admin/examinations')->assertSuccessful()->assertSee('Exam dashboard', false);

        foreach ($screens as $screen => $heading) {
            $this->get('/school-admin/examinations/'.$screen)
                ->assertSuccessful()
                ->assertSee($heading, false)
                ->assertSee('school-admin-submenu-examinations', false);
        }
    }

    public function test_examination_screens_expose_the_requested_workflows(): void
    {
        $this->signInAs('school_admin');

        $this->get('/school-admin/examinations/dashboard')
            ->assertSee('Upcoming exams', false)
            ->assertSee('Pending marks', false)
            ->assertSee('Published results', false);

        $this->get('/school-admin/examinations/create')
            ->assertSee('Exam name', false)
            ->assertSee('Assessment details', false);

        $this->get('/school-admin/examinations/timetable')
            ->assertSee('Scheduled papers', false)
            ->assertSee('Drag-and-drop scheduling', false);

        $this->get('/school-admin/examinations/marks')
            ->assertSee('Student marks', false)
            ->assertSee('data-mark-input', false)
            ->assertSee('Submit for verification', false);

        $this->get('/school-admin/examinations/grades')
            ->assertSee('Grade points', false)
            ->assertSee('No grading bands configured.', false);

        $this->get('/school-admin/examinations/verification')
            ->assertSee('Pending review', false)
            ->assertSee('Verify selected', false);

        $this->get('/school-admin/examinations/publishing')
            ->assertSee('Preview', false)
            ->assertSee('Request approval', false)
            ->assertSee('Publish results', false);

        $this->get('/school-admin/examinations/report-card')
            ->assertSee('No student selected', false)
            ->assertSee('Principal’s remark', false)
            ->assertSee('Download PDF', false);

        $this->get('/school-admin/examinations/performance')
            ->assertSee('Subject-wise performance', false)
            ->assertSee('Student-wise performance', false)
            ->assertSee('Overall average', false);
    }
}
