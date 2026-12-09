<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->where('role', 'vendor')->firstOrFail());
    }

    public function test_vendor_portal_exposes_the_complete_sidebar_and_direct_screen_routes(): void
    {
        $response = $this->get('/vendor');

        $response->assertSuccessful();
        $response->assertSee('Larevion Demo Supplies', false);
        $response->assertSee('vendor-submenu-dashboard', false);

        foreach ([
            'Dashboard', 'Overview', 'Sales analytics',
            'Products', 'All products', 'Add product', 'Categories', 'Variants',
            'Inventory', 'Stock', 'Warehouses', 'Stock adjustments',
            'Orders', 'New', 'Processing', 'Shipped', 'Delivered', 'Cancelled',
            'Returns', 'Return requests', 'Exchanges', 'Refunds',
            'Schools', 'Assigned schools', 'School-specific catalogues',
            'Finance', 'Earnings', 'Commissions', 'Settlements', 'Invoices',
            'Promotions', 'Coupons', 'Offers', 'Discounts',
            'Reviews', 'Product reviews', 'Responses',
            'Support', 'Tickets', 'Customer support',
            'Settings', 'Business profile', 'Bank details', 'Staff', 'Permissions',
        ] as $label) {
            $response->assertSee($label, false);
        }

        $screens = [
            'overview' => 'Overview', 'sales-analytics' => 'Sales analytics', 'all-products' => 'All products', 'add-product' => 'Add product', 'categories' => 'Categories', 'variants' => 'Variants',
            'stock' => 'Stock', 'warehouses' => 'Warehouses', 'stock-adjustments' => 'Stock adjustments', 'new-orders' => 'New orders', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
            'return-requests' => 'Return requests', 'exchanges' => 'Exchanges', 'refunds' => 'Refunds', 'assigned-schools' => 'Assigned schools', 'school-catalogues' => 'School-specific catalogues',
            'earnings' => 'Earnings', 'commissions' => 'Commissions', 'settlements' => 'Settlements', 'invoices' => 'Invoices', 'coupons' => 'Coupons', 'offers' => 'Offers', 'discounts' => 'Discounts',
            'product-reviews' => 'Product reviews', 'responses' => 'Responses', 'tickets' => 'Tickets', 'customer-support' => 'Customer support', 'business-profile' => 'Business profile', 'bank-details' => 'Bank details', 'staff' => 'Staff', 'permissions' => 'Permissions',
        ];

        foreach ($screens as $screen => $heading) {
            $this->get('/vendor/'.$screen)
                ->assertSuccessful()
                ->assertSee($heading, false);
        }
    }

    public function test_vendor_portal_exposes_dashboard_forms_workflows_and_filters(): void
    {
        $this->get('/vendor')->assertSee('Vendor dashboard', false)->assertSee('0 recent order items', false)->assertSee('Sales overview', false)->assertSee('Next actions', false);
        $this->get('/vendor/sales-analytics')->assertSee('Sales analytics', false)->assertSee('Sales overview', false);
        $this->get('/vendor/add-product')
            ->assertSee('Add product', false)
            ->assertSee('Product name', false)
            ->assertSee('SKU', false)
            ->assertSee('Description', false)
            ->assertSee('Category', false)
            ->assertSee('Selling price (₹)', false)
            ->assertSee('Opening stock', false)
            ->assertSee('Low stock threshold', false)
            ->assertSee('Add product', false);
        $this->get('/vendor/stock-adjustments')->assertSee('Stock adjustments', false)->assertSee('Update stock', false);
        $this->get('/vendor/customer-support')->assertSee('Activity', false)->assertSee('No activity records', false);
        $this->get('/vendor/all-products')->assertSee('All products', false)->assertSee('No records found', false);
    }

    public function test_unknown_vendor_screen_returns_not_found(): void
    {
        $this->get('/vendor/unknown-screen')->assertNotFound();
    }
}
