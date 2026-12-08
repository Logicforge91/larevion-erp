<?php

namespace App\Http\Controllers;

use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation, private readonly SchoolWorkspace $workspace) {}

    public static function modules(): array
    {
        return ['front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms', 'communication', 'health', 'events', 'certificates', 'id-cards', 'reports', 'help-desk', 'settings'];
    }

    public function index(string $module): View { return $this->render($module, $this->moduleConfig($module)['default']); }

    public function show(string $module, string $screen): View { return $this->render($module, $screen); }

    private function render(string $module, string $screen): View
    {
        $config = $this->moduleConfig($module);
        abort_unless(isset($config['screens'][$screen]), 404);
        return view('operations.index', ['school' => $this->workspace->current(), 'module' => $module, 'screen' => $screen, 'moduleConfig' => $config, 'screenConfig' => $config['screens'][$screen], 'stats' => $this->stats($module), 'columns' => $this->columns($module), 'rows' => [], 'fields' => $this->fields($module, $screen), 'detailBlocks' => $this->detailBlocks($module, $screen), 'reportCategories' => [], 'reportFilters' => [], 'settingsSections' => [], 'permissionMatrix' => [], 'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()), 'activeSidebarKey' => $module === 'payroll' ? 'hr' : $module]);
    }

    private function moduleConfig(string $module): array
    {
        $catalog = [
            'front-office' => ['label' => 'Front Office', 'icon' => 'briefcase', 'default' => 'enquiries', 'screens' => ['enquiries' => 'Enquiries', 'visitors' => 'Visitors', 'appointments' => 'Appointments', 'complaints' => 'Complaints', 'correspondence' => 'Correspondence', 'pickup-authorization' => ['Pickup authorization', 'workflow']]],
            'hr' => ['label' => 'HR', 'icon' => 'users', 'default' => 'employee-list', 'screens' => ['employee-list' => 'Employee list', 'create-employee' => ['Create employee', 'form'], 'employee-profile' => ['Employee profile', 'detail'], 'departments' => 'Departments', 'designations' => 'Designations', 'recruitment' => ['Recruitment', 'workflow'], 'leave' => 'Leave', 'offboarding' => ['Offboarding', 'workflow']]],
            'payroll' => ['label' => 'Payroll', 'icon' => 'calculator', 'default' => 'salary-structure', 'screens' => ['salary-structure' => 'Salary structure', 'payroll-run' => ['Payroll run', 'workflow'], 'deductions' => 'Deductions', 'approvals' => 'Approvals', 'payslip' => ['Payslip', 'detail'], 'payment-history' => 'Payment history']],
            'library' => ['label' => 'Library', 'icon' => 'book', 'default' => 'catalogue', 'screens' => ['catalogue' => 'Book catalogue', 'add-book' => ['Add book', 'form'], 'book-copies' => 'Book copies', 'issue' => ['Issue', 'form'], 'return' => ['Return', 'workflow'], 'reservation' => 'Reservation', 'overdue' => 'Overdue', 'stock-verification' => ['Stock verification', 'workflow']]],
            'transport' => ['label' => 'Transport', 'icon' => 'branch', 'default' => 'vehicles', 'screens' => ['vehicles' => 'Vehicle list', 'drivers' => 'Driver list', 'route-builder' => ['Route builder', 'workflow'], 'stops' => 'Stops', 'allocation' => 'Allocation', 'authorized-tracking' => ['Authorized tracking', 'detail'], 'maintenance' => 'Maintenance']],
            'hostel' => ['label' => 'Hostel', 'icon' => 'school', 'default' => 'hostels', 'screens' => ['hostels' => 'Hostel list', 'room-layout' => ['Room layout', 'detail'], 'bed-availability' => 'Bed availability', 'allocation' => ['Allocation', 'form'], 'attendance' => 'Attendance', 'mess' => 'Mess', 'complaints' => 'Complaints']],
            'inventory' => ['label' => 'Inventory', 'icon' => 'store', 'default' => 'items', 'screens' => ['items' => 'Items', 'categories' => 'Categories', 'warehouses' => 'Warehouses', 'stock-movements' => 'Stock movements', 'purchase-orders' => 'Purchase orders', 'goods-receipts' => ['Goods receipts', 'workflow'], 'assets' => 'Assets']],
            'lms' => ['label' => 'LMS', 'icon' => 'report', 'default' => 'courses', 'screens' => ['courses' => 'Courses', 'lessons' => 'Lessons', 'study-materials' => 'Study materials', 'homework' => 'Homework', 'quizzes' => 'Quizzes', 'question-bank' => 'Question bank', 'submissions' => 'Submissions']],
            'communication' => ['label' => 'Communication', 'icon' => 'bell', 'default' => 'announcements', 'screens' => ['announcements' => 'Announcements', 'inbox' => 'Inbox', 'compose' => ['Compose', 'form'], 'templates' => 'Templates', 'scheduled-messages' => 'Scheduled messages', 'delivery-history' => 'Delivery history']],
            'health' => ['label' => 'Health records', 'icon' => 'report', 'default' => 'student-profile', 'screens' => ['student-profile' => ['Restricted student health profile', 'detail'], 'emergency-contacts' => 'Emergency contacts', 'incidents' => 'Incident records']],
            'events' => ['label' => 'Events', 'icon' => 'calendar', 'default' => 'calendar', 'screens' => ['calendar' => ['Calendar', 'calendar'], 'create-event' => ['Create event', 'form'], 'participants' => 'Participants', 'attendance' => 'Attendance']],
            'certificates' => ['label' => 'Certificates', 'icon' => 'graduation', 'default' => 'templates', 'screens' => ['templates' => ['Template builder', 'form'], 'student-selection' => 'Student selection', 'preview' => ['Preview', 'detail'], 'generation' => ['Generation', 'workflow']]],
            'id-cards' => ['label' => 'ID cards', 'icon' => 'student', 'default' => 'templates', 'screens' => ['templates' => ['Template builder', 'form'], 'bulk-generation' => ['Bulk generation', 'workflow'], 'printing' => ['Printing', 'detail']]],
            'reports' => ['label' => 'Reports', 'icon' => 'chart', 'default' => 'categories', 'screens' => ['categories' => 'Report categories', 'filters' => ['Filters', 'form'], 'student-reports' => 'Student Reports', 'attendance-reports' => 'Attendance Reports', 'academic-reports' => 'Academic Reports', 'financial-reports' => 'Financial Reports', 'hr-payroll' => 'HR & Payroll', 'transport-reports' => 'Transport Reports', 'inventory-reports' => 'Inventory Reports', 'vendor-reports' => 'Vendor Reports', 'preview' => ['Preview', 'detail'], 'export' => ['PDF and Excel export', 'workflow']]],
            'help-desk' => ['label' => 'Help desk', 'icon' => 'question', 'default' => 'tickets', 'screens' => ['tickets' => 'Ticket list', 'create-ticket' => ['Create ticket', 'form'], 'replies' => ['Replies', 'detail'], 'attachments' => 'Attachments', 'resolution' => ['Resolution', 'workflow']]],
            'settings' => ['label' => 'Settings', 'icon' => 'settings', 'default' => 'profile', 'screens' => ['profile' => ['Profile', 'form'], 'branding' => ['Branding', 'form'], 'branches' => 'Branch management', 'academic' => 'Academic settings', 'general' => 'General settings', 'roles-permissions' => 'Roles & permissions', 'roles' => 'Roles', 'permissions' => 'Permissions', 'users' => 'User management', 'payment' => 'Payment settings', 'notifications' => 'Notification settings', 'documents' => 'Document templates', 'custom-fields' => 'Custom fields', 'subscription' => 'Subscription', 'security' => 'Security', 'data-management' => 'Data management', 'audit-logs' => 'Audit logs', 'integrations' => 'Integrations']],
        ];
        abort_unless(isset($catalog[$module]), 404);
        $catalog[$module]['screens'] = collect($catalog[$module]['screens'])->mapWithKeys(fn ($screen, $key) => [$key => is_array($screen) ? self::screen($screen[0], $screen[1]) : self::screen($screen)])->all();
        return $catalog[$module];
    }

    private static function screen(string $label, string $kind = 'list'): array
    {
        return ['label' => $label, 'title' => $label, 'kind' => $kind, 'action' => match ($kind) { 'form' => 'Save changes', 'detail' => 'Edit record', 'workflow' => 'Continue workflow', 'calendar' => 'Create event', default => 'Add record' }, 'description' => 'Manage this module with permission-aware workflows and live school data.'];
    }

    private function stats(string $module): array
    {
        $labels = ['Total records', 'Active records', 'Pending records', 'Completed records'];
        return array_map(fn ($label, $index) => ['label' => $label, 'value' => '0', 'hint' => 'No records available', 'icon' => ['users', 'report', 'check', 'chart'][$index], 'tone' => ['indigo', 'green', 'orange', 'blue'][$index]], $labels, array_keys($labels));
    }

    private function columns(string $module): array
    {
        return [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']];
    }

    private function fields(string $module, string $screen): array
    {
        return [['label' => 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name'], ['label' => 'Owner or audience', 'type' => 'text', 'placeholder' => 'Select or enter an owner'], ['label' => 'Effective date', 'type' => 'date', 'placeholder' => 'Select a date'], ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending approval']], ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting context']];
    }

    private function detailBlocks(string $module, string $screen): array
    {
        return [['label' => 'Record', 'value' => ucfirst(str_replace('-', ' ', $screen))], ['label' => 'Owner', 'value' => 'School operations team'], ['label' => 'Last updated', 'value' => '—'], ['label' => 'Audit trail', 'value' => 'Available to permitted users']];
    }
}
