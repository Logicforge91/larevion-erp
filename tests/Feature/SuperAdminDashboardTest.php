<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    public function test_the_super_admin_dashboard_shows_platform_overview_metrics_and_analytics(): void
    {
        $response = $this->actingAs(User::factory()->make(['role' => 'super_admin']))->get(route('dashboard'));

        $response->assertSuccessful();
        foreach ([
            'Platform Overview', 'Live financial records', 'No revenue data available',
            'School status', 'Total schools', 'Role-based portals', 'Recent schools', 'Data health', 'Live database scope',
        ] as $content) {
            $response->assertSee($content, false);
        }
    }
}
