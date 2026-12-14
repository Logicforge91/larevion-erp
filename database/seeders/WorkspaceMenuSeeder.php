<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleMenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkspaceMenuSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensurePermissionsViewPermission();

        $permissions = Permission::pluck('id', 'name');
        $globalRoles = Role::whereNull('tenant_id')->pluck('id', 'slug');

        $menuConfig = $this->getMenuConfig();

        foreach ($menuConfig as $roleSlug => $placements) {
            $roleId = $globalRoles[$roleSlug] ?? null;
            if (! $roleId) {
                continue;
            }

            foreach ($placements as $placement => $items) {
                foreach ($items as $position => $item) {
                    $menuItem = $this->createOrGetMenuItem($item, $permissions);
                    $this->assignToRole($menuItem->id, $roleId, $placement, $position, $item['primary'] ?? false);
                }
            }
        }
    }

    private function ensurePermissionsViewPermission(): void
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'permissions.view'],
            ['module' => 'permissions', 'action' => 'view', 'description' => 'View the permission catalogue and endpoint permission mappings.']
        );

        $rolesViewId = Permission::where('name', 'roles.view')->value('id');
        if ($rolesViewId) {
            $roleIds = DB::table('role_permissions')->where('permission_id', $rolesViewId)->pluck('role_id');
            foreach ($roleIds as $roleId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permission->id]);
            }
        }
    }

    private function createOrGetMenuItem(array $item, $permissions): MenuItem
    {
        $menuItemData = [
            'label' => $item['label'],
            'icon' => $item['icon'],
            'route' => $item['route'],
            'params' => $item['params'] ?? [],
            'portal' => $item['portal'] ?? null,
            'section' => $item['section'] ?? null,
            'parent_label' => $item['parent_label'] ?? null,
            'item_key' => $item['item_key'] ?? null,
            'permission_id' => ($item['permission'] ?? null) ? ($permissions[$item['permission']] ?? null) : null,
            'parent_id' => $item['parent_id'] ?? null,
            'is_active' => true,
            'sort_order' => $item['sort_order'] ?? 0,
        ];

        $existing = MenuItem::where('label', $item['label'])
            ->where('route', $item['route'])
            ->where('portal', $item['portal'] ?? null)
            ->first();

        if ($existing) {
            $existing->update($menuItemData);

            return $existing;
        }

        return MenuItem::create($menuItemData);
    }

    private function assignToRole(int $menuItemId, int $roleId, string $placement, int $position, bool $isPrimary): void
    {
        RoleMenuItem::updateOrCreate(
            ['role_id' => $roleId, 'menu_item_id' => $menuItemId, 'placement' => $placement],
            ['position' => $position, 'is_primary' => $isPrimary]
        );
    }

    private function getMenuConfig(): array
    {
        return [
            'super_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'platform'], 'sort_order' => 1],
                    ['label' => 'Schools & onboarding', 'icon' => 'school', 'route' => 'super-admin.schools', 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Onboard a school', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school'], 'sort_order' => 3],
                    ['label' => 'School approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals'], 'sort_order' => 4],
                    ['label' => 'Tenants', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'tenants'], 'sort_order' => 5],
                    ['label' => 'Branches', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'branches'], 'sort_order' => 6],
                    ['label' => 'Plans & pricing', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'plans'], 'sort_order' => 7],
                    ['label' => 'Subscriptions', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'subscriptions'], 'sort_order' => 8],
                    ['label' => 'Invoices', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'invoices'], 'sort_order' => 9],
                    ['label' => 'Transactions', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'transactions'], 'sort_order' => 10],
                    ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'coupons'], 'sort_order' => 11],
                    ['label' => 'Users', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'users'], 'sort_order' => 12],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'roles'], 'sort_order' => 13, 'permission' => 'roles.view', 'item_key' => 'roles'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'permissions'], 'sort_order' => 14, 'permission' => 'permissions.view', 'item_key' => 'permissions'],
                    ['label' => 'Support tickets', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'sort_order' => 15],
                    ['label' => 'Vendor approvals', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendor-approvals'], 'sort_order' => 16],
                    ['label' => 'Vendors', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendors'], 'sort_order' => 17],
                    ['label' => 'Products & orders', 'icon' => 'marketplace', 'route' => 'super-admin.module', 'params' => ['module' => 'products'], 'sort_order' => 18],
                    ['label' => 'Audit logs', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'audit-logs'], 'sort_order' => 19],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'notifications'], 'sort_order' => 20],
                    ['label' => 'Platform settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'sort_order' => 21],
                ],
                'quick_actions' => [
                    ['label' => 'Onboard school', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school'], 'sort_order' => 1],
                    ['label' => 'Review approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals'], 'sort_order' => 2],
                    ['label' => 'Open support queue', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'sort_order' => 3],
                ],
            ],
            'school_owner' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'sort_order' => 1],
                    ['label' => 'Approvals queue', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Campuses & branches', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 3],
                    ['label' => 'Operating reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 4],
                    ['label' => 'Users & leaders', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 5],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 6],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 7],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 8],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 9],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 10],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 11],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 12],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 13],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 14],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 15],
                    ['label' => 'Branding & settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 16],
                    ['label' => 'Audit & history', 'icon' => 'report', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 17],
                ],
                'quick_actions' => [
                    ['label' => 'Review approvals', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'sort_order' => 1],
                    ['label' => 'Operating reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 2],
                ],
            ],
            'school_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_admin'], 'sort_order' => 1],
                    ['label' => 'Admissions', 'icon' => 'report', 'route' => 'school-admin.admissions.index', 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index', 'sort_order' => 3],
                    ['label' => 'Guardians', 'icon' => 'heart', 'route' => 'school-admin.guardians.index', 'sort_order' => 4],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index', 'sort_order' => 5],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index', 'sort_order' => 6],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.index', 'sort_order' => 7],
                    ['label' => 'Examinations', 'icon' => 'chart', 'route' => 'school-admin.examinations.index', 'sort_order' => 8],
                    ['label' => 'Finance', 'icon' => 'calculator', 'route' => 'school-admin.finance.index', 'sort_order' => 9],
                    ['label' => 'Documents & certificates', 'icon' => 'report', 'route' => 'school-admin.documents.index', 'sort_order' => 10],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 11],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 12],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 13],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 14],
                    ['label' => 'Learning management', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'lms'], 'sort_order' => 15],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 16],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 17],
                    ['label' => 'Help desk', 'icon' => 'question', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'help-desk'], 'sort_order' => 18],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 19],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 20],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 21],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 22],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 23],
                    ['label' => 'Users & roles', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 24],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'roles'], 'sort_order' => 25, 'permission' => 'roles.view', 'item_key' => 'school-roles'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'permissions'], 'sort_order' => 26, 'permission' => 'permissions.view', 'item_key' => 'school-permissions'],
                    ['label' => 'Settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 27],
                ],
                'quick_actions' => [
                    ['label' => 'Add student', 'icon' => 'plus', 'route' => 'school-admin.students.create', 'sort_order' => 1],
                    ['label' => 'New enquiry', 'icon' => 'report', 'route' => 'school-admin.admissions.enquiries.create', 'sort_order' => 2],
                    ['label' => 'Mark attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.student', 'sort_order' => 3],
                    ['label' => 'New admission', 'icon' => 'plus', 'route' => 'school-admin.admissions.create', 'sort_order' => 4],
                ],
            ],
            'principal' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'principal'], 'sort_order' => 1],
                    ['label' => 'Exams & results', 'icon' => 'chart', 'route' => 'school-admin.examinations.index', 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index', 'sort_order' => 3],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index', 'sort_order' => 4],
                    ['label' => 'Attendance oversight', 'icon' => 'check', 'route' => 'school-admin.attendance.index', 'sort_order' => 5],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index', 'sort_order' => 6],
                    ['label' => 'Admissions review', 'icon' => 'report', 'route' => 'school-admin.admissions.screen', 'params' => ['screen' => 'approvals'], 'sort_order' => 7],
                    ['label' => 'Staff requests', 'icon' => 'users', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'sort_order' => 8],
                    ['label' => 'Notices', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 9],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 10],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 11],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 12],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 13],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 14],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 15],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 16],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 17],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 18],
                ],
                'quick_actions' => [
                    ['label' => 'Review results', 'icon' => 'chart', 'route' => 'school-admin.examinations.screen', 'params' => ['screen' => 'publishing'], 'sort_order' => 1],
                    ['label' => 'Issue notice', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 2],
                ],
            ],
            'teacher' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'teacher'], 'sort_order' => 1],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'My classes', 'icon' => 'school', 'route' => 'teacher.screen', 'params' => ['screen' => 'my-classes'], 'sort_order' => 3],
                    ['label' => 'Student list', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'student-list'], 'sort_order' => 4],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'timetable'], 'sort_order' => 5],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 6],
                    ['label' => 'Lesson planning', 'icon' => 'report', 'route' => 'teacher.screen', 'params' => ['screen' => 'lesson-planning'], 'sort_order' => 7],
                    ['label' => 'Marks entry', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry'], 'sort_order' => 8],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'teacher.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 9],
                    ['label' => 'Leave', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 10],
                    ['label' => 'Payslips', 'icon' => 'calculator', 'route' => 'teacher.screen', 'params' => ['screen' => 'payslips'], 'sort_order' => 11],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12],
                ],
                'quick_actions' => [
                    ['label' => 'Mark attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance'], 'sort_order' => 1],
                    ['label' => 'Set homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 2],
                    ['label' => 'Enter marks', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry'], 'sort_order' => 3],
                ],
            ],
            'student' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'student'], 'sort_order' => 1],
                    ['label' => 'Assignments', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'homework'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Submit work', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission'], 'sort_order' => 3],
                    ['label' => 'My timetable', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'timetable'], 'sort_order' => 4],
                    ['label' => 'Courses', 'icon' => 'graduation', 'route' => 'student.screen', 'params' => ['screen' => 'courses'], 'sort_order' => 5],
                    ['label' => 'Study materials', 'icon' => 'report', 'route' => 'student.screen', 'params' => ['screen' => 'study-materials'], 'sort_order' => 6],
                    ['label' => 'Online examination', 'icon' => 'clock', 'route' => 'student.screen', 'params' => ['screen' => 'online-examination'], 'sort_order' => 7],
                    ['label' => 'Results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results'], 'sort_order' => 8],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'library'], 'sort_order' => 9],
                    ['label' => 'Calendar', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'calendar'], 'sort_order' => 10],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'student.screen', 'params' => ['screen' => 'notifications'], 'sort_order' => 11],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'student.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12],
                ],
                'quick_actions' => [
                    ['label' => 'Submit assignment', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission'], 'sort_order' => 1],
                    ['label' => 'View results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results'], 'sort_order' => 2],
                ],
            ],
            'parent' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'parent'], 'sort_order' => 1],
                    ['label' => 'Fees & receipts', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Child overview', 'icon' => 'student', 'route' => 'parent.screen', 'params' => ['screen' => 'child-profile'], 'sort_order' => 3],
                    ['label' => 'Attendance', 'icon' => 'chart', 'route' => 'parent.screen', 'params' => ['screen' => 'attendance'], 'sort_order' => 4],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'parent.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 5],
                    ['label' => 'Examination', 'icon' => 'graduation', 'route' => 'parent.screen', 'params' => ['screen' => 'examination'], 'sort_order' => 6],
                    ['label' => 'Applications', 'icon' => 'report', 'route' => 'parent.screen', 'params' => ['screen' => 'applications'], 'sort_order' => 7],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'parent.screen', 'params' => ['screen' => 'transport'], 'sort_order' => 8],
                    ['label' => 'Leave requests', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 9],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 10],
                    ['label' => 'Marketplace', 'icon' => 'store', 'route' => 'parent.screen', 'params' => ['screen' => 'marketplace'], 'sort_order' => 11],
                    ['label' => 'Profile', 'icon' => 'settings', 'route' => 'parent.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12],
                ],
                'quick_actions' => [
                    ['label' => 'Pay fees', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees'], 'sort_order' => 1],
                    ['label' => 'Request leave', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 2],
                    ['label' => 'Message school', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 3],
                ],
            ],
            'accountant' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'accountant'], 'sort_order' => 1],
                    ['label' => 'Charges & invoices', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Fee collection', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection'], 'sort_order' => 3],
                    ['label' => 'Outstanding dues', 'icon' => 'warning', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'outstanding'], 'sort_order' => 4],
                    ['label' => 'Receipts', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'receipt'], 'sort_order' => 5],
                    ['label' => 'Refunds', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'refunds'], 'sort_order' => 6],
                    ['label' => 'Income & expenses', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'income'], 'sort_order' => 7],
                    ['label' => 'Ledger & accounts', 'icon' => 'book', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'accounts'], 'sort_order' => 8],
                    ['label' => 'Reconciliation', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reconciliation'], 'sort_order' => 9],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reports'], 'sort_order' => 10],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 11],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 12],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 13],
                ],
                'quick_actions' => [
                    ['label' => 'Collect payment', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection'], 'sort_order' => 1],
                    ['label' => 'Raise invoice', 'icon' => 'plus', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice'], 'sort_order' => 2],
                ],
            ],
            'hr' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'hr'], 'sort_order' => 1],
                    ['label' => 'Leave requests', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Employees (HR)', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 3],
                    ['label' => 'Staff attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'staff'], 'sort_order' => 4],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 5],
                    ['label' => 'Departments', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 6],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 7],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 8],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 9],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 10],
                ],
                'quick_actions' => [
                    ['label' => 'Review leave', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'sort_order' => 1],
                    ['label' => 'Prepare payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 2],
                ],
            ],
            'librarian' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'librarian'], 'sort_order' => 1],
                    ['label' => 'Issue & return', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Catalogue', 'icon' => 'search', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 3],
                    ['label' => 'Members & loans', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 4],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 5],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 6],
                ],
                'quick_actions' => [
                    ['label' => 'Issue a book', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 1],
                    ['label' => 'Return a book', 'icon' => 'check', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 2],
                ],
            ],
            'transport_manager' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'transport_manager'], 'sort_order' => 1],
                    ['label' => 'Rider allocation', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'primary' => true, 'sort_order' => 2],
                    ['label' => 'Fleet & vehicles', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 3],
                    ['label' => 'Routes & stops', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 4],
                    ['label' => 'Drivers', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 5],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 6],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 7],
                ],
                'quick_actions' => [
                    ['label' => 'Allocate rider', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 1],
                    ['label' => 'Check routes', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 2],
                ],
            ],
            'vendor' => [
                'vendor' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'vendor.dashboard', 'params' => [], 'sort_order' => 1, 'portal' => 'vendor', 'section' => 'Workspace', 'parent_label' => 'Dashboard', 'item_key' => 'dashboard'],
                    ['label' => 'Sales analytics', 'icon' => 'grid', 'route' => 'vendor.screen', 'params' => ['screen' => 'sales-analytics'], 'sort_order' => 2, 'portal' => 'vendor', 'section' => 'Workspace', 'parent_label' => 'Dashboard', 'item_key' => 'sales-analytics', 'permission' => 'marketplace.view'],
                    ['label' => 'All products', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'all-products'], 'sort_order' => 3, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'all-products', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Add product', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'add-product'], 'sort_order' => 4, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'add-product', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Categories', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'categories'], 'sort_order' => 5, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'categories', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Variants', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'variants'], 'sort_order' => 6, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'variants', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Stock', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'stock'], 'sort_order' => 7, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'stock', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Warehouses', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'warehouses'], 'sort_order' => 8, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'warehouses', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Stock adjustments', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'stock-adjustments'], 'sort_order' => 9, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'stock-adjustments', 'permission' => 'marketplace.products.view'],
                    ['label' => 'New', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'new-orders'], 'sort_order' => 10, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'new-orders', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Processing', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'processing'], 'sort_order' => 11, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'processing', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Shipped', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'shipped'], 'sort_order' => 12, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'shipped', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Delivered', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'delivered'], 'sort_order' => 13, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'delivered', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Cancelled', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'cancelled'], 'sort_order' => 14, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'cancelled', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Return requests', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'return-requests'], 'sort_order' => 15, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'return-requests', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Exchanges', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'exchanges'], 'sort_order' => 16, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'exchanges', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Refunds', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'refunds'], 'sort_order' => 17, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'refunds', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Assigned schools', 'icon' => 'school', 'route' => 'vendor.screen', 'params' => ['screen' => 'assigned-schools'], 'sort_order' => 18, 'portal' => 'vendor', 'section' => 'Partnerships', 'parent_label' => 'Schools', 'item_key' => 'assigned-schools', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'School-specific catalogues', 'icon' => 'school', 'route' => 'vendor.screen', 'params' => ['screen' => 'school-catalogues'], 'sort_order' => 19, 'portal' => 'vendor', 'section' => 'Partnerships', 'parent_label' => 'Schools', 'item_key' => 'school-catalogues', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Earnings', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'earnings'], 'sort_order' => 20, 'portal' => 'vendor', 'section' => 'Money', 'parent_label' => 'Finance', 'item_key' => 'earnings', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Commissions', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'commissions'], 'sort_order' => 21, 'portal' => 'vendor', 'section' => 'Money', 'parent_label' => 'Finance', 'item_key' => 'commissions', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Settlements', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'settlements'], 'sort_order' => 22, 'portal' => 'vendor', 'section' => 'Money', 'parent_label' => 'Finance', 'item_key' => 'settlements', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Invoices', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'invoices'], 'sort_order' => 23, 'portal' => 'vendor', 'section' => 'Money', 'parent_label' => 'Finance', 'item_key' => 'invoices', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Coupons', 'icon' => 'chart', 'route' => 'vendor.screen', 'params' => ['screen' => 'coupons'], 'sort_order' => 24, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'coupons', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Offers', 'icon' => 'chart', 'route' => 'vendor.screen', 'params' => ['screen' => 'offers'], 'sort_order' => 25, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'offers', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Discounts', 'icon' => 'chart', 'route' => 'vendor.screen', 'params' => ['screen' => 'discounts'], 'sort_order' => 26, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'discounts', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Product reviews', 'icon' => 'check', 'route' => 'vendor.screen', 'params' => ['screen' => 'product-reviews'], 'sort_order' => 27, 'portal' => 'vendor', 'section' => 'Experience', 'parent_label' => 'Reviews', 'item_key' => 'product-reviews', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Responses', 'icon' => 'check', 'route' => 'vendor.screen', 'params' => ['screen' => 'responses'], 'sort_order' => 28, 'portal' => 'vendor', 'section' => 'Experience', 'parent_label' => 'Reviews', 'item_key' => 'responses', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Tickets', 'icon' => 'question', 'route' => 'vendor.screen', 'params' => ['screen' => 'tickets'], 'sort_order' => 29, 'portal' => 'vendor', 'section' => 'Help', 'parent_label' => 'Support', 'item_key' => 'tickets', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Customer support', 'icon' => 'question', 'route' => 'vendor.screen', 'params' => ['screen' => 'customer-support'], 'sort_order' => 30, 'portal' => 'vendor', 'section' => 'Help', 'parent_label' => 'Support', 'item_key' => 'customer-support', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Business profile', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'business-profile'], 'sort_order' => 31, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'business-profile', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Bank details', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'bank-details'], 'sort_order' => 32, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'bank-details', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Staff', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'staff'], 'sort_order' => 33, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'staff', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Permissions', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'permissions'], 'sort_order' => 34, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'permissions', 'permission' => 'marketplace.vendor.manage'],
                ],
            ],
        ];
    }
}
