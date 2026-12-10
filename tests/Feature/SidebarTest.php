<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_super_admin_sidebar_groups_modules_and_hides_unavailable_features(): void
    {
        $response = $this->actingAs(User::factory()->make(['role' => 'super_admin']))->get(route('dashboard'));

        $response->assertSuccessful();
        $response->assertSee('data-submenu-toggle', false);
        $response->assertSee('sidebar-nav-scroll', false);

        $content = preg_replace('/<a\s+class="skip-link"[^>]*>.*?<\/a>/s', '', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\bhref="#/i', $content);

        foreach ([
            'Overview', 'Dashboard', 'Platform Overview',
            'School Management', 'All schools', 'Add school', 'Branches', 'School approvals',
            'Subscription', 'Plans', 'Subscriptions', 'Invoices', 'Transactions', 'Coupons',
            'Vendors & Marketplace', 'All vendors', 'Vendor approvals', 'Categories', 'Commissions', 'Settlements',
            'Products', 'Orders', 'Returns & refunds',
            'Administration', 'Users', 'Roles & permissions', 'Support tickets', 'Audit logs', 'Notifications', 'System settings',
        ] as $label) {
            $response->assertSee($label, false);
        }
        $response->assertDontSee('Finance &amp; payroll', false);
    }

    public function test_super_admin_management_pages_render_the_shared_sidebar(): void
    {
        $user = User::factory()->make(['role' => 'super_admin']);

        foreach ([route('schools.index'), route('super-admin.module', ['module' => 'branches'])] as $url) {
            $response = $this->actingAs($user)->get($url);

            $response->assertSuccessful()
                ->assertSee('id="superAdminSidebar"', false)
                ->assertSee('All schools', false)
                ->assertSee('System settings', false)
                ->assertSee('id="superAdminOpen"', false);
        }
    }
}
