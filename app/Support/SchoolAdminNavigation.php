<?php

namespace App\Support;

use Throwable;

class SchoolAdminNavigation
{
    private array $permissions = [
        'dashboard.view', 'front-office.view', 'admission.view', 'students.view', 'academics.view',
        'attendance.view', 'timetable.view', 'examinations.view', 'finance.view', 'hr.view',
        'library.view', 'transport.view', 'hostel.view', 'inventory.view', 'lms.view',
        'communication.view', 'health.view', 'events.view', 'certificates.view', 'id-cards.view',
        'documents.view', 'documents.upload', 'documents.verify', 'documents.manage_templates', 'documents.export', 'certificates.generate',
        'payroll.view', 'marketplace.view', 'reports.view', 'help-desk.view', 'settings.view',
    ];

    private array $modules = [
        'core', 'front-office', 'admission', 'students', 'academics', 'attendance', 'timetable',
        'examinations', 'finance', 'hr', 'library', 'transport', 'hostel', 'inventory', 'lms',
        'communication', 'health', 'events', 'certificates', 'id-cards', 'payroll', 'marketplace',
        'reports', 'help-desk', 'settings',
    ];

    public function groups(): array
    {
        $item = fn (string $label, string $section, string $permission, string $module): array => [
            'label' => $label,
            'href' => route('school-admin.dashboard', ['section' => $section]),
            'permission' => $permission,
            'module' => $module,
        ];
        $admissionItem = fn (string $label, string $route, array $parameters, string $permission): array => [
            'label' => $label,
            'href' => route($route, $parameters),
            'permission' => $permission,
            'module' => 'admission',
        ];
        $studentItem = fn (string $label, string $route, array $parameters, string $permission): array => [
            'label' => $label,
            'href' => route($route, $parameters),
            'permission' => $permission,
            'module' => 'students',
        ];
        $academicItem = fn (string $label, string $screen): array => [
            'label' => $label,
            'href' => route('school-admin.academics.screen', ['screen' => $screen]),
            'permission' => 'academics.view',
            'module' => 'academics',
        ];
        $attendanceItem = fn (string $label, string $screen): array => [
            'label' => $label,
            'href' => route('school-admin.attendance.screen', ['screen' => $screen]),
            'permission' => 'attendance.view',
            'module' => 'attendance',
        ];
        $timetableItem = fn (string $label): array => [
            'label' => $label,
            'href' => route('school-admin.timetable.class'),
            'permission' => 'timetable.view',
            'module' => 'timetable',
        ];
        $examinationItem = fn (string $label, string $screen): array => [
            'label' => $label,
            'href' => route('school-admin.examinations.screen', ['screen' => $screen]),
            'permission' => 'examinations.view',
            'module' => 'examinations',
        ];
        $financeItem = fn (string $label, string $screen): array => [
            'label' => $label,
            'href' => route('school-admin.finance.screen', ['screen' => $screen]),
            'permission' => 'finance.view',
            'module' => 'finance',
        ];
        $operationsItem = fn (string $label, string $module, string $screen, ?string $permission = null): array => [
            'label' => $label,
            'href' => route('school-admin.operations.screen', ['module' => $module, 'screen' => $screen]),
            'permission' => $permission ?? $module.'.view',
            'module' => $module,
        ];
        $group = function (string $label, string $key, string $icon, string $permission, string $module, array $children, ?string $href = null): array {
            return [
                'label' => $label,
                'items' => [[
                    'key' => $key,
                    'label' => $label,
                    'icon' => $icon,
                    'href' => $href ?? route('school-admin.dashboard', ['section' => $key]),
                    'permission' => $permission,
                    'module' => $module,
                    'children' => $children,
                ]],
            ];
        };

        return [
            $group('Dashboard', 'dashboard', 'grid', 'dashboard.view', 'core', [$item('Overview', 'overview', 'dashboard.view', 'core'), $item('Quick actions', 'quick-actions', 'dashboard.view', 'core')]),
            $group('Front Office', 'front-office', 'briefcase', 'front-office.view', 'front-office', [
                $operationsItem('Enquiries', 'front-office', 'enquiries'), $operationsItem('Visitors', 'front-office', 'visitors'),
                $operationsItem('Complaints', 'front-office', 'complaints'), $operationsItem('Appointments', 'front-office', 'appointments'),
                $operationsItem('Correspondence', 'front-office', 'correspondence'), $operationsItem('Pickup authorization', 'front-office', 'pickup-authorization'),
            ], route('school-admin.operations.index', ['module' => 'front-office'])),
            $group('Admission', 'admission', 'report', 'admission.view', 'admission', [
                $admissionItem('Enquiries', 'school-admin.admissions.screen', ['screen' => 'enquiries'], 'admission.view'),
                $admissionItem('Applications', 'school-admin.admissions.screen', ['screen' => 'applications'], 'admission.view'),
                $admissionItem('Registration', 'school-admin.admissions.create', [], 'admission.view'),
                $admissionItem('Approvals', 'school-admin.admissions.screen', ['screen' => 'approvals'], 'admission.view'),
            ], route('school-admin.admissions.index')),
            $group('Students', 'students', 'student', 'students.view', 'students', [
                $studentItem('Student List', 'school-admin.students.index', [], 'students.view'),
                $academicItem('Promotion', 'promotion'),
                ['label' => 'ID Cards & Certificates', 'href' => route('school-admin.documents.index'), 'permission' => 'documents.view', 'module' => 'certificates'],
            ], route('school-admin.students.index')),
            $group('Academics', 'academics', 'book', 'academics.view', 'academics', [
                $academicItem('Academic Year', 'academic-year'),
                $academicItem('Terms', 'terms'),
                $academicItem('Classes', 'classes'),
                $academicItem('Sections', 'sections'),
                $academicItem('Subjects', 'subjects'),
                $academicItem('Subject allocation', 'allocation'),
                $academicItem('Curriculum', 'curriculum'),
                $academicItem('Academic calendar', 'calendar'),
                $academicItem('Student promotion', 'promotion'),
            ], route('school-admin.academics.index')),
            $group('Attendance', 'attendance', 'check', 'attendance.view', 'attendance', [
                $attendanceItem('Student Attendance', 'student'),
                $attendanceItem('Daily Attendance', 'daily'),
                $attendanceItem('Monthly Attendance', 'monthly'),
                $attendanceItem('Staff Attendance', 'staff'),
                $attendanceItem('Correction Requests', 'corrections'),
                $attendanceItem('Leave Approvals', 'leave-approvals'),
                $attendanceItem('Attendance Reports', 'reports'),
                $attendanceItem('Parent Notification History', 'notification-history'),
            ], route('school-admin.attendance.index')),
            $group('Timetable', 'timetable', 'clock', 'timetable.view', 'timetable', [$timetableItem('Class Timetable'), ['label' => 'Teacher Timetable', 'href' => route('school-admin.timetable.teacher'), 'permission' => 'timetable.view', 'module' => 'timetable'], ['label' => 'Substitution', 'href' => route('school-admin.timetable.substitution'), 'permission' => 'timetable.view', 'module' => 'timetable']], route('school-admin.timetable.index')),
            $group('Examinations', 'examinations', 'graduation', 'examinations.view', 'examinations', [
                $examinationItem('Exams', 'dashboard'),
                $examinationItem('Create examination', 'create'),
                $examinationItem('Exam timetable', 'timetable'),
                $examinationItem('Marks', 'marks'),
                $examinationItem('Grades', 'grades'),
                $examinationItem('Marks verification', 'verification'),
                $examinationItem('Results', 'publishing'),
                $examinationItem('Report Cards', 'report-card'),
                $examinationItem('Performance report', 'performance'),
            ], route('school-admin.examinations.index')),
            $group('Fees & Finance', 'finance', 'calculator', 'finance.view', 'finance', [
                $financeItem('Fee Management', 'dashboard'),
                $financeItem('Fee categories', 'categories'),
                $financeItem('Fee Structure', 'structure'),
                $financeItem('Collection', 'collection'),
                $financeItem('Invoices', 'invoice'),
                $financeItem('Payment receipt', 'receipt'),
                $financeItem('Outstanding fees', 'outstanding'),
                $financeItem('Refund requests', 'refunds'),
                $financeItem('Scholarships', 'scholarships'),
                $financeItem('Income', 'income'),
                $financeItem('Expenses', 'expenses'),
                $financeItem('Accounts', 'accounts'),
                $financeItem('Bank reconciliation', 'reconciliation'),
                $financeItem('Financial reports', 'reports'),
            ], route('school-admin.finance.index')),
            $group('HR & Payroll', 'hr', 'users', 'hr.view', 'hr', [
                $operationsItem('Employees', 'hr', 'employee-list'), $operationsItem('Create employee', 'hr', 'create-employee'), $operationsItem('Employee profile', 'hr', 'employee-profile'),
                $operationsItem('Departments', 'hr', 'departments'), $operationsItem('Designations', 'hr', 'designations'), $operationsItem('Leave', 'hr', 'leave'), $operationsItem('Recruitment', 'hr', 'recruitment'), $operationsItem('Offboarding', 'hr', 'offboarding'),
                $operationsItem('Salary structure', 'payroll', 'salary-structure', 'payroll.view'), $operationsItem('Payroll run', 'payroll', 'payroll-run', 'payroll.view'), $operationsItem('Deductions', 'payroll', 'deductions', 'payroll.view'), $operationsItem('Approvals', 'payroll', 'approvals', 'payroll.view'), $operationsItem('Payslip', 'payroll', 'payslip', 'payroll.view'), $operationsItem('Payment history', 'payroll', 'payment-history', 'payroll.view'),
            ], route('school-admin.operations.index', ['module' => 'hr'])),
            $group('Library', 'library', 'book', 'library.view', 'library', [
                $operationsItem('Books', 'library', 'catalogue'), $operationsItem('Add book', 'library', 'add-book'), $operationsItem('Book copies', 'library', 'book-copies'), $operationsItem('Issue', 'library', 'issue'),
                $operationsItem('Return', 'library', 'return'), $operationsItem('Fines', 'library', 'overdue'),
                $operationsItem('Reservations', 'library', 'reservation'), $operationsItem('Stock verification', 'library', 'stock-verification'),
            ], route('school-admin.operations.index', ['module' => 'library'])),
            $group('Transport', 'transport', 'branch', 'transport.view', 'transport', [
                $operationsItem('Vehicles', 'transport', 'vehicles'), $operationsItem('Drivers', 'transport', 'drivers'),
                $operationsItem('Routes', 'transport', 'route-builder'), $operationsItem('Stops', 'transport', 'stops'), $operationsItem('Allocation', 'transport', 'allocation'),
                $operationsItem('Authorized tracking', 'transport', 'authorized-tracking'), $operationsItem('Maintenance', 'transport', 'maintenance'),
            ], route('school-admin.operations.index', ['module' => 'transport'])),
            $group('Hostel', 'hostel', 'school', 'hostel.view', 'hostel', [
                $operationsItem('Hostels', 'hostel', 'hostels'), $operationsItem('Rooms', 'hostel', 'room-layout'),
                $operationsItem('Beds', 'hostel', 'bed-availability'), $operationsItem('Students', 'hostel', 'allocation'), $operationsItem('Attendance', 'hostel', 'attendance'),
                $operationsItem('Mess', 'hostel', 'mess'), $operationsItem('Complaints', 'hostel', 'complaints'),
            ], route('school-admin.operations.index', ['module' => 'hostel'])),
            $group('Inventory', 'inventory', 'store', 'inventory.view', 'inventory', [
                $operationsItem('Items', 'inventory', 'items'), $operationsItem('Categories', 'inventory', 'categories'), $operationsItem('Warehouses', 'inventory', 'warehouses'), $operationsItem('Stock', 'inventory', 'stock-movements'),
                $operationsItem('Suppliers', 'inventory', 'suppliers'), $operationsItem('Purchase Orders', 'inventory', 'purchase-orders'),
                $operationsItem('Goods receipts', 'inventory', 'goods-receipts'), $operationsItem('Assets', 'inventory', 'assets'),
            ], route('school-admin.operations.index', ['module' => 'inventory'])),
            $group('LMS', 'lms', 'report', 'lms.view', 'lms', [
                $operationsItem('Courses', 'lms', 'courses'), $operationsItem('Lessons', 'lms', 'lessons'), $operationsItem('Study materials', 'lms', 'study-materials'),
                $operationsItem('Homework', 'lms', 'homework'), $operationsItem('Quizzes', 'lms', 'quizzes'),
                $operationsItem('Question bank', 'lms', 'question-bank'), $operationsItem('Submissions', 'lms', 'submissions'),
            ], route('school-admin.operations.index', ['module' => 'lms'])),
            $group('Communication', 'communication', 'bell', 'communication.view', 'communication', [
                $operationsItem('Announcements', 'communication', 'announcements'), $operationsItem('Messages', 'communication', 'inbox'),
                $operationsItem('Notifications', 'communication', 'delivery-history'), $operationsItem('Compose', 'communication', 'compose'),
                $operationsItem('Templates', 'communication', 'templates'), $operationsItem('Scheduled messages', 'communication', 'scheduled-messages'),
            ], route('school-admin.operations.index', ['module' => 'communication'])),
            $group('Health records', 'health', 'heart', 'health.view', 'health', [
                $operationsItem('Student health profile', 'health', 'student-profile'), $operationsItem('Emergency contacts', 'health', 'emergency-contacts'),
                $operationsItem('Incident records', 'health', 'incidents'),
            ], route('school-admin.operations.index', ['module' => 'health'])),
            $group('Events', 'events', 'calendar', 'events.view', 'events', [
                $operationsItem('Calendar', 'events', 'calendar'), $operationsItem('Create event', 'events', 'create-event'),
                $operationsItem('Participants', 'events', 'participants'), $operationsItem('Attendance', 'events', 'attendance'),
            ], route('school-admin.operations.index', ['module' => 'events'])),
            $group('Certificates', 'certificates', 'graduation', 'certificates.view', 'certificates', [
                ['label' => 'Document library', 'href' => route('school-admin.documents.index'), 'permission' => 'documents.view', 'module' => 'certificates'],
                ['label' => 'Templates & generation', 'href' => route('school-admin.documents.index'), 'permission' => 'certificates.view', 'module' => 'certificates'],
            ], route('school-admin.operations.index', ['module' => 'certificates'])),
            $group('ID cards', 'id-cards', 'student', 'id-cards.view', 'id-cards', [
                ['label' => 'Preview & bulk generation', 'href' => route('school-admin.documents.index', ['mode' => 'id-cards']), 'permission' => 'certificates.view', 'module' => 'id-cards'],
            ], route('school-admin.operations.index', ['module' => 'id-cards'])),
            $group('Marketplace', 'marketplace', 'marketplace', 'marketplace.view', 'marketplace', [$item('Vendors', 'marketplace-vendors', 'marketplace.view', 'marketplace'), $item('Products', 'products', 'marketplace.view', 'marketplace'), $item('Orders', 'orders', 'marketplace.view', 'marketplace')]),
            $group('Reports', 'reports', 'chart', 'reports.view', 'reports', [
                $operationsItem('Report Center', 'reports', 'categories'), $operationsItem('Student Reports', 'reports', 'student-reports'),
                $operationsItem('Attendance Reports', 'reports', 'attendance-reports'), $operationsItem('Academic Reports', 'reports', 'academic-reports'),
                $operationsItem('Financial Reports', 'reports', 'financial-reports'), $operationsItem('HR & Payroll', 'reports', 'hr-payroll'),
                $operationsItem('Transport Reports', 'reports', 'transport-reports'), $operationsItem('Inventory Reports', 'reports', 'inventory-reports'),
                $operationsItem('Vendor Reports', 'reports', 'vendor-reports'), $operationsItem('Operational', 'reports', 'categories'), $operationsItem('Filters & export', 'reports', 'filters'),
            ], route('school-admin.operations.index', ['module' => 'reports'])),
            $group('Help desk', 'help-desk', 'question', 'help-desk.view', 'help-desk', [
                $operationsItem('Ticket list', 'help-desk', 'tickets'), $operationsItem('Create ticket', 'help-desk', 'create-ticket'),
                $operationsItem('Replies', 'help-desk', 'replies'), $operationsItem('Attachments', 'help-desk', 'attachments'),
                $operationsItem('Resolution', 'help-desk', 'resolution'),
            ], route('school-admin.operations.index', ['module' => 'help-desk'])),
            $group('Settings', 'settings', 'settings', 'settings.view', 'settings', [
                $operationsItem('School Profile', 'settings', 'profile'), $operationsItem('Branding', 'settings', 'branding'),
                $operationsItem('Branch management', 'settings', 'branches'), $operationsItem('Academic settings', 'settings', 'academic'),
                $operationsItem('General settings', 'settings', 'general'), $operationsItem('Roles & permissions', 'settings', 'roles-permissions'),
                $operationsItem('Permissions', 'settings', 'roles-permissions'),
                $operationsItem('User management', 'settings', 'users'), $operationsItem('Payment settings', 'settings', 'payment'),
                $operationsItem('Notification settings', 'settings', 'notifications'), $operationsItem('Document templates', 'settings', 'documents'),
                $operationsItem('Custom fields', 'settings', 'custom-fields'), $operationsItem('Subscription', 'settings', 'subscription'),
                $operationsItem('Security', 'settings', 'security'), $operationsItem('Data management', 'settings', 'data-management'), $operationsItem('Integrations', 'settings', 'integrations'),
                $operationsItem('Audit logs', 'settings', 'audit-logs'),
            ], route('school-admin.operations.index', ['module' => 'settings'])),
        ];
    }

