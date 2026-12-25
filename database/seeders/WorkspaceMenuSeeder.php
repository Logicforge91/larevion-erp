<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
use App\Services\MenuService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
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
                    $menuItem = $this->createOrGetMenuItem($item, $permissions, $roleSlug, $placement);
                    $this->assignToRole($menuItem->id, $roleId, $placement, $position, $item['primary'] ?? false);
                }
            }
        }

        $this->syncCanonicalRoleNavigation($permissions, $globalRoles);
    }

    /**
     * Replace only the requested role's sidebar assignments. Quick actions and
     * menu assignments for every other role remain untouched.
     *
     * @param  Collection<string, int>  $permissions
     * @param  Collection<string, int>  $globalRoles
     */
    private function syncCanonicalRoleNavigation(Collection $permissions, Collection $globalRoles): void
    {
        foreach ($this->canonicalNavigation() as $roleSlug => $placements) {
            $roleId = $globalRoles[$roleSlug] ?? null;
            if (! $roleId) {
                continue;
            }

            $menuPermissions = collect($placements)
                ->flatten(1)
                ->pluck('permission')
                ->filter()
                ->unique();
            if ($menuPermissions->diff($permissions->keys())->isNotEmpty()) {
                continue;
            }

            foreach ($menuPermissions as $permissionName) {
                $permissionId = $permissions[$permissionName] ?? null;
                if (! $permissionId) {
                    continue;
                }

                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($placements as $placement => $items) {
                $this->replaceCanonicalPlacement((int) $roleId, $roleSlug, $placement, $items, $permissions);
            }
        }

        app(MenuService::class)->bumpNavigationVersion();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  Collection<string, int>  $permissions
     */
    private function replaceCanonicalPlacement(int $roleId, string $roleSlug, string $placement, array $items, Collection $permissions): void
    {
        $oldItemIds = DB::table('role_menu_items')
            ->where('role_id', $roleId)
            ->where('placement', $placement)
            ->pluck('menu_item_id');

        DB::table('role_menu_items')
            ->where('role_id', $roleId)
            ->where('placement', $placement)
            ->delete();

        $newItemIds = [];
        $portal = match ($placement) {
            'platform_menu' => 'platform_menu',
            'vendor' => 'vendor',
            default => null,
        };

        foreach ($items as $position => $item) {
            $item['portal'] = $portal;
            $menuItem = $this->createOrGetMenuItem($item, $permissions, $roleSlug, $placement);
            $newItemIds[] = $menuItem->id;

            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $menuItem->id,
                'placement' => $placement,
                'position' => $position,
                'is_primary' => (bool) ($item['primary'] ?? false),
            ]);
        }

        $orphanedItemIds = $oldItemIds->diff($newItemIds);
        foreach ($orphanedItemIds as $itemId) {
            if (! DB::table('role_menu_items')->where('menu_item_id', $itemId)->exists()) {
                DB::table('workspace_menu_items')->where('id', $itemId)->delete();
            }
        }
    }

    private function canonicalItem(
        string $key,
        string $label,
        string $icon,
        string $route,
        array $params,
        string $section,
        string $permission,
        ?string $portal = null,
        ?string $parent = null,
        bool $primary = false,
    ): array {
        return [
            'item_key' => $key,
            'label' => $label,
            'icon' => $icon,
            'route' => $route,
            'params' => $params,
            'section' => $section,
            'permission' => $permission,
            'portal' => $portal,
            'parent_label' => $parent,
            'primary' => $primary,
        ];
    }

    /** @return array<string, array<string, list<array<string, mixed>>>> */
    private function canonicalNavigation(): array
    {
        $platform = [
            $this->canonicalItem('platform.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'platform'], 'Platform Overview', 'platform.analytics.view', primary: true),
            $this->canonicalItem('platform.schools', 'Schools', 'school', 'website.schools', ['workspace' => 'platform'], 'Platform Overview', 'platform.schools.view'),
            $this->canonicalItem('platform.school-owners', 'School Owners', 'users', 'super-admin.module', ['module' => 'users', 'role' => 'school_owner', 'workspace' => 'platform'], 'Platform Overview', 'platform.school_owners.manage'),
            $this->canonicalItem('platform.subscription-plans', 'Subscription Plans', 'tag', 'super-admin.module', ['module' => 'plans', 'workspace' => 'platform'], 'Subscriptions & Billing', 'platform.plans.view'),
            $this->canonicalItem('platform.subscriptions', 'Subscriptions', 'chart', 'super-admin.module', ['module' => 'subscriptions', 'workspace' => 'platform'], 'Subscriptions & Billing', 'platform.subscriptions.view'),
            $this->canonicalItem('platform.billing', 'Platform Billing', 'calculator', 'super-admin.module', ['module' => 'invoices', 'workspace' => 'platform'], 'Subscriptions & Billing', 'platform.billing.view'),
            $this->canonicalItem('platform.vendors', 'Vendor Management', 'store', 'super-admin.module', ['module' => 'vendors', 'workspace' => 'platform'], 'Commerce', 'platform.vendors.view'),
            $this->canonicalItem('platform.marketplace', 'Marketplace', 'marketplace', 'super-admin.module', ['module' => 'products', 'workspace' => 'platform'], 'Commerce', 'platform.marketplace.manage'),
            $this->canonicalItem('platform.roles-permissions', 'Roles & Permissions', 'shield', 'super-admin.module', ['module' => 'roles-permissions', 'workspace' => 'platform'], 'Administration', 'roles.view'),
            $this->canonicalItem('platform.support-tickets', 'Support Tickets', 'question', 'super-admin.module', ['module' => 'support-tickets', 'workspace' => 'platform'], 'Administration', 'platform.support_tickets.view'),
            $this->canonicalItem('platform.notifications', 'Notifications', 'bell', 'super-admin.module', ['module' => 'notifications', 'workspace' => 'platform'], 'Administration', 'platform.notifications.view'),
            $this->canonicalItem('platform.reports', 'Reports & Analytics', 'chart', 'super-admin.module', ['module' => 'reports', 'workspace' => 'platform'], 'Insights & Security', 'platform.reports_analytics.view'),
            $this->canonicalItem('platform.audit-logs', 'Audit Logs', 'report', 'super-admin.module', ['module' => 'audit-logs', 'workspace' => 'platform'], 'Insights & Security', 'platform.audit_logs.view'),
            $this->canonicalItem('platform.system-settings', 'System Settings', 'settings', 'super-admin.module', ['module' => 'system-settings', 'workspace' => 'platform'], 'Insights & Security', 'platform.system_settings.manage'),
            $this->canonicalItem('platform.profile-security', 'Profile & Security', 'shield', 'account.profile', [], 'Insights & Security', 'platform.profile_security.manage'),
        ];

        $schoolOwner = [
            $this->canonicalItem('school-owner.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'school_owner'], 'Workspace', 'school_owner.dashboard.view', primary: true),
            $this->canonicalItem('school-owner.my-schools', 'My Schools', 'school', 'account.workspaces', [], 'Workspace', 'school_owner.campuses.view'),
            $this->canonicalItem('school-owner.branches', 'Branches', 'branch', 'school-admin.operations.screen', ['module' => 'settings', 'screen' => 'branches'], 'School Management', 'school_owner.campuses.manage'),
            $this->canonicalItem('school-owner.school-administrators', 'School Administrators', 'users', 'school-admin.users.index', ['role' => 'school_admin'], 'People', 'school_owner.users.manage'),
            $this->canonicalItem('school-owner.principals', 'Principals', 'users', 'school-admin.users.index', ['role' => 'principal'], 'People', 'school_owner.users.manage'),
            $this->canonicalItem('school-owner.admissions', 'Admissions', 'report', 'school-admin.operations.screen', ['module' => 'front-office', 'screen' => 'enquiries'], 'School Operations', 'school_owner.front_office.view'),
            $this->canonicalItem('school-owner.students', 'Students', 'student', 'school-admin.users.index', ['role' => 'student'], 'School Operations', 'school_owner.campuses.view'),
            $this->canonicalItem('school-owner.staff', 'Staff Management', 'briefcase', 'super-admin.module', ['module' => 'hr'], 'People', 'school_owner.hr.view'),
            $this->canonicalItem('school-owner.finance', 'Finance', 'calculator', 'school-admin.operations.screen', ['module' => 'reports', 'screen' => 'financial-reports'], 'Finance', 'school_owner.reports.view'),
            $this->canonicalItem('school-owner.budget', 'Budget Management', 'chart', 'school-admin.operations.screen', ['module' => 'reports', 'screen' => 'financial-reports', 'view' => 'budget'], 'Finance', 'school_owner.reports.view'),
            $this->canonicalItem('school-owner.payroll', 'Payroll', 'calculator', 'super-admin.module', ['module' => 'payroll'], 'Finance', 'school_owner.payroll.view'),
            $this->canonicalItem('school-owner.vendors', 'Vendor Management', 'store', 'school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'purchase-orders', 'view' => 'vendors'], 'Procurement', 'school_owner.inventory.view'),
            $this->canonicalItem('school-owner.procurement', 'Procurement', 'store', 'school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'purchase-orders'], 'Procurement', 'school_owner.inventory.view'),
            $this->canonicalItem('school-owner.subscription', 'Subscription & Billing', 'calculator', 'account.subscription', [], 'Administration', 'school_owner.settings.view'),
            $this->canonicalItem('school-owner.reports', 'Reports', 'chart', 'super-admin.module', ['module' => 'reports'], 'Insights', 'school_owner.reports.view'),
            $this->canonicalItem('school-owner.settings', 'School Settings', 'settings', 'school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile'], 'Administration', 'school_owner.settings.manage'),
            $this->canonicalItem('school-owner.audit', 'Audit Logs', 'report', 'school-admin.operations.screen', ['module' => 'reports', 'screen' => 'preview'], 'Insights', 'school_owner.audit.view'),
        ];

        $schoolAdmin = [
            $this->canonicalItem('school-admin.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'school_admin'], 'Workspace', 'school_admin.dashboard.view', primary: true),
            $this->canonicalItem('school-admin.academic-years', 'Academic Years', 'calendar', 'school-admin.academics.screen', ['screen' => 'academic-year'], 'Academics', 'school_admin.academics.view'),
            $this->canonicalItem('school-admin.classes-sections', 'Classes & Sections', 'school', 'school-admin.academics.screen', ['screen' => 'classes'], 'Academics', 'school_admin.academics.view'),
            $this->canonicalItem('school-admin.subjects', 'Subjects', 'book', 'school-admin.academics.screen', ['screen' => 'subjects'], 'Academics', 'school_admin.academics.view'),
            $this->canonicalItem('school-admin.admissions', 'Admissions', 'report', 'school-admin.admissions.index', [], 'Academics', 'school_admin.admissions.view'),
            $this->canonicalItem('school-admin.students', 'Students', 'student', 'school-admin.students.index', [], 'Academics', 'school_admin.students.view'),
            $this->canonicalItem('school-admin.parents', 'Parents', 'heart', 'school-admin.guardians.index', [], 'Academics', 'school_admin.guardians.view'),
            $this->canonicalItem('school-admin.teachers', 'Teachers', 'users', 'school-admin.users.index', ['role' => 'teacher'], 'People', 'school_admin.users.view'),
            $this->canonicalItem('school-admin.employees', 'Employees', 'briefcase', 'super-admin.module', ['module' => 'hr'], 'People', 'school_admin.hr.view'),
            $this->canonicalItem('school-admin.attendance', 'Attendance', 'check', 'school-admin.attendance.index', [], 'Operations', 'school_admin.attendance.view'),
            $this->canonicalItem('school-admin.timetable', 'Timetable', 'calendar', 'school-admin.timetable.index', [], 'Academics', 'school_admin.timetable.view'),
            $this->canonicalItem('school-admin.examinations', 'Examinations', 'chart', 'school-admin.examinations.index', [], 'Academics', 'school_admin.examinations.view'),
            $this->canonicalItem('school-admin.fees', 'Fee Management', 'calculator', 'school-admin.finance.index', [], 'Finance', 'school_admin.finance.view'),
            $this->canonicalItem('school-admin.library', 'Library', 'book', 'super-admin.module', ['module' => 'library'], 'Operations', 'school_admin.library.view'),
            $this->canonicalItem('school-admin.transport', 'Transport', 'branch', 'super-admin.module', ['module' => 'transport'], 'Operations', 'school_admin.transport.view'),
            $this->canonicalItem('school-admin.hostel', 'Hostel', 'school', 'super-admin.module', ['module' => 'hostel'], 'Operations', 'school_admin.hostel.view'),
            $this->canonicalItem('school-admin.inventory', 'Inventory', 'store', 'super-admin.module', ['module' => 'inventory'], 'Operations', 'school_admin.inventory.view'),
            $this->canonicalItem('school-admin.vendors', 'Vendors', 'store', 'super-admin.module', ['module' => 'inventory', 'screen' => 'purchase-orders', 'view' => 'vendors'], 'Operations', 'school_admin.inventory.view'),
            $this->canonicalItem('school-admin.communication', 'Communication', 'bell', 'super-admin.module', ['module' => 'communication'], 'Operations', 'school_admin.communication.view'),
            $this->canonicalItem('school-admin.certificates', 'Certificates', 'graduation', 'school-admin.documents.index', [], 'Administration', 'school_admin.documents.view'),
            $this->canonicalItem('school-admin.import-center', 'Import Center', 'upload', 'import-center.index', [], 'Administration', 'school_admin.settings.manage'),
            $this->canonicalItem('school-admin.roles-permissions', 'Roles & Permissions', 'shield', 'school-admin.operations.screen', ['module' => 'settings', 'screen' => 'roles-permissions'], 'Administration', 'school_admin.roles.view'),
            $this->canonicalItem('school-admin.reports', 'Reports', 'chart', 'super-admin.module', ['module' => 'reports'], 'Insights', 'school_admin.reports.view'),
            $this->canonicalItem('school-admin.settings', 'School Settings', 'settings', 'school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile'], 'Administration', 'school_admin.settings.manage'),
        ];

        $principal = [
            $this->canonicalItem('principal.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'principal'], 'Workspace', 'principal.dashboard.view', primary: true),
            $this->canonicalItem('principal.admissions', 'Admissions', 'report', 'school-admin.admissions.index', [], 'Academics', 'principal.admissions.view'),
            $this->canonicalItem('principal.students', 'Students', 'student', 'school-admin.students.index', [], 'Academics', 'principal.students.view'),
            $this->canonicalItem('principal.teachers', 'Teachers', 'users', 'school-admin.users.index', ['role' => 'teacher'], 'People', 'principal.hr.view'),
            $this->canonicalItem('principal.classes-subjects', 'Classes & Subjects', 'graduation', 'school-admin.academics.screen', ['screen' => 'classes'], 'Academics', 'principal.academics.view'),
            $this->canonicalItem('principal.attendance', 'Attendance', 'check', 'school-admin.attendance.index', [], 'Academics', 'principal.attendance.view'),
            $this->canonicalItem('principal.timetable', 'Timetable', 'calendar', 'school-admin.timetable.index', [], 'Academics', 'principal.timetable.view'),
            $this->canonicalItem('principal.lesson-plans', 'Lesson Plans', 'book', 'school-admin.lms.screen', ['screen' => 'lessons'], 'Academics', 'principal.academics.view'),
            $this->canonicalItem('principal.homework', 'Homework', 'book', 'school-admin.lms.screen', ['screen' => 'homework'], 'Academics', 'principal.academics.view'),
            $this->canonicalItem('principal.examinations', 'Examinations', 'chart', 'school-admin.examinations.index', [], 'Academics', 'principal.examinations.view'),
            $this->canonicalItem('principal.marks-results', 'Marks & Results', 'chart', 'school-admin.examinations.screen', ['screen' => 'marks'], 'Academics', 'principal.examinations.view'),
            $this->canonicalItem('principal.report-cards', 'Report Cards', 'report', 'school-admin.examinations.screen', ['screen' => 'report-card'], 'Academics', 'principal.examinations.view'),
            $this->canonicalItem('principal.teacher-performance', 'Teacher Performance', 'users', 'super-admin.module', ['module' => 'hr', 'screen' => 'employee-profile'], 'People', 'principal.hr.view'),
            $this->canonicalItem('principal.leave', 'Leave Requests', 'calendar', 'school-admin.attendance.screen', ['screen' => 'leave-approvals'], 'People', 'principal.staff_requests.view'),
            $this->canonicalItem('principal.discipline', 'Discipline', 'shield', 'super-admin.module', ['module' => 'help-desk', 'screen' => 'tickets'], 'Operations', 'principal.front_office.view'),
            $this->canonicalItem('principal.parent-meetings', 'Parent Meetings', 'users', 'super-admin.module', ['module' => 'events', 'screen' => 'participants'], 'Operations', 'principal.events.view'),
            $this->canonicalItem('principal.announcements', 'Announcements', 'bell', 'super-admin.module', ['module' => 'communication', 'screen' => 'announcements'], 'Operations', 'principal.communication.view'),
            $this->canonicalItem('principal.reports', 'Academic Reports', 'chart', 'super-admin.module', ['module' => 'reports', 'screen' => 'academic-reports'], 'Insights', 'principal.reports.view'),
        ];

        $teacher = [
            $this->canonicalItem('teacher.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'teacher'], 'Workspace', 'teacher.dashboard.view', primary: true),
            $this->canonicalItem('teacher.classes', 'My Classes', 'school', 'teacher.screen', ['screen' => 'my-classes'], 'Teaching', 'teacher.classes.view'),
            $this->canonicalItem('teacher.subjects', 'My Subjects', 'book', 'teacher.screen', ['screen' => 'my-classes'], 'Teaching', 'teacher.classes.view'),
            $this->canonicalItem('teacher.students', 'My Students', 'student', 'teacher.screen', ['screen' => 'student-list'], 'Teaching', 'teacher.students.view'),
            $this->canonicalItem('teacher.attendance', 'Attendance', 'check', 'teacher.screen', ['screen' => 'attendance'], 'Teaching', 'teacher.attendance.view'),
            $this->canonicalItem('teacher.timetable', 'Timetable', 'calendar', 'teacher.screen', ['screen' => 'timetable'], 'Teaching', 'teacher.timetable.view'),
            $this->canonicalItem('teacher.lesson-plans', 'Lesson Plans', 'book', 'teacher.screen', ['screen' => 'lesson-planning'], 'Teaching', 'teacher.lesson_planning.view'),
            $this->canonicalItem('teacher.learning-management', 'Learning Management', 'book', 'school-admin.lms.index', [], 'Teaching', 'teacher.lesson_planning.view'),
            $this->canonicalItem('teacher.homework', 'Homework', 'book', 'teacher.screen', ['screen' => 'homework'], 'Teaching', 'teacher.homework.view'),
            $this->canonicalItem('teacher.assignments', 'Assignments', 'report', 'teacher.screen', ['screen' => 'homework'], 'Teaching', 'teacher.homework.view'),
            $this->canonicalItem('teacher.study-materials', 'Study Materials', 'report', 'teacher.screen', ['screen' => 'lesson-planning'], 'Teaching', 'teacher.lesson_planning.view'),
            $this->canonicalItem('teacher.online-classes', 'Online Classes', 'video', 'teacher.screen', ['screen' => 'timetable'], 'Teaching', 'teacher.timetable.view'),
            $this->canonicalItem('teacher.examinations', 'Examinations', 'chart', 'teacher.screen', ['screen' => 'marks-entry'], 'Teaching', 'teacher.marks_entry.view'),
            $this->canonicalItem('teacher.marks', 'Marks Entry', 'report', 'teacher.screen', ['screen' => 'marks-entry'], 'Teaching', 'teacher.marks_entry.view'),
            $this->canonicalItem('teacher.performance', 'Student Performance', 'chart', 'teacher.screen', ['screen' => 'student-list'], 'Teaching', 'teacher.students.view'),
            $this->canonicalItem('teacher.communication', 'Parent Communication', 'bell', 'teacher.screen', ['screen' => 'communication'], 'Account', 'teacher.communication.view'),
            $this->canonicalItem('teacher.leave', 'Leave Management', 'calendar', 'teacher.screen', ['screen' => 'leave'], 'Account', 'teacher.leave.view'),
            $this->canonicalItem('teacher.payroll', 'My Payroll', 'calculator', 'teacher.screen', ['screen' => 'payslips'], 'Account', 'teacher.payslips.view'),
            $this->canonicalItem('teacher.notifications', 'Notifications', 'bell', 'account.notifications', [], 'Account', 'teacher.communication.view'),
            $this->canonicalItem('teacher.profile', 'My Profile', 'student', 'teacher.screen', ['screen' => 'profile'], 'Account', 'teacher.profile.view'),
        ];

        $student = [
            $this->canonicalItem('student.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'student'], 'Workspace', 'student.dashboard.view', primary: true),
            $this->canonicalItem('student.profile', 'My Profile', 'student', 'student.screen', ['screen' => 'profile'], 'Account', 'student.profile.view'),
            $this->canonicalItem('student.subjects', 'My Subjects', 'book', 'student.screen', ['screen' => 'courses'], 'Learning', 'student.courses.view'),
            $this->canonicalItem('student.teachers', 'My Teachers', 'users', 'student.screen', ['screen' => 'courses'], 'Learning', 'student.courses.view'),
            $this->canonicalItem('student.timetable', 'Timetable', 'calendar', 'student.screen', ['screen' => 'timetable'], 'Learning', 'student.timetable.view'),
            $this->canonicalItem('student.attendance', 'Attendance', 'check', 'student.screen', ['screen' => 'calendar'], 'Learning', 'student.calendar.view'),
            $this->canonicalItem('student.homework', 'Homework', 'book', 'student.screen', ['screen' => 'homework'], 'Learning', 'student.assignments.view'),
            $this->canonicalItem('student.assignments', 'Assignments', 'report', 'student.screen', ['screen' => 'assignment-submission'], 'Learning', 'student.assignments.view'),
            $this->canonicalItem('student.materials', 'Study Materials', 'report', 'student.screen', ['screen' => 'study-materials'], 'Learning', 'student.study_materials.view'),
            $this->canonicalItem('student.online-classes', 'Online Classes', 'video', 'student.screen', ['screen' => 'courses'], 'Learning', 'student.courses.view'),
            $this->canonicalItem('student.exam-schedule', 'Exam Schedule', 'clock', 'student.screen', ['screen' => 'online-examination'], 'Examinations', 'student.online_examination.view'),
            $this->canonicalItem('student.results', 'Results', 'chart', 'student.screen', ['screen' => 'results'], 'Examinations', 'student.results.view'),
            $this->canonicalItem('student.report-cards', 'Report Cards', 'report', 'student.screen', ['screen' => 'results'], 'Examinations', 'student.results.view'),
            $this->canonicalItem('student.fees', 'Fees', 'calculator', 'student.screen', ['screen' => 'profile'], 'Account', 'student.profile.view'),
            $this->canonicalItem('student.library', 'Library', 'book', 'student.screen', ['screen' => 'library'], 'Campus', 'student.library.view'),
            $this->canonicalItem('student.transport', 'Transport', 'branch', 'student.screen', ['screen' => 'calendar'], 'Campus', 'student.calendar.view'),
            $this->canonicalItem('student.leave', 'Leave Requests', 'calendar', 'student.screen', ['screen' => 'notifications'], 'Account', 'student.notifications.view'),
            $this->canonicalItem('student.certificates', 'Certificates', 'graduation', 'student.screen', ['screen' => 'profile'], 'Account', 'student.profile.view'),
            $this->canonicalItem('student.notifications', 'Events & Notifications', 'bell', 'student.screen', ['screen' => 'notifications'], 'Account', 'student.notifications.view'),
        ];

        $parent = [
            $this->canonicalItem('parent.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'parent'], 'Workspace', 'parent.dashboard.view', primary: true),
            $this->canonicalItem('parent.children', 'My Children', 'student', 'parent.screen', ['screen' => 'child-profile'], 'Family', 'parent.child_overview.view'),
            $this->canonicalItem('parent.attendance', 'Attendance', 'check', 'parent.screen', ['screen' => 'attendance'], 'Family', 'parent.attendance.view'),
            $this->canonicalItem('parent.timetable', 'Timetable', 'calendar', 'parent.screen', ['screen' => 'attendance'], 'Family', 'parent.attendance.view'),
            $this->canonicalItem('parent.homework', 'Homework', 'book', 'parent.screen', ['screen' => 'homework'], 'Learning', 'parent.homework.view'),
            $this->canonicalItem('parent.assignments', 'Assignments', 'report', 'parent.screen', ['screen' => 'homework'], 'Learning', 'parent.homework.view'),
            $this->canonicalItem('parent.examinations', 'Examination Schedule', 'graduation', 'parent.screen', ['screen' => 'examination'], 'Learning', 'parent.examination.view'),
            $this->canonicalItem('parent.results', 'Results & Report Cards', 'chart', 'parent.screen', ['screen' => 'examination'], 'Learning', 'parent.examination.view'),
            $this->canonicalItem('parent.fees', 'Fee Management', 'calculator', 'parent.screen', ['screen' => 'fees'], 'Finance', 'parent.fees.view'),
            $this->canonicalItem('parent.payments', 'Payment History', 'report', 'parent.screen', ['screen' => 'fees'], 'Finance', 'parent.fees.view'),
            $this->canonicalItem('parent.communication', 'Teacher Communication', 'bell', 'parent.screen', ['screen' => 'communication'], 'Communication', 'parent.communication.view'),
            $this->canonicalItem('parent.meetings', 'Parent Meetings', 'users', 'parent.screen', ['screen' => 'communication'], 'Communication', 'parent.communication.view'),
            $this->canonicalItem('parent.leave', 'Leave Requests', 'calendar', 'parent.screen', ['screen' => 'leave'], 'Family', 'parent.leave.view'),
            $this->canonicalItem('parent.transport', 'Transport', 'branch', 'parent.screen', ['screen' => 'transport'], 'Campus', 'parent.transport.view'),
            $this->canonicalItem('parent.library', 'Library', 'book', 'parent.screen', ['screen' => 'child-profile'], 'Campus', 'parent.child_overview.view'),
            $this->canonicalItem('parent.complaints', 'Complaints & Feedback', 'question', 'parent.screen', ['screen' => 'communication'], 'Communication', 'parent.communication.view'),
            $this->canonicalItem('parent.announcements', 'Announcements', 'bell', 'parent.screen', ['screen' => 'communication'], 'Communication', 'parent.communication.view'),
            $this->canonicalItem('parent.profile', 'My Profile', 'settings', 'parent.screen', ['screen' => 'profile'], 'Account', 'parent.profile.view'),
        ];

        $accountant = [
            $this->canonicalItem('accountant.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'accountant'], 'Workspace', 'accountant.dashboard.view', primary: true),
            $this->canonicalItem('accountant.fee-categories', 'Fee Categories', 'tag', 'school-admin.finance.screen', ['screen' => 'categories'], 'Finance', 'accountant.invoices.view'),
            $this->canonicalItem('accountant.fee-structures', 'Fee Structures', 'calculator', 'school-admin.finance.screen', ['screen' => 'structure'], 'Finance', 'accountant.invoices.view'),
            $this->canonicalItem('accountant.collection', 'Fee Collection', 'calculator', 'school-admin.finance.screen', ['screen' => 'collection'], 'Finance', 'accountant.collection.view'),
            $this->canonicalItem('accountant.discounts', 'Scholarships & Discounts', 'tag', 'school-admin.finance.screen', ['screen' => 'scholarships'], 'Finance', 'accountant.invoices.view'),
            $this->canonicalItem('accountant.outstanding', 'Outstanding Fees', 'warning', 'school-admin.finance.screen', ['screen' => 'outstanding'], 'Finance', 'accountant.outstanding.view'),
            $this->canonicalItem('accountant.invoices', 'Invoices', 'report', 'school-admin.finance.screen', ['screen' => 'invoice'], 'Finance', 'accountant.invoices.view'),
            $this->canonicalItem('accountant.receipts', 'Receipts', 'check', 'school-admin.finance.screen', ['screen' => 'receipt'], 'Finance', 'accountant.receipts.view'),
            $this->canonicalItem('accountant.refunds', 'Refunds', 'report', 'school-admin.finance.screen', ['screen' => 'refunds'], 'Finance', 'accountant.refunds.view'),
            $this->canonicalItem('accountant.income', 'Income', 'chart', 'school-admin.finance.screen', ['screen' => 'income'], 'Finance', 'accountant.income_expenses.view'),
            $this->canonicalItem('accountant.expenses', 'Expenses', 'chart', 'school-admin.finance.screen', ['screen' => 'expenses'], 'Finance', 'accountant.income_expenses.view'),
            $this->canonicalItem('accountant.payroll', 'Payroll', 'calculator', 'super-admin.module', ['module' => 'payroll'], 'Operations', 'accountant.payroll.view'),
            $this->canonicalItem('accountant.vendor-bills', 'Vendor Bills', 'store', 'super-admin.module', ['module' => 'inventory', 'screen' => 'goods-receipts'], 'Operations', 'accountant.inventory.view'),
            $this->canonicalItem('accountant.purchase-payments', 'Purchase Payments', 'calculator', 'school-admin.finance.screen', ['screen' => 'collection'], 'Operations', 'accountant.collection.view'),
            $this->canonicalItem('accountant.reconciliation', 'Bank Reconciliation', 'check', 'school-admin.finance.screen', ['screen' => 'reconciliation'], 'Finance', 'accountant.reconciliation.view'),
            $this->canonicalItem('accountant.ledger', 'Accounting Ledger', 'book', 'school-admin.finance.screen', ['screen' => 'accounts'], 'Finance', 'accountant.ledger.view'),
            $this->canonicalItem('accountant.budget', 'Budget', 'chart', 'school-admin.finance.screen', ['screen' => 'reports'], 'Finance', 'accountant.reports.view'),
            $this->canonicalItem('accountant.reports', 'Financial Reports', 'chart', 'school-admin.finance.screen', ['screen' => 'reports'], 'Insights', 'accountant.reports.view'),
            $this->canonicalItem('accountant.audit', 'Audit History', 'report', 'super-admin.module', ['module' => 'reports', 'screen' => 'preview'], 'Insights', 'accountant.reports.view'),
        ];

        $hr = [
            $this->canonicalItem('hr.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'hr'], 'Workspace', 'hr.dashboard.view', primary: true),
            $this->canonicalItem('hr.departments', 'Departments', 'users', 'super-admin.module', ['module' => 'hr', 'screen' => 'departments'], 'People', 'hr.departments.view'),
            $this->canonicalItem('hr.designations', 'Designations', 'users', 'super-admin.module', ['module' => 'hr', 'screen' => 'designations'], 'People', 'hr.departments.view'),
            $this->canonicalItem('hr.employees', 'Employees', 'users', 'super-admin.module', ['module' => 'hr'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.recruitment', 'Recruitment', 'briefcase', 'super-admin.module', ['module' => 'hr', 'screen' => 'recruitment'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.interviews', 'Interviews', 'users', 'super-admin.module', ['module' => 'hr', 'screen' => 'recruitment', 'view' => 'interviews'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.onboarding', 'Employee Onboarding', 'check', 'super-admin.module', ['module' => 'hr', 'screen' => 'onboarding'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.documents', 'Employee Documents', 'report', 'super-admin.module', ['module' => 'hr', 'screen' => 'employee-profile'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.attendance', 'Staff Attendance', 'check', 'school-admin.attendance.screen', ['screen' => 'staff'], 'People', 'hr.staff_attendance.view'),
            $this->canonicalItem('hr.leave', 'Leave Management', 'calendar', 'school-admin.attendance.screen', ['screen' => 'leave-approvals'], 'People', 'hr.leave_requests.view'),
            $this->canonicalItem('hr.communication', 'Communication', 'bell', 'super-admin.module', ['module' => 'communication'], 'Operations', 'hr.communication.view'),
            $this->canonicalItem('hr.front-office', 'Front Office', 'phone', 'super-admin.module', ['module' => 'front-office'], 'Operations', 'hr.front_office.view'),
            $this->canonicalItem('hr.events', 'Events & Calendar', 'calendar', 'super-admin.module', ['module' => 'events'], 'Operations', 'hr.events.view'),
            $this->canonicalItem('hr.shifts', 'Shift Management', 'calendar', 'super-admin.module', ['module' => 'hr', 'screen' => 'employee-list', 'view' => 'shifts'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.salary', 'Salary Structures', 'calculator', 'super-admin.module', ['module' => 'payroll'], 'Payroll', 'hr.payroll.view'),
            $this->canonicalItem('hr.payroll', 'Payroll', 'calculator', 'super-admin.module', ['module' => 'payroll', 'screen' => 'payroll-run'], 'Payroll', 'hr.payroll.view'),
            $this->canonicalItem('hr.performance', 'Performance Reviews', 'chart', 'super-admin.module', ['module' => 'hr', 'screen' => 'employee-profile', 'view' => 'performance'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.training', 'Training', 'graduation', 'super-admin.module', ['module' => 'hr', 'screen' => 'onboarding', 'view' => 'training'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.resignations', 'Resignations', 'report', 'super-admin.module', ['module' => 'hr', 'screen' => 'offboarding'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.offboarding', 'Employee Offboarding', 'report', 'super-admin.module', ['module' => 'hr', 'screen' => 'offboarding'], 'People', 'hr.employees.view'),
            $this->canonicalItem('hr.reports', 'HR Reports', 'chart', 'super-admin.module', ['module' => 'reports', 'workspace' => 'hr'], 'Insights', 'hr.reports.view'),
        ];

        $librarian = [
            $this->canonicalItem('librarian.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'librarian'], 'Workspace', 'librarian.dashboard.view', primary: true),
            $this->canonicalItem('librarian.categories', 'Book Categories', 'tag', 'super-admin.module', ['module' => 'library', 'screen' => 'catalogue', 'view' => 'categories'], 'Library', 'librarian.catalogue.view'),
            $this->canonicalItem('librarian.authors', 'Authors & Publishers', 'users', 'super-admin.module', ['module' => 'library', 'screen' => 'catalogue', 'view' => 'authors'], 'Library', 'librarian.catalogue.view'),
            $this->canonicalItem('librarian.catalogue', 'Book Catalogue', 'book', 'super-admin.module', ['module' => 'library'], 'Library', 'librarian.catalogue.view'),
            $this->canonicalItem('librarian.inventory', 'Book Inventory', 'store', 'super-admin.module', ['module' => 'library', 'screen' => 'book-copies'], 'Library', 'librarian.catalogue.view'),
            $this->canonicalItem('librarian.members', 'Library Members', 'users', 'super-admin.module', ['module' => 'library', 'screen' => 'catalogue', 'view' => 'members'], 'Library', 'librarian.members_loans.view'),
            $this->canonicalItem('librarian.requests', 'Book Requests', 'report', 'super-admin.module', ['module' => 'library', 'screen' => 'reservation'], 'Library', 'librarian.members_loans.view'),
            $this->canonicalItem('librarian.issue', 'Issue Books', 'book', 'super-admin.module', ['module' => 'library', 'screen' => 'issue'], 'Circulation', 'librarian.issue_return.view'),
            $this->canonicalItem('librarian.return', 'Return Books', 'check', 'super-admin.module', ['module' => 'library', 'screen' => 'return'], 'Circulation', 'librarian.issue_return.view'),
            $this->canonicalItem('librarian.renewals', 'Renewals', 'calendar', 'super-admin.module', ['module' => 'library', 'screen' => 'reservation'], 'Circulation', 'librarian.issue_return.view'),
            $this->canonicalItem('librarian.reservations', 'Reservations', 'calendar', 'super-admin.module', ['module' => 'library', 'screen' => 'reservation'], 'Circulation', 'librarian.members_loans.view'),
            $this->canonicalItem('librarian.overdue', 'Overdue Books', 'warning', 'super-admin.module', ['module' => 'library', 'screen' => 'overdue'], 'Circulation', 'librarian.members_loans.view'),
            $this->canonicalItem('librarian.fines', 'Library Fines', 'calculator', 'super-admin.module', ['module' => 'library', 'screen' => 'overdue', 'view' => 'fines'], 'Circulation', 'librarian.members_loans.view'),
            $this->canonicalItem('librarian.procurement', 'Book Procurement', 'store', 'super-admin.module', ['module' => 'library', 'screen' => 'add-book'], 'Library', 'librarian.catalogue.manage'),
            $this->canonicalItem('librarian.digital', 'Digital Library', 'report', 'super-admin.module', ['module' => 'library', 'screen' => 'catalogue', 'view' => 'digital'], 'Library', 'librarian.catalogue.view'),
            $this->canonicalItem('librarian.reports', 'Library Reports', 'chart', 'super-admin.module', ['module' => 'reports', 'workspace' => 'librarian'], 'Insights', 'librarian.reports.view'),
            $this->canonicalItem('librarian.settings', 'Library Settings', 'settings', 'super-admin.module', ['module' => 'library', 'screen' => 'stock-verification'], 'Administration', 'librarian.catalogue.manage'),
            $this->canonicalItem('librarian.communication', 'Communication', 'bell', 'super-admin.module', ['module' => 'communication'], 'Operations', 'librarian.communication.view'),
        ];

        $transport = [
            $this->canonicalItem('transport.dashboard', 'Dashboard', 'grid', 'dashboard', ['workspace' => 'transport_manager'], 'Workspace', 'transport_manager.dashboard.view', primary: true),
            $this->canonicalItem('transport.vehicles', 'Vehicles', 'branch', 'super-admin.module', ['module' => 'transport'], 'Transport', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.drivers', 'Drivers', 'users', 'super-admin.module', ['module' => 'transport', 'screen' => 'drivers'], 'Transport', 'transport_manager.drivers.view'),
            $this->canonicalItem('transport.attendants', 'Attendants', 'users', 'super-admin.module', ['module' => 'transport', 'screen' => 'allocation', 'view' => 'attendants'], 'Transport', 'transport_manager.rider_allocation.view'),
            $this->canonicalItem('transport.routes', 'Routes', 'branch', 'super-admin.module', ['module' => 'transport', 'screen' => 'route-builder'], 'Transport', 'transport_manager.routes.view'),
            $this->canonicalItem('transport.stops', 'Pickup & Drop Points', 'branch', 'super-admin.module', ['module' => 'transport', 'screen' => 'stops'], 'Transport', 'transport_manager.routes.view'),
            $this->canonicalItem('transport.allocations', 'Student Allocation', 'student', 'super-admin.module', ['module' => 'transport', 'screen' => 'allocation'], 'Transport', 'transport_manager.rider_allocation.view'),
            $this->canonicalItem('transport.trips', 'Trip Scheduling', 'calendar', 'super-admin.module', ['module' => 'transport', 'screen' => 'route-builder', 'view' => 'trips'], 'Transport', 'transport_manager.routes.view'),
            $this->canonicalItem('transport.gps', 'GPS Tracking', 'chart', 'super-admin.module', ['module' => 'transport', 'screen' => 'authorized-tracking'], 'Transport', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.attendance', 'Transport Attendance', 'check', 'super-admin.module', ['module' => 'transport', 'screen' => 'allocation', 'view' => 'attendance'], 'Transport', 'transport_manager.rider_allocation.view'),
            $this->canonicalItem('transport.fees', 'Transport Fees', 'calculator', 'super-admin.module', ['module' => 'transport', 'screen' => 'allocation', 'view' => 'fees'], 'Finance', 'transport_manager.rider_allocation.view'),
            $this->canonicalItem('transport.fuel', 'Fuel Management', 'calculator', 'super-admin.module', ['module' => 'transport', 'screen' => 'maintenance', 'view' => 'fuel'], 'Operations', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.maintenance', 'Vehicle Maintenance', 'settings', 'super-admin.module', ['module' => 'transport', 'screen' => 'maintenance'], 'Operations', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.documents', 'Vehicle Documents', 'report', 'super-admin.module', ['module' => 'transport', 'screen' => 'vehicles', 'view' => 'documents'], 'Operations', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.incidents', 'Incident Reports', 'question', 'super-admin.module', ['module' => 'transport', 'screen' => 'maintenance', 'view' => 'incidents'], 'Operations', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.vendors', 'Transport Vendors', 'store', 'super-admin.module', ['module' => 'transport', 'screen' => 'vehicles', 'view' => 'vendors'], 'Operations', 'transport_manager.fleet.view'),
            $this->canonicalItem('transport.communication', 'Communication', 'bell', 'super-admin.module', ['module' => 'communication'], 'Operations', 'transport_manager.communication.view'),
            $this->canonicalItem('transport.reports', 'Transport Reports', 'chart', 'super-admin.module', ['module' => 'reports', 'workspace' => 'transport_manager'], 'Insights', 'transport_manager.reports.view'),
        ];

        $vendor = [
            $this->canonicalItem('vendor.dashboard', 'Dashboard', 'grid', 'vendor.dashboard', [], 'Workspace', 'marketplace.view', 'vendor', 'Workspace', true),
            $this->canonicalItem('vendor.profile', 'Business Profile', 'settings', 'vendor.screen', ['screen' => 'business-profile'], 'Account', 'marketplace.vendor.manage', 'vendor', 'Account'),
            $this->canonicalItem('vendor.kyc', 'KYC Documents', 'report', 'vendor.screen', ['screen' => 'business-profile'], 'Account', 'marketplace.vendor.manage', 'vendor', 'Account'),
            $this->canonicalItem('vendor.products', 'Products', 'store', 'vendor.screen', ['screen' => 'all-products'], 'Catalogue', 'marketplace.products.view', 'vendor', 'Catalogue'),
            $this->canonicalItem('vendor.services', 'Services', 'briefcase', 'vendor.screen', ['screen' => 'all-products'], 'Catalogue', 'marketplace.products.manage', 'vendor', 'Catalogue'),
            $this->canonicalItem('vendor.inventory', 'Inventory', 'branch', 'vendor.screen', ['screen' => 'stock'], 'Operations', 'marketplace.products.view', 'vendor', 'Operations'),
            $this->canonicalItem('vendor.enquiries', 'School Enquiries', 'school', 'vendor.screen', ['screen' => 'assigned-schools'], 'Partnerships', 'marketplace.vendor.manage', 'vendor', 'Partnerships'),
            $this->canonicalItem('vendor.quotations', 'Quotations', 'report', 'vendor.screen', ['screen' => 'school-catalogues'], 'Partnerships', 'marketplace.vendor.manage', 'vendor', 'Partnerships'),
            $this->canonicalItem('vendor.purchase-orders', 'Purchase Orders', 'report', 'vendor.screen', ['screen' => 'new-orders'], 'Orders', 'marketplace.orders.view', 'vendor', 'Orders'),
            $this->canonicalItem('vendor.orders', 'Orders', 'report', 'vendor.screen', ['screen' => 'processing'], 'Orders', 'marketplace.orders.view', 'vendor', 'Orders'),
            $this->canonicalItem('vendor.deliveries', 'Deliveries', 'branch', 'vendor.screen', ['screen' => 'shipped'], 'Orders', 'marketplace.orders.manage', 'vendor', 'Orders'),
            $this->canonicalItem('vendor.invoices', 'Invoices', 'report', 'vendor.screen', ['screen' => 'invoices'], 'Finance', 'marketplace.settlements.manage', 'vendor', 'Finance'),
            $this->canonicalItem('vendor.payments', 'Payments', 'calculator', 'vendor.screen', ['screen' => 'earnings'], 'Finance', 'marketplace.settlements.manage', 'vendor', 'Finance'),
            $this->canonicalItem('vendor.settlements', 'Settlements', 'report', 'vendor.screen', ['screen' => 'settlements'], 'Finance', 'marketplace.settlements.manage', 'vendor', 'Finance'),
            $this->canonicalItem('vendor.returns', 'Returns & Refunds', 'arrow', 'vendor.screen', ['screen' => 'return-requests'], 'Orders', 'marketplace.returns.update', 'vendor', 'Orders'),
            $this->canonicalItem('vendor.reviews', 'Reviews & Ratings', 'check', 'vendor.screen', ['screen' => 'product-reviews'], 'Experience', 'marketplace.vendor.manage', 'vendor', 'Experience'),
            $this->canonicalItem('vendor.support', 'Support Tickets', 'question', 'vendor.screen', ['screen' => 'tickets'], 'Help', 'marketplace.vendor.manage', 'vendor', 'Help'),
            $this->canonicalItem('vendor.reports', 'Business Reports', 'chart', 'vendor.screen', ['screen' => 'sales-analytics'], 'Insights', 'marketplace.view', 'vendor', 'Insights'),
            $this->canonicalItem('vendor.bank-details', 'Bank Details', 'settings', 'vendor.screen', ['screen' => 'bank-details'], 'Account', 'marketplace.vendor.manage', 'vendor', 'Account'),
        ];

        $standard = [
            'school_owner' => ['nav' => $schoolOwner],
            'school_admin' => ['nav' => $schoolAdmin],
            'principal' => ['nav' => $principal],
            'teacher' => ['nav' => $teacher],
            'student' => ['nav' => $student],
            'parent' => ['nav' => $parent],
            'accountant' => ['nav' => $accountant],
            'hr' => ['nav' => $hr],
            'librarian' => ['nav' => $librarian],
            'transport_manager' => ['nav' => $transport],
            'vendor' => ['vendor' => $vendor],
        ];

        return [
            'super_admin' => ['nav' => $platform, 'platform_menu' => $platform],
            ...$standard,
        ];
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

    private function createOrGetMenuItem(array $item, $permissions, string $roleSlug, string $placement): MenuItem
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

        $query = MenuItem::where('label', $item['label'])
            ->where('route', $item['route'])
            ->where('portal', $item['portal'] ?? null)
            ->where('item_key', $item['item_key'] ?? ($roleSlug.'.'.$placement.'.'.$item['label']));

        $existing = $query->first();

        if ($existing) {
            $existing->update($menuItemData);

            return $existing;
        }

        $menuItemData['item_key'] = $menuItemData['item_key'] ?? ($roleSlug.'.'.$placement.'.'.$item['label']);

        return MenuItem::create($menuItemData);
    }

    private function assignToRole(int $menuItemId, int $roleId, string $placement, int $position, bool $isPrimary): void
    {
        DB::table('role_menu_items')->updateOrInsert(
            ['role_id' => $roleId, 'menu_item_id' => $menuItemId, 'placement' => $placement],
            ['position' => $position, 'is_primary' => $isPrimary]
        );
    }

    private function getMenuConfig(): array
    {
        return [
            'super_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'platform'], 'sort_order' => 1, 'section' => 'Platform Overview', 'permission' => 'platform.analytics.view'],
                    ['label' => 'Schools', 'icon' => 'school', 'route' => 'website.schools', 'params' => ['workspace' => 'platform'], 'primary' => true, 'sort_order' => 2, 'section' => 'Platform Overview', 'permission' => 'platform.schools.view'],
                    ['label' => 'School Owners', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'users', 'role' => 'school_owner'], 'sort_order' => 3, 'section' => 'Platform Overview', 'permission' => 'platform.school_owners.manage'],
                    ['label' => 'Subscription Plans', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'plans'], 'sort_order' => 4, 'section' => 'Subscriptions & Billing', 'permission' => 'platform.plans.view'],
                    ['label' => 'Subscriptions', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'subscriptions'], 'sort_order' => 5, 'section' => 'Subscriptions & Billing', 'permission' => 'platform.subscriptions.view'],
                    ['label' => 'Platform Billing', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'invoices'], 'sort_order' => 6, 'section' => 'Subscriptions & Billing', 'permission' => 'platform.billing.view'],
                    ['label' => 'Vendor Management', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendors'], 'sort_order' => 7, 'section' => 'Commerce', 'permission' => 'platform.vendors.view'],
                    ['label' => 'Marketplace', 'icon' => 'marketplace', 'route' => 'super-admin.module', 'params' => ['module' => 'products'], 'sort_order' => 8, 'section' => 'Commerce', 'permission' => 'platform.marketplace.manage'],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'roles', 'workspace' => 'platform'], 'sort_order' => 9, 'section' => 'Administration', 'permission' => 'roles.view'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'permissions', 'workspace' => 'platform'], 'sort_order' => 10, 'section' => 'Administration', 'permission' => 'permissions.view'],
                    ['label' => 'Support Tickets', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'sort_order' => 11, 'section' => 'Administration', 'permission' => 'platform.support_tickets.view'],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'notifications'], 'sort_order' => 12, 'section' => 'Administration', 'permission' => 'platform.notifications.view'],
                    ['label' => 'Reports & Analytics', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports', 'workspace' => 'platform'], 'sort_order' => 13, 'section' => 'Insights & Security', 'permission' => 'platform.reports_analytics.view'],
                    ['label' => 'Audit Logs', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'audit-logs'], 'sort_order' => 14, 'section' => 'Insights & Security', 'permission' => 'platform.audit_logs.view'],
                    ['label' => 'System Settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'system-settings', 'workspace' => 'platform'], 'sort_order' => 15, 'section' => 'Insights & Security', 'permission' => 'platform.system_settings.manage'],
                    ['label' => 'Profile & Security', 'icon' => 'shield', 'route' => 'account.profile', 'sort_order' => 16, 'section' => 'Insights & Security', 'permission' => 'platform.profile_security.manage'],
                ],
                'quick_actions' => [
                    ['label' => 'Onboard School', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school'], 'sort_order' => 1, 'permission' => 'platform.schools.manage'],
                    ['label' => 'Review Approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals'], 'sort_order' => 2, 'permission' => 'platform.schools.manage'],
                    ['label' => 'Open Support Queue', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'sort_order' => 3, 'permission' => 'platform.support_tickets.manage'],
                    ['label' => 'New Vendor', 'icon' => 'store', 'route' => 'register', 'params' => ['module' => 'vendor'], 'sort_order' => 4],
                ],
            ],
            'school_owner' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'school_owner.dashboard.view'],
                    ['label' => 'Approvals Queue', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'primary' => true, 'sort_order' => 2, 'section' => 'Dashboard', 'permission' => 'school_owner.approvals.view'],
                    ['label' => 'Campuses & Branches', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'sort_order' => 3, 'section' => 'Campuses', 'permission' => 'school_owner.campuses.view'],
                    ['label' => 'Operating Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 4, 'section' => 'Reports', 'permission' => 'school_owner.reports.view'],
                    ['label' => 'Users & Leaders', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 5, 'section' => 'People', 'permission' => 'school_owner.users.view'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'super-admin.module', 'params' => ['module' => 'hr'], 'sort_order' => 6, 'section' => 'People', 'permission' => 'school_owner.hr.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'payroll'], 'sort_order' => 7, 'section' => 'People', 'permission' => 'school_owner.payroll.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'super-admin.module', 'params' => ['module' => 'front-office'], 'sort_order' => 8, 'section' => 'Operations', 'permission' => 'school_owner.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'super-admin.module', 'params' => ['module' => 'events'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'school_owner.events.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 10, 'section' => 'Operations', 'permission' => 'school_owner.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 11, 'section' => 'Operations', 'permission' => 'school_owner.transport.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'super-admin.module', 'params' => ['module' => 'hostel'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'school_owner.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'inventory'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'school_owner.inventory.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'super-admin.module', 'params' => ['module' => 'health'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'school_owner.health.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 15, 'section' => 'Operations', 'permission' => 'school_owner.communication.view'],
                    ['label' => 'Branding & Settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'sort_order' => 16, 'section' => 'Settings', 'permission' => 'school_owner.settings.view'],
                    ['label' => 'Audit & History', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 17, 'section' => 'Settings', 'permission' => 'school_owner.audit.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Approvals', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'sort_order' => 1, 'permission' => 'school_owner.approvals.view'],
                    ['label' => 'Operating Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 2, 'permission' => 'school_owner.reports.view'],
                ],
            ],
            'school_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_admin'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'school_admin.dashboard.view'],
                    ['label' => 'Admissions', 'icon' => 'report', 'route' => 'school-admin.admissions.index', 'primary' => true, 'sort_order' => 2, 'section' => 'Academics', 'permission' => 'school_admin.admissions.view'],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index', 'sort_order' => 3, 'section' => 'Academics', 'permission' => 'school_admin.students.view'],
                    ['label' => 'Guardians', 'icon' => 'heart', 'route' => 'school-admin.guardians.index', 'sort_order' => 4, 'section' => 'Academics', 'permission' => 'school_admin.guardians.view'],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index', 'sort_order' => 5, 'section' => 'Academics', 'permission' => 'school_admin.academics.view'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index', 'sort_order' => 6, 'section' => 'Academics', 'permission' => 'school_admin.timetable.view'],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.index', 'sort_order' => 7, 'section' => 'Academics', 'permission' => 'school_admin.attendance.view'],
                    ['label' => 'Examinations', 'icon' => 'chart', 'route' => 'school-admin.examinations.index', 'sort_order' => 8, 'section' => 'Academics', 'permission' => 'school_admin.examinations.view'],
                    ['label' => 'Finance', 'icon' => 'calculator', 'route' => 'school-admin.finance.index', 'sort_order' => 9, 'section' => 'Finance', 'permission' => 'school_admin.finance.view'],
                    ['label' => 'Documents & Certificates', 'icon' => 'report', 'route' => 'school-admin.documents.index', 'sort_order' => 10, 'section' => 'Academics', 'permission' => 'school_admin.documents.view'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'super-admin.module', 'params' => ['module' => 'hr'], 'sort_order' => 11, 'section' => 'People', 'permission' => 'school_admin.hr.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'payroll'], 'sort_order' => 12, 'section' => 'People', 'permission' => 'school_admin.payroll.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'super-admin.module', 'params' => ['module' => 'hostel'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'school_admin.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'inventory'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'school_admin.inventory.view'],
                    ['label' => 'Learning Management', 'icon' => 'book', 'route' => 'school-admin.lms.index', 'sort_order' => 15, 'section' => 'Academics', 'permission' => 'school_admin.lms.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'super-admin.module', 'params' => ['module' => 'health'], 'sort_order' => 16, 'section' => 'Operations', 'permission' => 'school_admin.health.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 17, 'section' => 'Reports', 'permission' => 'school_admin.reports.view'],
                    ['label' => 'Help Desk', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'help-desk'], 'sort_order' => 18, 'section' => 'Operations', 'permission' => 'school_admin.help_desk.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 19, 'section' => 'Operations', 'permission' => 'school_admin.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 20, 'section' => 'Operations', 'permission' => 'school_admin.transport.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'super-admin.module', 'params' => ['module' => 'front-office'], 'sort_order' => 21, 'section' => 'Operations', 'permission' => 'school_admin.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'super-admin.module', 'params' => ['module' => 'events'], 'sort_order' => 22, 'section' => 'Operations', 'permission' => 'school_admin.events.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 23, 'section' => 'Operations', 'permission' => 'school_admin.communication.view'],
                    ['label' => 'Users & Roles', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 24, 'section' => 'People', 'permission' => 'school_admin.users.view'],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'roles'], 'sort_order' => 25, 'permission' => 'school_admin.roles.view', 'item_key' => 'school-roles', 'section' => 'Settings'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'permissions'], 'sort_order' => 26, 'permission' => 'school_admin.permissions.view', 'item_key' => 'school-permissions', 'section' => 'Settings'],
                    ['label' => 'Settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'sort_order' => 27, 'section' => 'Settings', 'permission' => 'school_admin.settings.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Add Student', 'icon' => 'plus', 'route' => 'school-admin.students.create', 'sort_order' => 1, 'permission' => 'school_admin.students.manage'],
                    ['label' => 'New Enquiry', 'icon' => 'report', 'route' => 'school-admin.admissions.enquiries.create', 'sort_order' => 2, 'permission' => 'school_admin.admissions.manage'],
                    ['label' => 'Mark Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.student', 'sort_order' => 3, 'permission' => 'school_admin.attendance.manage'],
                    ['label' => 'New Admission', 'icon' => 'plus', 'route' => 'school-admin.admissions.create', 'sort_order' => 4, 'permission' => 'school_admin.admissions.manage'],
                ],
            ],
            'principal' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'principal'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'principal.dashboard.view'],
                    ['label' => 'Exams & Results', 'icon' => 'chart', 'route' => 'school-admin.examinations.index', 'primary' => true, 'sort_order' => 2, 'section' => 'Academics', 'permission' => 'principal.examinations.view'],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index', 'sort_order' => 3, 'section' => 'Academics', 'permission' => 'principal.academics.view'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index', 'sort_order' => 4, 'section' => 'Academics', 'permission' => 'principal.timetable.view'],
                    ['label' => 'Attendance Oversight', 'icon' => 'check', 'route' => 'school-admin.attendance.index', 'sort_order' => 5, 'section' => 'Academics', 'permission' => 'principal.attendance.view'],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index', 'sort_order' => 6, 'section' => 'Academics', 'permission' => 'principal.students.view'],
                    ['label' => 'Admissions Review', 'icon' => 'report', 'route' => 'school-admin.admissions.screen', 'params' => ['screen' => 'approvals'], 'sort_order' => 7, 'section' => 'Academics', 'permission' => 'principal.admissions.view'],
                    ['label' => 'Staff Requests', 'icon' => 'users', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'sort_order' => 8, 'section' => 'People', 'permission' => 'principal.staff_requests.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'principal.communication.view'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'super-admin.module', 'params' => ['module' => 'hr'], 'sort_order' => 10, 'section' => 'People', 'permission' => 'principal.hr.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'super-admin.module', 'params' => ['module' => 'front-office'], 'sort_order' => 11, 'section' => 'Operations', 'permission' => 'principal.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'super-admin.module', 'params' => ['module' => 'events'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'principal.events.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'principal.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'principal.transport.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'super-admin.module', 'params' => ['module' => 'hostel'], 'sort_order' => 15, 'section' => 'Operations', 'permission' => 'principal.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'inventory'], 'sort_order' => 16, 'section' => 'Operations', 'permission' => 'principal.inventory.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'super-admin.module', 'params' => ['module' => 'health'], 'sort_order' => 17, 'section' => 'Operations', 'permission' => 'principal.health.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 18, 'section' => 'Reports', 'permission' => 'principal.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Results', 'icon' => 'chart', 'route' => 'school-admin.examinations.screen', 'params' => ['screen' => 'publishing'], 'sort_order' => 1, 'permission' => 'principal.examinations.manage'],
                    ['label' => 'Issue Notice', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 2, 'permission' => 'principal.communication.view'],
                ],
            ],
            'teacher' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'teacher'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'teacher.dashboard.view'],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance'], 'primary' => true, 'sort_order' => 2, 'section' => 'Classroom', 'permission' => 'teacher.attendance.view'],
                    ['label' => 'My Classes', 'icon' => 'school', 'route' => 'teacher.screen', 'params' => ['screen' => 'my-classes'], 'sort_order' => 3, 'section' => 'Classroom', 'permission' => 'teacher.classes.view'],
                    ['label' => 'Student List', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'student-list'], 'sort_order' => 4, 'section' => 'Classroom', 'permission' => 'teacher.students.view'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'timetable'], 'sort_order' => 5, 'section' => 'Classroom', 'permission' => 'teacher.timetable.view'],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 6, 'section' => 'Classroom', 'permission' => 'teacher.homework.view'],
                    ['label' => 'Lesson Planning', 'icon' => 'report', 'route' => 'teacher.screen', 'params' => ['screen' => 'lesson-planning'], 'sort_order' => 7, 'section' => 'Classroom', 'permission' => 'teacher.lesson_planning.view'],
                    ['label' => 'Marks Entry', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry'], 'sort_order' => 8, 'section' => 'Classroom', 'permission' => 'teacher.marks_entry.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'teacher.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 9, 'section' => 'Account', 'permission' => 'teacher.communication.view'],
                    ['label' => 'Leave', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 10, 'section' => 'Account', 'permission' => 'teacher.leave.view'],
                    ['label' => 'Payslips', 'icon' => 'calculator', 'route' => 'teacher.screen', 'params' => ['screen' => 'payslips'], 'sort_order' => 11, 'section' => 'Account', 'permission' => 'teacher.payslips.view'],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12, 'section' => 'Account', 'permission' => 'teacher.profile.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Mark Attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance'], 'sort_order' => 1, 'permission' => 'teacher.attendance.manage'],
                    ['label' => 'Set Homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 2, 'permission' => 'teacher.homework.manage'],
                    ['label' => 'Marks Entry', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry'], 'sort_order' => 3, 'permission' => 'teacher.marks_entry.manage'],
                ],
            ],
            'student' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'student'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'student.dashboard.view'],
                    ['label' => 'Assignments', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'homework'], 'primary' => true, 'sort_order' => 2, 'section' => 'Learning', 'permission' => 'student.assignments.view'],
                    ['label' => 'Submit Work', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission'], 'sort_order' => 3, 'section' => 'Learning', 'permission' => 'student.assignments.manage'],
                    ['label' => 'My Timetable', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'timetable'], 'sort_order' => 4, 'section' => 'Learning', 'permission' => 'student.timetable.view'],
                    ['label' => 'Courses', 'icon' => 'graduation', 'route' => 'student.screen', 'params' => ['screen' => 'courses'], 'sort_order' => 5, 'section' => 'Learning', 'permission' => 'student.courses.view'],
                    ['label' => 'Study Materials', 'icon' => 'report', 'route' => 'student.screen', 'params' => ['screen' => 'study-materials'], 'sort_order' => 6, 'section' => 'Learning', 'permission' => 'student.study_materials.view'],
                    ['label' => 'Online Examination', 'icon' => 'clock', 'route' => 'student.screen', 'params' => ['screen' => 'online-examination'], 'sort_order' => 7, 'section' => 'Learning', 'permission' => 'student.online_examination.view'],
                    ['label' => 'Results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results'], 'sort_order' => 8, 'section' => 'Learning', 'permission' => 'student.results.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'library'], 'sort_order' => 9, 'section' => 'Campus Life', 'permission' => 'student.library.view'],
                    ['label' => 'Calendar', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'calendar'], 'sort_order' => 10, 'section' => 'Campus Life', 'permission' => 'student.calendar.view'],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'student.screen', 'params' => ['screen' => 'notifications'], 'sort_order' => 11, 'section' => 'Account', 'permission' => 'student.notifications.view'],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'student.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12, 'section' => 'Account', 'permission' => 'student.profile.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Submit Assignment', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission'], 'sort_order' => 1, 'permission' => 'student.assignments.manage'],
                    ['label' => 'View Results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results'], 'sort_order' => 2, 'permission' => 'student.results.view'],
                ],
            ],
            'parent' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'parent'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'parent.dashboard.view'],
                    ['label' => 'Fees & Receipts', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees'], 'primary' => true, 'sort_order' => 2, 'section' => 'Finance', 'permission' => 'parent.fees.view'],
                    ['label' => 'Child Overview', 'icon' => 'student', 'route' => 'parent.screen', 'params' => ['screen' => 'child-profile'], 'sort_order' => 3, 'section' => 'Academics', 'permission' => 'parent.child_overview.view'],
                    ['label' => 'Attendance', 'icon' => 'chart', 'route' => 'parent.screen', 'params' => ['screen' => 'attendance'], 'sort_order' => 4, 'section' => 'Academics', 'permission' => 'parent.attendance.view'],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'parent.screen', 'params' => ['screen' => 'homework'], 'sort_order' => 5, 'section' => 'Academics', 'permission' => 'parent.homework.view'],
                    ['label' => 'Examination', 'icon' => 'graduation', 'route' => 'parent.screen', 'params' => ['screen' => 'examination'], 'sort_order' => 6, 'section' => 'Academics', 'permission' => 'parent.examination.view'],
                    ['label' => 'Applications', 'icon' => 'report', 'route' => 'parent.screen', 'params' => ['screen' => 'applications'], 'sort_order' => 7, 'section' => 'Academics', 'permission' => 'parent.applications.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'parent.screen', 'params' => ['screen' => 'transport'], 'sort_order' => 8, 'section' => 'Campus Life', 'permission' => 'parent.transport.view'],
                    ['label' => 'Leave Requests', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 9, 'section' => 'Academics', 'permission' => 'parent.leave.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 10, 'section' => 'Account', 'permission' => 'parent.communication.view'],
                    ['label' => 'Marketplace', 'icon' => 'store', 'route' => 'parent.screen', 'params' => ['screen' => 'marketplace'], 'sort_order' => 11, 'section' => 'Campus Life', 'permission' => 'parent.marketplace.view'],
                    ['label' => 'Profile', 'icon' => 'settings', 'route' => 'parent.screen', 'params' => ['screen' => 'profile'], 'sort_order' => 12, 'section' => 'Account', 'permission' => 'parent.profile.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Pay Fees', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees', 'action' => 'pay'], 'sort_order' => 1, 'permission' => 'parent.fees.manage'],
                    ['label' => 'Request Leave', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave'], 'sort_order' => 2, 'permission' => 'parent.leave.manage'],
                    ['label' => 'Message School', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication'], 'sort_order' => 3, 'permission' => 'parent.communication.view'],
                ],
            ],
            'accountant' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'accountant'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'accountant.dashboard.view'],
                    ['label' => 'Charges & Invoices', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice'], 'primary' => true, 'sort_order' => 2, 'section' => 'Finance', 'permission' => 'accountant.invoices.view'],
                    ['label' => 'Fee Collection', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection'], 'sort_order' => 3, 'section' => 'Finance', 'permission' => 'accountant.collection.view'],
                    ['label' => 'Outstanding Dues', 'icon' => 'warning', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'outstanding'], 'sort_order' => 4, 'section' => 'Finance', 'permission' => 'accountant.outstanding.view'],
                    ['label' => 'Receipts', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'receipt'], 'sort_order' => 5, 'section' => 'Finance', 'permission' => 'accountant.receipts.view'],
                    ['label' => 'Refunds', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'refunds'], 'sort_order' => 6, 'section' => 'Finance', 'permission' => 'accountant.refunds.view'],
                    ['label' => 'Income & Expenses', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'income'], 'sort_order' => 7, 'section' => 'Finance', 'permission' => 'accountant.income_expenses.view'],
                    ['label' => 'Ledger & Accounts', 'icon' => 'book', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'accounts'], 'sort_order' => 8, 'section' => 'Finance', 'permission' => 'accountant.ledger.view'],
                    ['label' => 'Reconciliation', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reconciliation'], 'sort_order' => 9, 'section' => 'Finance', 'permission' => 'accountant.reconciliation.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reports'], 'sort_order' => 10, 'section' => 'Reports', 'permission' => 'accountant.reports.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'payroll'], 'sort_order' => 11, 'section' => 'People', 'permission' => 'accountant.payroll.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'inventory'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'accountant.inventory.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'accountant.communication.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Collect Payment', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection'], 'sort_order' => 1, 'permission' => 'accountant.collection.manage'],
                    ['label' => 'Raise Invoice', 'icon' => 'plus', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice'], 'sort_order' => 2, 'permission' => 'accountant.invoices.manage'],
                ],
            ],
            'hr' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'hr'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'hr.dashboard.view'],
                    ['label' => 'Leave Requests', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'primary' => true, 'sort_order' => 2, 'section' => 'People', 'permission' => 'hr.leave_requests.view'],
                    ['label' => 'Employees', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'hr'], 'sort_order' => 3, 'section' => 'People', 'permission' => 'hr.employees.view'],
                    ['label' => 'Staff Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'staff'], 'sort_order' => 4, 'section' => 'People', 'permission' => 'hr.staff_attendance.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'payroll'], 'sort_order' => 5, 'section' => 'People', 'permission' => 'hr.payroll.view'],
                    ['label' => 'Departments', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'hr'], 'sort_order' => 6, 'section' => 'People', 'permission' => 'hr.departments.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 7, 'section' => 'Operations', 'permission' => 'hr.communication.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'super-admin.module', 'params' => ['module' => 'front-office'], 'sort_order' => 8, 'section' => 'Operations', 'permission' => 'hr.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'super-admin.module', 'params' => ['module' => 'events'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'hr.events.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 10, 'section' => 'Reports', 'permission' => 'hr.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Leave', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'sort_order' => 1, 'permission' => 'hr.leave_requests.manage'],
                    ['label' => 'Prepare Payroll', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'payroll'], 'sort_order' => 2, 'permission' => 'hr.payroll.manage'],
                ],
            ],
            'librarian' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'librarian'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'librarian.dashboard.view'],
                    ['label' => 'Issue & Return', 'icon' => 'book', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'primary' => true, 'sort_order' => 2, 'section' => 'Library', 'permission' => 'librarian.issue_return.view'],
                    ['label' => 'Catalogue', 'icon' => 'search', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 3, 'section' => 'Library', 'permission' => 'librarian.catalogue.view'],
                    ['label' => 'Members & Loans', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 4, 'section' => 'Library', 'permission' => 'librarian.members_loans.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 5, 'section' => 'Operations', 'permission' => 'librarian.communication.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 6, 'section' => 'Reports', 'permission' => 'librarian.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Issue a Book', 'icon' => 'book', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 1, 'permission' => 'librarian.issue_return.manage'],
                    ['label' => 'Return a Book', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'library'], 'sort_order' => 2, 'permission' => 'librarian.issue_return.manage'],
                ],
            ],
            'transport_manager' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'transport_manager'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'transport_manager.dashboard.view'],
                    ['label' => 'Rider Allocation', 'icon' => 'student', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'primary' => true, 'sort_order' => 2, 'section' => 'Transport', 'permission' => 'transport_manager.rider_allocation.view'],
                    ['label' => 'Fleet & Vehicles', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 3, 'section' => 'Transport', 'permission' => 'transport_manager.fleet.view'],
                    ['label' => 'Routes & Stops', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 4, 'section' => 'Transport', 'permission' => 'transport_manager.routes.view'],
                    ['label' => 'Drivers', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 5, 'section' => 'Transport', 'permission' => 'transport_manager.drivers.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'communication'], 'sort_order' => 6, 'section' => 'Operations', 'permission' => 'transport_manager.communication.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'reports'], 'sort_order' => 7, 'section' => 'Reports', 'permission' => 'transport_manager.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Allocate Rider', 'icon' => 'student', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 1, 'permission' => 'transport_manager.rider_allocation.manage'],
                    ['label' => 'Check Routes', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'transport'], 'sort_order' => 2, 'permission' => 'transport_manager.routes.manage'],
                ],
            ],
            'vendor' => [
                'vendor' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'vendor.dashboard', 'params' => [], 'sort_order' => 1, 'portal' => 'vendor', 'section' => 'Workspace', 'parent_label' => 'Dashboard', 'item_key' => 'dashboard', 'permission' => 'marketplace.view'],
                    ['label' => 'Sales Analytics', 'icon' => 'chart', 'route' => 'vendor.screen', 'params' => ['screen' => 'sales-analytics'], 'sort_order' => 2, 'portal' => 'vendor', 'section' => 'Workspace', 'parent_label' => 'Dashboard', 'item_key' => 'sales-analytics', 'permission' => 'marketplace.view'],
                    ['label' => 'All Products', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'all-products'], 'sort_order' => 3, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'all-products', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Add Product', 'icon' => 'plus', 'route' => 'vendor.screen', 'params' => ['screen' => 'add-product'], 'sort_order' => 4, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'add-product', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Categories', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'categories'], 'sort_order' => 5, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'categories', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Variants', 'icon' => 'store', 'route' => 'vendor.screen', 'params' => ['screen' => 'variants'], 'sort_order' => 6, 'portal' => 'vendor', 'section' => 'Catalogue', 'parent_label' => 'Products', 'item_key' => 'variants', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Stock', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'stock'], 'sort_order' => 7, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'stock', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Warehouses', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'warehouses'], 'sort_order' => 8, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'warehouses', 'permission' => 'marketplace.products.view'],
                    ['label' => 'Stock Adjustments', 'icon' => 'branch', 'route' => 'vendor.screen', 'params' => ['screen' => 'stock-adjustments'], 'sort_order' => 9, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Inventory', 'item_key' => 'stock-adjustments', 'permission' => 'marketplace.products.view'],
                    ['label' => 'New', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'new-orders'], 'sort_order' => 10, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'new-orders', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Processing', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'processing'], 'sort_order' => 11, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'processing', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Shipped', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'shipped'], 'sort_order' => 12, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'shipped', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Delivered', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'delivered'], 'sort_order' => 13, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'delivered', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Cancelled', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'cancelled'], 'sort_order' => 14, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Orders', 'item_key' => 'cancelled', 'permission' => 'marketplace.orders.view'],
                    ['label' => 'Return Requests', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'return-requests'], 'sort_order' => 15, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'return-requests', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Exchanges', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'exchanges'], 'sort_order' => 16, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'exchanges', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Refunds', 'icon' => 'arrow', 'route' => 'vendor.screen', 'params' => ['screen' => 'refunds'], 'sort_order' => 17, 'portal' => 'vendor', 'section' => 'Operations', 'parent_label' => 'Returns', 'item_key' => 'refunds', 'permission' => 'marketplace.returns.update'],
                    ['label' => 'Assigned Schools', 'icon' => 'school', 'route' => 'vendor.screen', 'params' => ['screen' => 'assigned-schools'], 'sort_order' => 18, 'portal' => 'vendor', 'section' => 'Partnerships', 'parent_label' => 'Schools', 'item_key' => 'assigned-schools', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'School-Specific Catalogues', 'icon' => 'school', 'route' => 'vendor.screen', 'params' => ['screen' => 'school-catalogues'], 'sort_order' => 19, 'portal' => 'vendor', 'section' => 'Partnerships', 'parent_label' => 'Schools', 'item_key' => 'school-catalogues', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Earnings', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'earnings'], 'sort_order' => 20, 'portal' => 'vendor', 'section' => 'Finance', 'parent_label' => 'Money', 'item_key' => 'earnings', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Commissions', 'icon' => 'calculator', 'route' => 'vendor.screen', 'params' => ['screen' => 'commissions'], 'sort_order' => 21, 'portal' => 'vendor', 'section' => 'Finance', 'parent_label' => 'Money', 'item_key' => 'commissions', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Settlements', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'settlements'], 'sort_order' => 22, 'portal' => 'vendor', 'section' => 'Finance', 'parent_label' => 'Money', 'item_key' => 'settlements', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Invoices', 'icon' => 'report', 'route' => 'vendor.screen', 'params' => ['screen' => 'invoices'], 'sort_order' => 23, 'portal' => 'vendor', 'section' => 'Finance', 'parent_label' => 'Money', 'item_key' => 'invoices', 'permission' => 'marketplace.settlements.manage'],
                    ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'vendor.screen', 'params' => ['screen' => 'coupons'], 'sort_order' => 24, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'coupons', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Offers', 'icon' => 'tag', 'route' => 'vendor.screen', 'params' => ['screen' => 'offers'], 'sort_order' => 25, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'offers', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Discounts', 'icon' => 'tag', 'route' => 'vendor.screen', 'params' => ['screen' => 'discounts'], 'sort_order' => 26, 'portal' => 'vendor', 'section' => 'Growth', 'parent_label' => 'Promotions', 'item_key' => 'discounts', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Product Reviews', 'icon' => 'check', 'route' => 'vendor.screen', 'params' => ['screen' => 'product-reviews'], 'sort_order' => 27, 'portal' => 'vendor', 'section' => 'Experience', 'parent_label' => 'Reviews', 'item_key' => 'product-reviews', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Responses', 'icon' => 'check', 'route' => 'vendor.screen', 'params' => ['screen' => 'responses'], 'sort_order' => 28, 'portal' => 'vendor', 'section' => 'Experience', 'parent_label' => 'Reviews', 'item_key' => 'responses', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Tickets', 'icon' => 'question', 'route' => 'vendor.screen', 'params' => ['screen' => 'tickets'], 'sort_order' => 29, 'portal' => 'vendor', 'section' => 'Help', 'parent_label' => 'Support', 'item_key' => 'tickets', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Customer Support', 'icon' => 'question', 'route' => 'vendor.screen', 'params' => ['screen' => 'customer-support'], 'sort_order' => 30, 'portal' => 'vendor', 'section' => 'Help', 'parent_label' => 'Support', 'item_key' => 'customer-support', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Business Profile', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'business-profile'], 'sort_order' => 31, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'business-profile', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Bank Details', 'icon' => 'settings', 'route' => 'vendor.screen', 'params' => ['screen' => 'bank-details'], 'sort_order' => 32, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'bank-details', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Staff', 'icon' => 'users', 'route' => 'vendor.screen', 'params' => ['screen' => 'staff'], 'sort_order' => 33, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'staff', 'permission' => 'marketplace.vendor.manage'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'vendor.screen', 'params' => ['screen' => 'permissions'], 'sort_order' => 34, 'portal' => 'vendor', 'section' => 'Account', 'parent_label' => 'Settings', 'item_key' => 'permissions', 'permission' => 'marketplace.vendor.manage'],
                ],
            ],
        ];
    }
}
