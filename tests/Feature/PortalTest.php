<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_parent_portal_renders_selected_child_summary_and_quick_access(): void
    {
        $this->get('/parent-portal')
            ->assertSuccessful()
            ->assertSee('Parent Portal', false)
            ->assertSee('Selected child', false)
            ->assertSee('Student A', false)
            ->assertSee('Class 10 – Section A', false)
            ->assertSee('96%', false)
            ->assertSee('₹5,000', false)
            ->assertSee('4', false)
            ->assertSee('Latest grade', false)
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
        $this->get('/student-portal')
            ->assertSuccessful()
            ->assertSee('Student Portal', false)
            ->assertSee('Welcome back', false)
            ->assertSee('Ready to learn?', false)
            ->assertSee("Today's classes", false)
            ->assertSee('Mathematics', false)
            ->assertSee('9:00 AM', false)
            ->assertSee('Science', false)
            ->assertSee('10:00 AM', false)
            ->assertSee('English', false)
            ->assertSee('11:00 AM', false)
            ->assertSee('Learning', false)
            ->assertSee('Homework', false)
            ->assertSee('Courses', false)
            ->assertSee('Exams', false)
            ->assertSee('Library', false);
    }

    public function test_teacher_portal_renders_schedule_and_teaching_actions(): void
    {
        $this->get('/teacher-portal')
            ->assertSuccessful()
            ->assertSee('Teacher Portal', false)
            ->assertSee('Ms. Anjali Fernando', false)
            ->assertSee('Classes today', false)
            ->assertSee('168', false)
            ->assertSee('Pending tasks', false)
            ->assertSee("Today's classes", false)
            ->assertSee('Class 10-A', false)
            ->assertSee('Attendance', false)
            ->assertSee('Homework', false)
            ->assertSee('Marks', false)
            ->assertSee('Messages', false);
    }

    public function test_parent_portal_exposes_all_requested_screens(): void
    {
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
        $this->get('/parent-portal/attendance')
            ->assertSee('Monthly view', false)
            ->assertSee('Absence history', false)
            ->assertSee('October 2026', false);

        $this->get('/parent-portal/fees')
            ->assertSee('Pending invoices', false)
            ->assertSee('Make payment', false)
            ->assertSee('REC-2026-4471', false);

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
            ->assertSee('Route 04', false)
            ->assertSee('On route', false);

        $this->get('/parent-portal/leave')
            ->assertSee('Apply for leave', false)
            ->assertSee('Leave applications', false)
            ->assertSee('Pending approval', false);

        $this->get('/parent-portal/communication')
            ->assertSee('Messages', false)
            ->assertSee('School notices', false)
            ->assertSee('Book a meeting', false);

        $this->get('/parent-portal/marketplace')
            ->assertSee('School essentials', false)
            ->assertSee('View cart', false)
            ->assertSee('ORD-2026-2048', false);

        $this->get('/parent-portal/profile')
            ->assertSee('Contact information', false)
            ->assertSee('Notification preferences', false)
            ->assertSee('Attendance alerts', false);
    }

    public function test_student_portal_exposes_all_requested_screens(): void
    {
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
        $this->get('/student-portal/homework')
            ->assertSee('Pending', false)
            ->assertSee('Submitted', false)
            ->assertSee('Evaluated', false)
            ->assertSee('Build a simple model', false);

        $this->get('/student-portal/assignment-submission')
            ->assertSee('Upload work', false)
            ->assertSee('science-model-notes.pdf', false)
            ->assertSee('Submit assignment', false);

        $this->get('/student-portal/online-examination')
            ->assertSee('Instructions', false)
            ->assertSee('Time remaining', false)
            ->assertSee('Next question', false);

        $this->get('/student-portal/results')
            ->assertSee('Marks and feedback', false)
            ->assertSee('Mathematics', false)
            ->assertSee('Average score', false);

        $this->get('/student-portal/library')
            ->assertSee('Recommended books', false)
            ->assertSee('Issued books', false)
            ->assertSee('A Brief History of Time', false);
    }

    public function test_teacher_portal_exposes_all_requested_screens(): void
    {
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
        $this->get('/teacher-portal/attendance')
            ->assertSee('Mark attendance', false)
            ->assertSee('Mark all present', false)
            ->assertSee('Submit attendance', false);

        $this->get('/teacher-portal/homework')
            ->assertSee('Create homework', false)
            ->assertSee('Review pending', false)
            ->assertSee('Ready to evaluate', false);

        $this->get('/teacher-portal/marks-entry')
            ->assertSee('Marks grid', false)
            ->assertSee('Validate entries', false)
            ->assertSee('Submit for verification', false);

        $this->get('/teacher-portal/payslips')
            ->assertSee('Salary history', false)
            ->assertSee('October 2026', false)
            ->assertSee('Download', false);
    }
}
