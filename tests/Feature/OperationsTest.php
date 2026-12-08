<?php

namespace Tests\Feature;

use Tests\TestCase;

class OperationsTest extends TestCase
{
    public function test_remaining_erp_modules_have_direct_screen_routes(): void
    {
        $modules = [
            'front-office' => ['enquiries' => 'Enquiries', 'visitors' => 'Visitors', 'appointments' => 'Appointments', 'complaints' => 'Complaints', 'correspondence' => 'Correspondence', 'pickup-authorization' => 'Pickup authorization'],
            'hr' => ['employee-list' => 'Employee list', 'create-employee' => 'Create employee', 'employee-profile' => 'Employee profile', 'departments' => 'Departments', 'designations' => 'Designations', 'recruitment' => 'Recruitment', 'leave' => 'Leave', 'offboarding' => 'Offboarding'],
            'payroll' => ['salary-structure' => 'Salary structure', 'payroll-run' => 'Payroll run', 'deductions' => 'Deductions', 'approvals' => 'Approvals', 'payslip' => 'Payslip', 'payment-history' => 'Payment history'],
            'library' => ['catalogue' => 'Book catalogue', 'add-book' => 'Add book', 'book-copies' => 'Book copies', 'issue' => 'Issue', 'return' => 'Return', 'reservation' => 'Reservation', 'overdue' => 'Overdue', 'stock-verification' => 'Stock verification'],
            'transport' => ['vehicles' => 'Vehicle list', 'drivers' => 'Driver list', 'route-builder' => 'Route builder', 'stops' => 'Stops', 'allocation' => 'Allocation', 'authorized-tracking' => 'Authorized tracking', 'maintenance' => 'Maintenance'],
            'hostel' => ['hostels' => 'Hostel list', 'room-layout' => 'Room layout', 'bed-availability' => 'Bed availability', 'allocation' => 'Allocation', 'attendance' => 'Attendance', 'mess' => 'Mess', 'complaints' => 'Complaints'],
            'inventory' => ['items' => 'Items', 'categories' => 'Categories', 'warehouses' => 'Warehouses', 'stock-movements' => 'Stock movements', 'purchase-orders' => 'Purchase orders', 'goods-receipts' => 'Goods receipts', 'assets' => 'Assets'],
            'lms' => ['courses' => 'Courses', 'lessons' => 'Lessons', 'study-materials' => 'Study materials', 'homework' => 'Homework', 'quizzes' => 'Quizzes', 'question-bank' => 'Question bank', 'submissions' => 'Submissions'],
            'communication' => ['announcements' => 'Announcements', 'inbox' => 'Inbox', 'compose' => 'Compose', 'templates' => 'Templates', 'scheduled-messages' => 'Scheduled messages', 'delivery-history' => 'Delivery history'],
            'health' => ['student-profile' => 'Restricted student health profile', 'emergency-contacts' => 'Emergency contacts', 'incidents' => 'Incident records'],
            'events' => ['calendar' => 'Calendar', 'create-event' => 'Create event', 'participants' => 'Participants', 'attendance' => 'Attendance'],
            'certificates' => ['templates' => 'Template builder', 'student-selection' => 'Student selection', 'preview' => 'Preview', 'generation' => 'Generation'],
            'id-cards' => ['templates' => 'Template builder', 'bulk-generation' => 'Bulk generation', 'printing' => 'Printing'],
            'reports' => ['categories' => 'Report categories', 'filters' => 'Filters', 'preview' => 'Preview', 'export' => 'PDF and Excel export'],
            'help-desk' => ['tickets' => 'Ticket list', 'create-ticket' => 'Create ticket', 'replies' => 'Replies', 'attachments' => 'Attachments', 'resolution' => 'Resolution'],
            'settings' => ['profile' => 'Profile', 'branding' => 'Branding', 'roles' => 'Roles', 'permissions' => 'Permissions', 'notifications' => 'Notifications', 'integrations' => 'Integrations'],
        ];

        foreach ($modules as $module => $screens) {
            $this->get('/school-admin/modules/'.$module)->assertSuccessful();

            foreach ($screens as $screen => $heading) {
                $this->get('/school-admin/modules/'.$module.'/'.$screen)
                    ->assertSuccessful()
                    ->assertSee($heading, false)
                    ->assertSee('school-admin-submenu-'.($module === 'payroll' ? 'hr' : $module), false);
            }
        }
    }

    public function test_remaining_screens_expose_the_requested_interaction_patterns(): void
    {
        $this->get('/school-admin/modules/hr/employee-list')->assertSee('Search employee list', false)->assertSee('Columns', false);
        $this->get('/school-admin/modules/payroll/payroll-run')->assertSee('workflow', false)->assertSee('Current queue', false);
        $this->get('/school-admin/modules/library/add-book')->assertSee('Supporting files', false)->assertSee('Save draft', false);
        $this->get('/school-admin/modules/transport/route-builder')->assertSee('Continue to review', false)->assertSee('In progress', false);
        $this->get('/school-admin/modules/health/student-profile')->assertSee('Restricted health record', false)->assertSee('Access is logged', false);
        $this->get('/school-admin/modules/events/calendar')->assertSee('October 2026', false)->assertSee('Upcoming events', false);
        $this->get('/school-admin/modules/reports/export')->assertSee('PDF', false)->assertSee('Excel', false);
        $this->get('/school-admin/modules/help-desk/tickets')->assertSee('Ticket list', false)->assertSee('Open tickets', false);
        $this->get('/school-admin/modules/settings/branding')->assertSee('Field visibility', false)->assertSee('School controls', false);
    }

    public function test_unknown_operation_screen_returns_not_found(): void
    {
        $this->get('/school-admin/modules/hr/not-a-screen')->assertNotFound();
    }
}