    public function visibleGroups(array $groups): array
    {
        $permissions = $this->permissionsForRole(auth()->user()?->role);
        $enabledModules = $this->enabledModules();
        $visible = fn (array $item): bool => in_array($item['permission'] ?? null, $permissions, true)
            && in_array($item['module'] ?? 'core', $this->modules, true)
            && ($enabledModules === null || in_array($item['module'] ?? 'core', $enabledModules, true));

        return array_values(array_filter(array_map(function (array $group) use ($visible): ?array {
            $items = [];
            foreach ($group['items'] as $item) {
                if (! $visible($item)) {
                    continue;
                }
                $item['children'] = array_values(array_filter($item['children'] ?? [], $visible));
                $items[] = $item;
            }

            return $items ? ['label' => $group['label'], 'items' => $items] : null;
        }, $groups)));
    }

    private function permissionsForRole(?string $role): array
    {
        if (! $role || in_array($role, ['super_admin', 'school_admin'], true)) {
            return $this->permissions;
        }

        return match ($role) {
            'principal' => array_values(array_filter($this->permissions, fn (string $permission): bool => ! in_array($permission, ['hr.view', 'payroll.view', 'settings.view', 'marketplace.view'], true))),
            'teacher' => array_values(array_filter($this->permissions, fn (string $permission): bool => in_array($permission, ['dashboard.view', 'students.view', 'academics.view', 'attendance.view', 'timetable.view', 'examinations.view', 'lms.view', 'communication.view', 'library.view', 'events.view', 'reports.view'], true))),
            'accountant' => array_values(array_filter($this->permissions, fn (string $permission): bool => in_array($permission, ['dashboard.view', 'finance.view', 'reports.view', 'communication.view', 'settings.view', 'documents.view', 'documents.upload', 'documents.export', 'certificates.view', 'certificates.generate'], true))),
            'hr' => array_values(array_filter($this->permissions, fn (string $permission): bool => in_array($permission, ['dashboard.view', 'hr.view', 'payroll.view', 'reports.view', 'communication.view', 'settings.view', 'documents.view', 'documents.upload', 'documents.verify', 'documents.export', 'certificates.view', 'certificates.generate'], true))),
            default => ['dashboard.view'],
        };
    }

    private function enabledModules(): ?array
    {
        try {
            $school = auth()->user()?->school;
            if (! $school) {
                return null;
            }

            $value = $school->settings()->where('key', 'subscription.modules')->value('value');
            $value = is_string($value) ? json_decode($value, true) : $value;
            $modules = is_array($value) ? ($value['enabled'] ?? $value) : null;

            return is_array($modules) && $modules !== [] ? array_values(array_filter($modules, 'is_string')) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
