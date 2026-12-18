<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlatformAdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const PLATFORM_ADMIN_PERMISSIONS = [
        'platform.dashboard.view',
        'platform.schools.create',
        'platform.schools.view',
        'platform.schools.edit',
        'platform.schools.activate',
        'platform.schools.suspend',
        'platform.school_owners.create',
        'platform.school_owners.edit',
        'platform.school_owners.manage',
        'platform.plans.create',
        'platform.plans.edit',
        'platform.plans.publish',
        'platform.plans.archive',
        'platform.subscriptions.view',
        'platform.subscriptions.renew',
        'platform.subscriptions.cancel',
        'platform.billing.view',
        'platform.billing.invoices.view',
        'platform.billing.payments.view',
        'platform.billing.refunds.view',
        'platform.vendors.approve',
        'platform.vendors.reject',
        'platform.vendors.suspend',
        'platform.marketplace.manage',
        'platform.marketplace.categories.manage',
        'platform.marketplace.listings.manage',
        'roles.view',
        'permissions.view',
        'platform.roles.manage',
        'platform.support_tickets.assign',
        'platform.support_tickets.respond',
        'platform.support_tickets.resolve',
        'platform.notifications.manage',
        'platform.reports_analytics.view',
        'platform.reports_analytics.export',
        'platform.audit_logs.view',
        'platform.audit_logs.export',
        'platform.system_settings.manage',
        'platform.profile_security.manage',
    ];

    /** @var array<string, string> */
    private const SIDEBAR_PERMISSIONS = [
        'Dashboard' => 'platform.analytics.view',
        'Schools' => 'platform.schools.view',
        'School Owners' => 'platform.school_owners.manage',
        'Subscription Plans' => 'platform.plans.view',
        'Subscriptions' => 'platform.subscriptions.view',
        'Platform Billing' => 'platform.billing.view',
        'Vendor Management' => 'platform.vendors.view',
        'Marketplace' => 'platform.marketplace.manage',
        'Roles & Permissions' => 'roles.view',
        'Support Tickets' => 'platform.support_tickets.view',
        'Notifications' => 'platform.notifications.view',
        'Reports & Analytics' => 'platform.reports_analytics.view',
        'Audit Logs' => 'platform.audit_logs.view',
        'System Settings' => 'platform.system_settings.manage',
        'Profile & Security' => 'platform.profile_security.manage',
    ];

    public function test_platform_admin_permission_catalogue_contains_requested_actions(): void
    {
        $permissions = DB::table('permissions')
            ->whereIn('name', self::PLATFORM_ADMIN_PERMISSIONS)
            ->pluck('name')
            ->all();

        $this->assertSame([], array_diff(self::PLATFORM_ADMIN_PERMISSIONS, $permissions));
    }

    public function test_platform_admin_sidebar_items_are_permission_mapped_and_routable(): void
    {
        $superAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');

        foreach (self::SIDEBAR_PERMISSIONS as $label => $permission) {
            $item = DB::table('workspace_menu_items')
                ->where('portal', 'platform_menu')
                ->where('label', $label)
                ->where('is_active', true)
                ->first();

            $this->assertNotNull($item, "Missing active Platform Admin menu item: {$label}");
            $this->assertSame($permission, DB::table('permissions')->where('id', $item->permission_id)->value('name'));
            $this->assertTrue(Route::has($item->route), "Platform Admin menu item targets a missing route: {$item->route}");
            $this->assertDatabaseHas('role_menu_items', [
                'role_id' => $superAdminRoleId,
                'menu_item_id' => $item->id,
                'placement' => 'platform_menu',
            ]);
        }

        $this->assertDatabaseMissing('workspace_menu_items', [
            'portal' => 'platform_menu',
            'label' => 'Feature Management',
        ]);
        $this->assertDatabaseMissing('workspace_menu_items', [
            'portal' => 'platform_menu',
            'label' => 'Website & CMS',
        ]);
    }

    public function test_platform_admin_sidebar_destinations_are_unique(): void
    {
        $superAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');
        $labels = DB::table('role_menu_items')
            ->join('workspace_menu_items', 'workspace_menu_items.id', '=', 'role_menu_items.menu_item_id')
            ->where('role_menu_items.role_id', $superAdminRoleId)
            ->where('role_menu_items.placement', 'platform_menu')
            ->orderBy('role_menu_items.position')
            ->pluck('workspace_menu_items.label');

        $this->assertCount($labels->unique()->count(), $labels);

        $expectedModules = [
            'Reports & Analytics' => 'reports',
            'System Settings' => 'system-settings',
        ];

        $items = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->whereIn('label', array_keys($expectedModules))
            ->get(['label', 'route', 'params'])
            ->keyBy('label');

        $this->assertCount(count($expectedModules), $items);

        foreach ($expectedModules as $label => $module) {
            $item = $items->get($label);
            $params = json_decode((string) $item->params, true);

            $this->assertSame('super-admin.module', $item->route);
            $this->assertSame($module, $params['module'] ?? null);
            $this->assertSame('platform', $params['workspace'] ?? null);
        }
    }

    public function test_platform_workspace_is_presented_as_platform_admin(): void
    {
        $this->assertSame('Platform Admin', config('edunexa.workspaces.platform.short'));
    }
}
