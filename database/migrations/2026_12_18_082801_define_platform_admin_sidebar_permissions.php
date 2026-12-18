<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private const PERMISSIONS = [
        'platform.dashboard.view' => 'View the platform administration dashboard.',
        'platform.analytics.view' => 'View platform analytics dashboard.',
        'platform.schools.view' => 'View school directory and onboarding queue.',
        'platform.schools.create' => 'Create schools.',
        'platform.schools.edit' => 'Edit school records.',
        'platform.schools.activate' => 'Activate schools.',
        'platform.schools.suspend' => 'Suspend schools.',
        'platform.school_owners.view' => 'View school owner accounts.',
        'platform.school_owners.create' => 'Create school owner accounts.',
        'platform.school_owners.edit' => 'Edit school owner accounts.',
        'platform.school_owners.manage' => 'Manage school owner accounts and access.',
        'platform.plans.create' => 'Create subscription plans.',
        'platform.plans.view' => 'View subscription plans.',
        'platform.plans.edit' => 'Edit subscription plans.',
        'platform.plans.publish' => 'Publish subscription plans.',
        'platform.plans.archive' => 'Archive subscription plans.',
        'platform.subscriptions.renew' => 'Renew subscriptions.',
        'platform.subscriptions.cancel' => 'Cancel subscriptions.',
        'platform.subscriptions.view' => 'View subscriptions across the platform.',
        'platform.billing.view' => 'View invoices, payments and refunds.',
        'platform.billing.invoices.view' => 'View platform invoices.',
        'platform.billing.payments.view' => 'View platform payments.',
        'platform.billing.refunds.view' => 'View platform refunds.',
        'platform.vendors.approve' => 'Approve vendors.',
        'platform.vendors.reject' => 'Reject vendors.',
        'platform.vendors.suspend' => 'Suspend vendors.',
        'platform.vendors.view' => 'View vendor directory.',
        'platform.marketplace.manage' => 'Manage marketplace categories and listings.',
        'platform.marketplace.categories.manage' => 'Manage marketplace categories.',
        'platform.marketplace.listings.manage' => 'Manage marketplace listings.',
        'platform.roles.manage' => 'Manage platform roles and permissions.',
        'platform.features.view' => 'View platform feature modules.',
        'platform.features.enable' => 'Enable platform modules.',
        'platform.features.disable' => 'Disable platform modules.',
        'platform.website_cms.manage' => 'Manage pages, banners and website content.',
        'platform.support_tickets.assign' => 'Assign support tickets.',
        'platform.support_tickets.respond' => 'Respond to support tickets.',
        'platform.support_tickets.resolve' => 'Resolve support tickets.',
        'platform.support_tickets.view' => 'View support tickets.',
        'platform.notifications.manage' => 'Manage platform announcements.',
        'platform.notifications.view' => 'View platform notifications.',
        'platform.reports_analytics.view' => 'View platform reports and analytics.',
        'platform.reports_analytics.export' => 'Export platform reports and analytics.',
        'platform.audit_logs.view' => 'View platform audit logs.',
        'platform.audit_logs.export' => 'Export platform audit logs.',
        'platform.settings.view' => 'View platform settings.',
        'platform.system_settings.manage' => 'Manage platform system settings.',
        'platform.profile_security.manage' => 'Manage the signed-in administrator account and security.',
    ];

    /** @return list<array<string, mixed>> */
    private function menuItems(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'platform'], 'section' => 'Platform Overview', 'permission' => 'platform.analytics.view'],
            ['key' => 'schools', 'label' => 'Schools', 'icon' => 'school', 'route' => 'website.schools', 'params' => ['workspace' => 'platform'], 'section' => 'Platform Overview', 'permission' => 'platform.schools.view'],
            ['key' => 'school-owners', 'label' => 'School Owners', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'users', 'role' => 'school_owner'], 'section' => 'Platform Overview', 'permission' => 'platform.school_owners.manage'],
            ['key' => 'subscription-plans', 'label' => 'Subscription Plans', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'plans'], 'section' => 'Subscriptions & Billing', 'permission' => 'platform.plans.view'],
            ['key' => 'subscriptions', 'label' => 'Subscriptions', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'subscriptions'], 'section' => 'Subscriptions & Billing', 'permission' => 'platform.subscriptions.view'],
            ['key' => 'platform-billing', 'label' => 'Platform Billing', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'invoices'], 'section' => 'Subscriptions & Billing', 'permission' => 'platform.billing.view'],
            ['key' => 'vendor-management', 'label' => 'Vendor Management', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendors'], 'section' => 'Commerce', 'permission' => 'platform.vendors.view'],
            ['key' => 'marketplace', 'label' => 'Marketplace', 'icon' => 'marketplace', 'route' => 'super-admin.module', 'params' => ['module' => 'products'], 'section' => 'Commerce', 'permission' => 'platform.marketplace.manage'],
            ['key' => 'platform-roles-permissions', 'label' => 'Roles & Permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'roles-permissions'], 'section' => 'Administration', 'permission' => 'platform.roles.manage'],
            ['key' => 'feature-management', 'label' => 'Feature Management', 'icon' => 'grid', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'section' => 'Administration', 'permission' => 'platform.features.view'],
            ['key' => 'website-cms', 'label' => 'Website & CMS', 'icon' => 'home', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'section' => 'Administration', 'permission' => 'platform.website_cms.manage'],
            ['key' => 'support-tickets', 'label' => 'Support Tickets', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets'], 'section' => 'Administration', 'permission' => 'platform.support_tickets.view'],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'notifications'], 'section' => 'Administration', 'permission' => 'platform.notifications.view'],
            ['key' => 'reports-analytics', 'label' => 'Reports & Analytics', 'icon' => 'chart', 'route' => 'dashboard', 'params' => ['workspace' => 'platform'], 'section' => 'Insights & Security', 'permission' => 'platform.reports_analytics.view'],
            ['key' => 'audit-logs', 'label' => 'Audit Logs', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'audit-logs'], 'section' => 'Insights & Security', 'permission' => 'platform.audit_logs.view'],
            ['key' => 'settings', 'label' => 'System Settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings'], 'section' => 'Insights & Security', 'permission' => 'platform.system_settings.manage'],
            ['key' => 'profile-security', 'label' => 'Profile & Security', 'icon' => 'shield', 'route' => 'account.profile', 'params' => [], 'section' => 'Insights & Security', 'permission' => 'platform.profile_security.manage'],
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionIds = [];
        foreach (self::PERMISSIONS as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['module' => $module, 'action' => $action, 'description' => $description, 'updated_at' => now(), 'created_at' => now()],
            );
            $permissionIds[$name] = (int) DB::table('permissions')->where('name', $name)->value('id');
        }

        $superAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');
        if ($superAdminRoleId && Schema::hasTable('role_permissions')) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $superAdminRoleId,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (! Schema::hasTable('workspace_menu_items') || ! Schema::hasTable('role_menu_items') || ! $superAdminRoleId) {
            return;
        }

        $this->syncPlatformMenu($superAdminRoleId, $permissionIds);
        $this->syncWorkspaceNavigation($superAdminRoleId, $permissionIds);
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $superAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');
        $menuKeys = array_column($this->menuItems(), 'key');

        if ($superAdminRoleId && Schema::hasTable('role_menu_items')) {
            $menuItemIds = DB::table('workspace_menu_items')->whereIn('item_key', $menuKeys)->pluck('id');
            DB::table('role_menu_items')->where('role_id', $superAdminRoleId)->whereIn('menu_item_id', $menuItemIds)->delete();
            DB::table('role_menu_items')->where('role_id', $superAdminRoleId)->where('placement', 'nav')->delete();
        }

        if (Schema::hasTable('workspace_menu_items')) {
            DB::table('workspace_menu_items')->whereIn('item_key', $menuKeys)->delete();
        }

        // Permission rows are retained because custom platform roles may use them.
    }

    /** @param array<string, int> $permissionIds */
    private function syncPlatformMenu(int $roleId, array $permissionIds): void
    {
        $items = $this->menuItems();
        $activeKeys = [...array_column($items, 'key'), 'roles', 'permissions'];

        DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->whereNotIn('item_key', $activeKeys)
            ->update(['is_active' => false]);

        foreach ($items as $position => $item) {
            $menuItemId = DB::table('workspace_menu_items')
                ->where('portal', 'platform_menu')
                ->where('item_key', $item['key'])
                ->value('id');
            $values = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'route' => $item['route'],
                'params' => json_encode($item['params']),
                'portal' => 'platform_menu',
                'section' => $item['section'],
                'parent_label' => null,
                'item_key' => $item['key'],
                'permission_id' => $permissionIds[$item['permission']] ?? null,
                'is_active' => true,
                'sort_order' => $position + 1,
                'updated_at' => now(),
            ];

            if ($menuItemId) {
                DB::table('workspace_menu_items')->where('id', $menuItemId)->update($values);
            } else {
                $menuItemId = DB::table('workspace_menu_items')->insertGetId([...$values, 'created_at' => now()]);
            }

            DB::table('role_menu_items')->updateOrInsert(
                ['role_id' => $roleId, 'menu_item_id' => $menuItemId, 'placement' => 'platform_menu'],
                ['position' => $position, 'is_primary' => $position === 1],
            );
        }
    }

    /** @param array<string, int> $permissionIds */
    private function syncWorkspaceNavigation(int $roleId, array $permissionIds): void
    {
        DB::table('role_menu_items')->where('role_id', $roleId)->where('placement', 'nav')->delete();

        foreach ($this->menuItems() as $position => $item) {
            $itemKey = 'super_admin.nav.'.$item['label'];
            $menuItemId = DB::table('workspace_menu_items')
                ->whereNull('portal')
                ->where('item_key', $itemKey)
                ->value('id');
            $values = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'route' => $item['route'],
                'params' => json_encode($item['params']),
                'portal' => null,
                'section' => $item['section'],
                'parent_label' => null,
                'item_key' => $itemKey,
                'permission_id' => $permissionIds[$item['permission']] ?? null,
                'is_active' => true,
                'sort_order' => $position + 1,
                'updated_at' => now(),
            ];

            if ($menuItemId) {
                DB::table('workspace_menu_items')->where('id', $menuItemId)->update($values);
            } else {
                $menuItemId = DB::table('workspace_menu_items')->insertGetId([...$values, 'created_at' => now()]);
            }

            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $menuItemId,
                'placement' => 'nav',
                'position' => $position,
                'is_primary' => $position === 1,
            ]);
        }
    }
};
