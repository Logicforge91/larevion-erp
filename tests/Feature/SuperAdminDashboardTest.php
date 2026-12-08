<?php

namespace Tests\Feature;

use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    public function test_the_super_admin_dashboard_shows_platform_overview_metrics_and_analytics(): void
    {
        $response = $this->get('/');

        $response->assertSuccessful();
        foreach ([
            'Platform Overview', 'Demo data',
            '248', 'Total schools', '216', 'Active subscriptions', '86,420', 'Total students',
            '185', 'Active vendors', '₹18.4L', 'Monthly revenue', '24', 'Pending approvals',
            'Platform revenue trend', '₹4L', '₹8L', '₹12L', '₹16L', '₹20L', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov',
            'School subscription status', 'Active', 'Trial', 'Expired',
        ] as $content) {
            $response->assertSee($content, false);
        }
    }
}
