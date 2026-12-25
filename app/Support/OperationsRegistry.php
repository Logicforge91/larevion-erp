<?php

namespace App\Support;

use App\Models\WorkspaceRecord;

class OperationsRegistry
{
    private static ?array $catalog = null;

    private static ?array $modules = null;

    private static ?array $specializedScreens = null;

    public static function modules(): array
    {
        return self::$modules ??= array_keys(self::catalog());
    }

    public static function moduleConfig(string $module): array
    {
        $catalog = self::catalog();
        abort_unless(isset($catalog[$module]), 404);

        return $catalog[$module];
    }

    private static function catalog(): array
    {
        return self::$catalog ??= self::buildCatalog();
    }

    private static function buildCatalog(): array
    {
        $catalog = [
            'front-office' => ['label' => 'Front Office', 'icon' => 'briefcase', 'default' => 'enquiries', 'screens' => ['enquiries' => 'Enquiries', 'visitors' => 'Visitors', 'appointments' => 'Appointments', 'complaints' => 'Complaints', 'correspondence' => 'Correspondence', 'pickup-authorization' => ['Pickup authorization', 'workflow']]],
            'hr' => ['label' => 'HR', 'icon' => 'users', 'default' => 'employee-list', 'screens' => ['employee-list' => 'Employee list', 'create-employee' => ['Create employee', 'form'], 'employee-profile' => ['Employee profile', 'detail'], 'departments' => 'Departments', 'designations' => 'Designations', 'onboarding' => 'Onboarding', 'recruitment' => ['Recruitment', 'workflow'], 'leave' => 'Leave requests', 'offboarding' => 'Offboarding']],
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
            'settings' => ['label' => 'Settings', 'icon' => 'settings', 'default' => 'profile', 'screens' => ['profile' => ['Profile', 'form'], 'branding' => ['Branding', 'form'], 'branches' => 'Branch management', 'academic' => 'Academic settings', 'general' => 'General settings', 'roles' => 'Roles', 'permissions' => 'Permissions', 'users' => 'User management', 'payment' => 'Payment settings', 'notifications' => 'Notification settings', 'documents' => 'Document templates', 'custom-fields' => 'Custom fields', 'subscription' => 'Subscription', 'security' => 'Security', 'data-management' => 'Data management', 'audit-logs' => 'Audit logs', 'integrations' => 'Integrations']],
        ];
        foreach ($catalog as $module => $config) {
            $catalog[$module]['screens'] = collect($config['screens'])->mapWithKeys(fn ($screen, $key) => [$key => is_array($screen) ? self::screen($screen[0], $screen[1]) : self::screen($screen)])->all();
        }

        return $catalog;
    }

    private static function screen(string $label, string $kind = 'list'): array
    {
        return ['label' => $label, 'title' => $label, 'kind' => $kind, 'action' => match ($kind) {
            'form' => 'Save changes', 'detail' => 'Edit record', 'workflow' => 'Continue workflow', 'calendar' => 'Create event', default => 'Add record'
        }, 'description' => 'Manage this module with permission-aware workflows and live school data.'];
    }

    public static function columns(string $module): array
    {
        return [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']];
    }

    public static function fields(string $module, string $screen): array
    {
        return [['label' => 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name'], ['label' => 'Owner or audience', 'type' => 'text', 'placeholder' => 'Select or enter an owner'], ['label' => 'Effective date', 'type' => 'date', 'placeholder' => 'Select a date'], ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending approval']], ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting context']];
    }

    /** @param array<string, mixed>|null $record */
    public static function detailBlocks(string $module, string $screen, ?array $record = null): array
    {
        return [
            ['label' => 'Record', 'value' => (string) ($record['name'] ?? ucfirst(str_replace('-', ' ', $screen)))],
            ['label' => 'Owner', 'value' => (string) ($record['owner'] ?? '—')],
            ['label' => 'Last updated', 'value' => (string) ($record['updated'] ?? '—')],
            ['label' => 'Status', 'value' => (string) ($record['status'] ?? 'No records yet')],
        ];
    }

    public static function usesGenericRecords(string $module, string $screen): bool
    {
        return ! in_array($module.'|'.$screen, self::specializedScreens(), true);
    }

    private static function specializedScreens(): array
    {
        return self::$specializedScreens ??= [
            'front-office|enquiries',
            'front-office|visitors',
            'front-office|appointments',
            'front-office|complaints',
            'front-office|correspondence',
            'front-office|pickup-authorization',
            'communication|announcements',
            'communication|inbox',
            'communication|compose',
            'communication|templates',
            'communication|scheduled-messages',
            'communication|delivery-history',
            'events|calendar',
            'events|create-event',
            'events|participants',
            'events|attendance',
            'health|student-profile',
            'health|emergency-contacts',
            'health|incidents',
            'help-desk|tickets',
            'help-desk|create-ticket',
            'help-desk|replies',
            'help-desk|attachments',
            'help-desk|resolution',
            'certificates|templates',
            'certificates|student-selection',
            'certificates|preview',
            'certificates|generation',
            'id-cards|templates',
            'id-cards|bulk-generation',
            'id-cards|printing',
            'hr|employee-list',
            'hr|create-employee',
            'hr|departments',
            'hr|employee-profile',
            'hr|designations',
            'hr|onboarding',
            'hr|recruitment',
            'hr|leave',
            'hr|offboarding',
            'settings|profile',
            'settings|branding',
            'settings|branches',
            'settings|academic',
            'settings|general',
            'settings|roles',
            'settings|permissions',
            'settings|users',
            'settings|notifications',
            'settings|security',
            'settings|audit-logs',
            'settings|payment',
            'settings|documents',
            'settings|custom-fields',
            'settings|subscription',
            'settings|data-management',
            'settings|integrations',
            'reports|categories',
            'reports|filters',
            'reports|student-reports',
            'reports|attendance-reports',
            'reports|academic-reports',
            'reports|financial-reports',
            'reports|hr-payroll',
            'reports|transport-reports',
            'reports|inventory-reports',
            'reports|vendor-reports',
            'reports|preview',
            'reports|export',
            'library|catalogue',
            'library|add-book',
            'library|book-copies',
            'library|issue',
            'library|return',
            'library|reservation',
            'library|overdue',
            'library|stock-verification',
            'transport|vehicles',
            'transport|drivers',
            'transport|route-builder',
            'transport|stops',
            'transport|allocation',
            'transport|authorized-tracking',
            'transport|maintenance',
            'payroll|salary-structure',
            'payroll|payroll-run',
            'payroll|deductions',
            'payroll|approvals',
            'payroll|payslip',
            'payroll|payment-history',
            'inventory|items',
            'inventory|categories',
            'inventory|warehouses',
            'inventory|stock-movements',
            'inventory|purchase-orders',
            'inventory|goods-receipts',
            'inventory|assets',
            'hostel|hostels',
            'hostel|room-layout',
            'hostel|bed-availability',
            'hostel|allocation',
            'hostel|attendance',
            'hostel|mess',
            'hostel|complaints',
            'lms|courses',
            'lms|lessons',
            'lms|study-materials',
            'lms|homework',
            'lms|quizzes',
            'lms|question-bank',
            'lms|submissions',
        ];
    }

    /**
     * @return list<string>
     */
    public static function recordStatuses(): array
    {
        return array_keys(WorkspaceRecord::STATUSES);
    }
}
