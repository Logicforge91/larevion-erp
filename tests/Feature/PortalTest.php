<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_parent_portal_renders_selected_child_summary_and_quick_access(): void
    {
        $this->signInAs('parent');

        $this->get('/parent-portal')
            ->assertSuccessful()
            ->assertSee('Parent Portal', false)
            ->assertSee('Selected child', false)
            ->assertSee('Student A', false)
            ->assertSee('Class 10 – Section A', false)
            ->assertSee('No activity recorded', false)
            ->assertSee('Quick access', false)
            ->assertSee('Fees', false)
            ->assertSee('Results', false)
            ->assertSee('Bus', false)
            ->assertSee('Leave', false)
            ->assertSee('Notices', false)
            ->assertSee('Store', false)
            ->assertSee('Home', false)
            ->assertSee('Activity', false)
            ->assertSee('Inbox', false)
            ->assertSee('Profile', false);
    }

    public function test_student_portal_renders_learning_dashboard_and_classes(): void
    {
        $this->signInAs('student');

        $this->get('/student-portal')
            ->assertSuccessful()
            ->assertSee('Student Portal', false)
            ->assertSee('Good morning', false)
            ->assertSee("Today's classes", false)
            ->assertSee('No classes scheduled today', false)
            ->assertSee('Learning', false)
            ->assertSee('Homework', false)
            ->assertSee('Courses', false)
            ->assertSee('Exams', false)
            ->assertSee('Library', false);
    }

    public function test_teacher_portal_renders_schedule_and_teaching_actions(): void
    {
        $this->signInAs('teacher');

        $this->get('/teacher-portal')
            ->assertSuccessful()
            ->assertSee('Teacher Portal', false)
            ->assertSee("Today's classes", false)
            ->assertSee('No classes scheduled today', false)
            ->assertSee('Attendance', false)
            ->assertSee('Homework', false)
            ->assertSee('Marks', false)
            ->assertSee('Messages', false);
    }

    public function test_parent_portal_exposes_all_requested_screens(): void
    {
        $this->signInAs('parent');

        foreach ([
            'child-profile' => 'Child profile',
            'attendance' => 'Attendance',
            'fees' => 'Fees',
            'examination' => 'Examination',
            'homework' => 'Homework',
            'transport' => 'Transport',
            'leave' => 'Leave',
            'communication' => 'Communication',
            'marketplace' => 'Marketplace',
            'profile' => 'Profile',
        ] as $screen => $title) {
            $this->get('/parent-portal/'.$screen)
                ->assertSuccessful()
                ->assertSee($title, false)
                ->assertSee('Parent Portal', false);
        }
    }

    public function test_parent_portal_screen_details_are_actionable(): void
    {
        $this->signInAs('parent');

        $this->get('/parent-portal/attendance')
            ->assertSee('Monthly view', false)
            ->assertSee('Absence history', false)
            ->assertSee(now()->format('F Y'), false);

        $this->get('/parent-portal/fees')
            ->assertSee('Pending invoices', false)
            ->assertSee('Make payment', false)
            ->assertSee('No fee invoices', false);

        $this->get('/parent-portal/examination')
            ->assertSee('Exam schedule', false)
            ->assertSee('Subject marks', false)
            ->assertSee('Report cards', false);

        $this->get('/parent-portal/homework')
            ->assertSee('Homework tracker', false)
            ->assertSee('Not submitted', false)
            ->assertSee('Submitted', false);

        $this->get('/parent-portal/transport')
            ->assertSee('Authorized tracking', false)
            ->assertSee('No route assigned', false);

        $this->get('/parent-portal/leave')
            ->assertSee('Apply for leave', false)
            ->assertSee('Leave applications', false)
            ->assertSee('No leave requests', false);

        $this->get('/parent-portal/communication')
            ->assertSee('Messages', false)
            ->assertSee('No notices published', false)
            ->assertSee('Book a meeting', false);

        $this->get('/parent-portal/marketplace')
            ->assertSee('School essentials', false)
            ->assertSee('View cart', false)
            ->assertSee('No products available', false)
            ->assertSee('No order history', false);

        $this->get('/parent-portal/profile')
            ->assertSee('Contact information', false)
            ->assertSee('Notification preferences', false)
            ->assertSee('Attendance alerts', false);
    }

    public function test_student_portal_exposes_all_requested_screens(): void
    {
        $this->signInAs('student');

        foreach ([
            'timetable' => 'Timetable',
            'homework' => 'Homework',
            'assignment-submission' => 'Submit assignment',
            'courses' => 'Courses',
            'study-materials' => 'Study materials',
            'online-examination' => 'Online examination',
            'results' => 'Results',
            'library' => 'Library',
            'calendar' => 'Calendar',
            'notifications' => 'Notifications',
            'profile' => 'Profile',
        ] as $screen => $title) {
            $this->get('/student-portal/'.$screen)
                ->assertSuccessful()
                ->assertSee($title, false)
                ->assertSee('Student Portal', false);
        }
    }

    public function test_student_learning_screens_are_actionable(): void
    {
        $this->signInAs('student');

        $this->get('/student-portal/homework')
            ->assertSee('Pending', false)
            ->assertSee('Submitted', false)
            ->assertSee('Evaluated', false)
            ->assertSee('No homework assigned', false);

        $this->get('/student-portal/assignment-submission')
            ->assertSee('Upload work', false)
            ->assertSee('Ready to submit?', false)
            ->assertSee('Submit assignment', false);

        $this->get('/student-portal/online-examination')
            ->assertSee('Instructions', false)
            ->assertSee('No active examination', false);

        $this->get('/student-portal/results')
            ->assertSee('Marks and feedback', false)
            ->assertSee('No results published', false);

        $this->get('/student-portal/library')
            ->assertSee('Recommended books', false)
            ->assertSee('Issued books', false)
            ->assertSee('No library books found', false)
            ->assertSee('No issued books', false);
    }

    public function test_teacher_portal_exposes_all_requested_screens(): void
    {
        $this->signInAs('teacher');

        foreach ([
            'my-classes' => 'My classes',
            'student-list' => 'Student list',
            'attendance' => 'Attendance',
            'homework' => 'Homework',
            'lesson-planning' => 'Lesson planning',
            'timetable' => 'Timetable',
            'marks-entry' => 'Marks entry',
            'leave' => 'Leave',
            'communication' => 'Communication',
            'payslips' => 'Payslips',
            'profile' => 'Profile',
        ] as $screen => $title) {
            $this->get('/teacher-portal/'.$screen)
                ->assertSuccessful()
                ->assertSee($title, false)
                ->assertSee('Teacher Portal', false);
        }
    }

    public function test_teacher_workflows_are_actionable(): void
    {
        $this->signInAs('teacher');

        $this->get('/teacher-portal/attendance')
            ->assertSee('Mark attendance', false)
            ->assertSee('Mark all present', false)
            ->assertSee('Submit attendance', false);

        $this->get('/teacher-portal/homework')
            ->assertSee('Create homework', false)
            ->assertSee('Review pending', false)
            ->assertSee('No homework records', false);

        $this->get('/teacher-portal/marks-entry')
            ->assertSee('Marks grid', false)
            ->assertSee('Validate entries', false)
            ->assertSee('Submit for verification', false);

        $this->get('/teacher-portal/payslips')
            ->assertSee('Salary history', false)
            ->assertSee('No payslips available', false)
            ->assertSee('Download', false);
    }
}
