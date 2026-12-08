<?php

namespace Tests\Feature;

use Tests\TestCase;

class SchoolAdminPortalTest extends TestCase
{
    public function test_the_school_admin_portal_exposes_the_complete_sidebar_navigation(): void
    {
        $response = $this->get('/school-admin');

        $response->assertSuccessful();
        $response->assertSee('School Admin · 3 branches', false);
        $response->assertSee('data-submenu-toggle', false);
        $response->assertSee('school-admin-submenu-dashboard', false);

        $content = preg_replace('/<a\s+class="skip-link"[^>]*>.*?<\/a>/s', '', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\bhref="#/i', $content);

        foreach ([
            'Dashboard', 'Overview', 'Quick actions',
            'Front Office', 'Enquiries', 'Visitors', 'Complaints', 'Appointments',
            'Admission', 'Applications', 'Registration', 'Approvals',
            'Students', 'Student List', 'Promotion', 'ID Cards', 'Certificates',
            'Academics', 'Classes', 'Sections', 'Subjects', 'Academic Year',
            'Attendance', 'Student Attendance', 'Staff Attendance', 'Leave',
            'Timetable', 'Class Timetable', 'Teacher Timetable', 'Substitution',
            'Examinations', 'Exams', 'Marks', 'Grades', 'Results', 'Report Cards',
            'Fees &amp; Finance', 'Fee Structure', 'Collection', 'Invoices', 'Expenses',
            'HR &amp; Payroll', 'Employees', 'Departments', 'Salary',
            'Library', 'Books', 'Issue', 'Return', 'Fines',
            'Transport', 'Vehicles', 'Drivers', 'Routes', 'Allocation',
            'Hostel', 'Hostels', 'Rooms', 'Beds',
            'Inventory', 'Items', 'Stock', 'Suppliers', 'Purchase Orders',
            'LMS', 'Courses', 'Lessons', 'Homework', 'Quizzes',
            'Communication', 'Announcements', 'Messages', 'Notifications',
            'Marketplace', 'Vendors', 'Products', 'Orders',
            'Reports', 'Academic', 'Financial', 'Operational',
            'Settings', 'School Profile', 'Branding', 'Permissions',
        ] as $label) {
            $response->assertSee($label, false);
        }
    }
}
