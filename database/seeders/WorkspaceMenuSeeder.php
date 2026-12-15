<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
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
                    $menuItem = $this->createOrGetMenuItem($item, $permissions, $roleSlug, $placement);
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
                    // Dashboard & Insights
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'platform'], 'sort_order' => 1, 'section' => 'Dashboard & Insights', 'permission' => 'platform.schools.view'],
                    ['label' => 'Platform Analytics', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'analytics'], 'sort_order' => 2, 'section' => 'Dashboard & Insights', 'permission' => 'platform.analytics.view'],
                    ['label' => 'System Health', 'icon' => 'heart', 'route' => 'super-admin.module', 'params' => ['module' => 'health'], 'sort_order' => 3, 'section' => 'Dashboard & Insights', 'permission' => 'platform.health.view'],

                    // School Lifecycle
                    ['label' => 'School Directory', 'icon' => 'school', 'route' => 'super-admin.schools', 'primary' => true, 'sort_order' => 10, 'section' => 'School Lifecycle', 'permission' => 'platform.schools.view'],
                    ['label' => 'School Approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals'], 'sort_order' => 11, 'section' => 'School Lifecycle', 'permission' => 'platform.schools.manage'],
                    ['label' => 'Onboard School', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school'], 'sort_order' => 12, 'section' => 'School Lifecycle', 'permission' => 'platform.schools.manage'],
                    ['label' => 'Branches', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'branches'], 'sort_order' => 13, 'section' => 'School Lifecycle', 'permission' => 'platform.branches.view'],

                    // Subscription & Billing
                    ['label' => 'Plans & Pricing', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'plans'], 'sort_order' => 20, 'section' => 'Subscription & Billing', 'permission' => 'platform.plans.view'],
                    ['label' => 'Subscriptions', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'subscriptions'], 'sort_order' => 21, 'section' => 'Subscription & Billing', 'permission' => 'platform.subscriptions.view'],
                    ['label' => 'Invoices', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'invoices'], 'sort_order' => 22, 'section' => 'Subscription & Billing', 'permission' => 'platform.invoices.view'],
                    ['label' => 'Transactions', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'transactions'], 'sort_order' => 23, 'section' => 'Subscription & Billing', 'permission' => 'platform.transactions.view'],
                    ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'coupons'], 'sort_order' => 24, 'section' => 'Subscription & Billing', 'permission' => 'platform.coupons.view'],

                    // Marketplace & Vendors
                    ['label' => 'Vendor Directory', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendors'], 'sort_order' => 30, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.vendors.view'],
                    ['label' => 'Vendor Approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'vendor-approvals'], 'sort_order' => 31, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.vendor_approvals.view'],
                    ['label' => 'Product Approvals', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'product-approvals'], 'sort_order' => 32, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.product_approvals.view'],
                    ['label' => 'Categories', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'categories'], 'sort_order' => 33, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.categories.view'],
                    ['label' => 'Commissions', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'commissions'], 'sort_order' => 34, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.commissions.view'],
                    ['label' => 'Settlements', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'settlements'], 'sort_order' => 35, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.settlements.view'],
                    ['label' => 'Products', 'icon' => 'marketplace', 'route' => 'super-admin.module', 'params' => ['module' => 'products'], 'sort_order' => 36, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.products.view'],
                    ['label' => 'Orders', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'orders'], 'sort_order' => 37, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.orders.view'],
                    ['label' => 'Returns & Refunds', 'icon' => 'arrow', 'route' => 'super-admin.module', 'params' => ['module' => 'returns'], 'sort_order' => 38, 'section' => 'Marketplace & Vendors', 'permission' => 'platform.returns.view'],

                    // Identity & Access
                    ['label' => 'Users', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'users'], 'sort_order' => 40, 'section' => 'Identity & Access', 'permission' => 'platform.users.view'],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'roles'], 'sort_order' => 41, 'section' => 'Identity & Access', 'permission' => 'platform.roles.view', 'item_key' => 'roles'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'permissions'], 'sort_order' => 42, 'section' => 'Identity & Access', 'permission' => 'platform.permissions.view', 'item_key' => 'permissions'],
                    ['label' => 'Access Policies', 'icon' => 'key', 'route' => 'super-admin.module', 'params' => ['module' => 'roles-permissions'], 'sort_order' => 43, 'section' => 'Identity & Access', 'permission' => 'platform.roles.view'],

                    // Platform Operations
                    ['label' => 'Tenant Workspaces', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'tenants'], 'sort_order' => 50, 'section' => 'Platform Operations', 'permission' => 'platform.tenants.view'],
                    ['label' => 'Feature Flags', 'icon' => 'flag', 'route' => 'super-admin.module', 'params' => ['module' => 'features'], 'sort_order' => 51, 'section' => 'Platform Operations', 'permission' => 'platform.features.view'],
                    ['label' => 'Audit Logs', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'audit-logs'], 'sort_order' => 52, 'section' => 'Platform Operations', 'permission' => 'platform.audit_logs.view'],
                    ['label' => 'Support Tickets', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'sort_order' => 53, 'section' => 'Platform Operations', 'permission' => 'platform.support_tickets.view'],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'notifications'], 'sort_order' => 54, 'section' => 'Platform Operations', 'permission' => 'platform.notifications.view'],
                    ['label' => 'Platform Settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'sort_order' => 55, 'section' => 'Platform Operations', 'permission' => 'platform.settings.view'],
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
                    ['label' => 'Campuses & Branches', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 3, 'section' => 'Campuses', 'permission' => 'school_owner.campuses.view'],
                    ['label' => 'Operating Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 4, 'section' => 'Reports', 'permission' => 'school_owner.reports.view'],
                    ['label' => 'Users & Leaders', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 5, 'section' => 'People', 'permission' => 'school_owner.users.view'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 6, 'section' => 'People', 'permission' => 'school_owner.hr.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 7, 'section' => 'People', 'permission' => 'school_owner.payroll.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 8, 'section' => 'Operations', 'permission' => 'school_owner.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'school_owner.events.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 10, 'section' => 'Operations', 'permission' => 'school_owner.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 11, 'section' => 'Operations', 'permission' => 'school_owner.transport.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'school_owner.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'school_owner.inventory.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'school_owner.health.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 15, 'section' => 'Operations', 'permission' => 'school_owner.communication.view'],
                    ['label' => 'Branding & Settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 16, 'section' => 'Settings', 'permission' => 'school_owner.settings.view'],
                    ['label' => 'Audit & History', 'icon' => 'report', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 17, 'section' => 'Settings', 'permission' => 'school_owner.audit.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Approvals', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'sort_order' => 1, 'permission' => 'school_owner.approvals.view'],
                    ['label' => 'Operating Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 2, 'permission' => 'school_owner.reports.view'],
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
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 11, 'section' => 'People', 'permission' => 'school_admin.hr.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 12, 'section' => 'People', 'permission' => 'school_admin.payroll.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'school_admin.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'school_admin.inventory.view'],
                    ['label' => 'Learning Management', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'lms'], 'sort_order' => 15, 'section' => 'Academics', 'permission' => 'school_admin.lms.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 16, 'section' => 'Operations', 'permission' => 'school_admin.health.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 17, 'section' => 'Reports', 'permission' => 'school_admin.reports.view'],
                    ['label' => 'Help Desk', 'icon' => 'question', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'help-desk'], 'sort_order' => 18, 'section' => 'Operations', 'permission' => 'school_admin.help_desk.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 19, 'section' => 'Operations', 'permission' => 'school_admin.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 20, 'section' => 'Operations', 'permission' => 'school_admin.transport.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 21, 'section' => 'Operations', 'permission' => 'school_admin.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 22, 'section' => 'Operations', 'permission' => 'school_admin.events.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 23, 'section' => 'Operations', 'permission' => 'school_admin.communication.view'],
                    ['label' => 'Users & Roles', 'icon' => 'users', 'route' => 'school-admin.users.index', 'sort_order' => 24, 'section' => 'People', 'permission' => 'school_admin.users.view'],
                    ['label' => 'Roles', 'icon' => 'users', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'roles'], 'sort_order' => 25, 'permission' => 'school_admin.roles.view', 'item_key' => 'school-roles', 'section' => 'Settings'],
                    ['label' => 'Permissions', 'icon' => 'shield', 'route' => 'school-admin.operations.screen', 'params' => ['module' => 'settings', 'screen' => 'permissions'], 'sort_order' => 26, 'permission' => 'school_admin.permissions.view', 'item_key' => 'school-permissions', 'section' => 'Settings'],
                    ['label' => 'Settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings'], 'sort_order' => 27, 'section' => 'Settings', 'permission' => 'school_admin.settings.view'],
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
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'principal.communication.view'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 10, 'section' => 'People', 'permission' => 'principal.hr.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 11, 'section' => 'Operations', 'permission' => 'principal.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'principal.events.view'],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'principal.library.view'],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 14, 'section' => 'Operations', 'permission' => 'principal.transport.view'],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel'], 'sort_order' => 15, 'section' => 'Operations', 'permission' => 'principal.hostel.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 16, 'section' => 'Operations', 'permission' => 'principal.inventory.view'],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health'], 'sort_order' => 17, 'section' => 'Operations', 'permission' => 'principal.health.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 18, 'section' => 'Reports', 'permission' => 'principal.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Results', 'icon' => 'chart', 'route' => 'school-admin.examinations.screen', 'params' => ['screen' => 'publishing'], 'sort_order' => 1, 'permission' => 'principal.examinations.manage'],
                    ['label' => 'Issue Notice', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 2, 'permission' => 'principal.communication.view'],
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
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 11, 'section' => 'People', 'permission' => 'accountant.payroll.view'],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory'], 'sort_order' => 12, 'section' => 'Operations', 'permission' => 'accountant.inventory.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 13, 'section' => 'Operations', 'permission' => 'accountant.communication.view'],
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
                    ['label' => 'Employees', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 3, 'section' => 'People', 'permission' => 'hr.employees.view'],
                    ['label' => 'Staff Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'staff'], 'sort_order' => 4, 'section' => 'People', 'permission' => 'hr.staff_attendance.view'],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 5, 'section' => 'People', 'permission' => 'hr.payroll.view'],
                    ['label' => 'Departments', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr'], 'sort_order' => 6, 'section' => 'People', 'permission' => 'hr.departments.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 7, 'section' => 'Operations', 'permission' => 'hr.communication.view'],
                    ['label' => 'Front Office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office'], 'sort_order' => 8, 'section' => 'Operations', 'permission' => 'hr.front_office.view'],
                    ['label' => 'Events & Calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events'], 'sort_order' => 9, 'section' => 'Operations', 'permission' => 'hr.events.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 10, 'section' => 'Reports', 'permission' => 'hr.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Review Leave', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'sort_order' => 1, 'permission' => 'hr.leave_requests.manage'],
                    ['label' => 'Prepare Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll'], 'sort_order' => 2, 'permission' => 'hr.payroll.manage'],
                ],
            ],
            'librarian' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'librarian'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'librarian.dashboard.view'],
                    ['label' => 'Issue & Return', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'primary' => true, 'sort_order' => 2, 'section' => 'Library', 'permission' => 'librarian.issue_return.view'],
                    ['label' => 'Catalogue', 'icon' => 'search', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 3, 'section' => 'Library', 'permission' => 'librarian.catalogue.view'],
                    ['label' => 'Members & Loans', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 4, 'section' => 'Library', 'permission' => 'librarian.members_loans.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 5, 'section' => 'Operations', 'permission' => 'librarian.communication.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 6, 'section' => 'Reports', 'permission' => 'librarian.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Issue a Book', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 1, 'permission' => 'librarian.issue_return.manage'],
                    ['label' => 'Return a Book', 'icon' => 'check', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'sort_order' => 2, 'permission' => 'librarian.issue_return.manage'],
                ],
            ],
            'transport_manager' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'transport_manager'], 'sort_order' => 1, 'section' => 'Dashboard', 'permission' => 'transport_manager.dashboard.view'],
                    ['label' => 'Rider Allocation', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'primary' => true, 'sort_order' => 2, 'section' => 'Transport', 'permission' => 'transport_manager.rider_allocation.view'],
                    ['label' => 'Fleet & Vehicles', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 3, 'section' => 'Transport', 'permission' => 'transport_manager.fleet.view'],
                    ['label' => 'Routes & Stops', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 4, 'section' => 'Transport', 'permission' => 'transport_manager.routes.view'],
                    ['label' => 'Drivers', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 5, 'section' => 'Transport', 'permission' => 'transport_manager.drivers.view'],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication'], 'sort_order' => 6, 'section' => 'Operations', 'permission' => 'transport_manager.communication.view'],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports'], 'sort_order' => 7, 'section' => 'Reports', 'permission' => 'transport_manager.reports.view'],
                ],
                'quick_actions' => [
                    ['label' => 'Allocate Rider', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 1, 'permission' => 'transport_manager.rider_allocation.manage'],
                    ['label' => 'Check Routes', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'sort_order' => 2, 'permission' => 'transport_manager.routes.manage'],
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
