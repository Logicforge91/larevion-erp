<?php

namespace Tests\Feature;

use Tests\TestCase;

class SidebarTest extends TestCase
{
    public function test_the_super_admin_sidebar_groups_modules_and_hides_unavailable_features(): void
    {
        $response = $this->get('/');

        $response->assertSuccessful();
        $response->assertSee('data-submenu-toggle', false);
        $response->assertSee('sidebar-nav-scroll', false);

        $content = preg_replace('/<a\s+class="skip-link"[^>]*>.*?<\/a>/s', '', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\bhref="#/i', $content);

        foreach ([
            'Overview', 'Dashboard', 'Revenue trend',
            'School Management', 'All Schools', 'Add School', 'Branches', 'School Approvals',
            'Subscription', 'Plans', 'Subscriptions', 'Invoices', 'Transactions', 'Coupons',
            'Vendor Management', 'All Vendors', 'Vendor Approvals', 'Categories', 'Commissions', 'Settlements',
            'Marketplace', 'Products', 'Orders', 'Returns', 'Refunds',
            'Administration', 'Users', 'Roles &amp; Permissions', 'Support Tickets', 'Audit Logs', 'Notifications', 'System Settings',
        ] as $label) {
            $response->assertSee($label, false);
        }
        $response->assertDontSee('Finance &amp; payroll', false);
    }
}
