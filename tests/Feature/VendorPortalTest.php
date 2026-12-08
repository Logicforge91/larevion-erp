<?php

namespace Tests\Feature;

use Tests\TestCase;

class VendorPortalTest extends TestCase
{
    public function test_vendor_portal_exposes_the_complete_sidebar_and_direct_screen_routes(): void
    {
        $response = $this->get('/vendor');

        $response->assertSuccessful();
        $response->assertSee('LearnWell Supplies', false);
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
        $this->get('/vendor')->assertSee('Vendor Dashboard', false)->assertSee('248', false)->assertSee('₹2.48L', false)->assertSee('₹45,200', false)->assertSee('128', false)->assertSee('Recent orders', false)->assertSee('ORD-1001', false)->assertSee('School uniform', false);
        $this->get('/vendor/sales-analytics')->assertSee('Sales performance', false)->assertSee('Category performance', false);
        $this->get('/vendor/add-product')
            ->assertSee('Basic information', false)
            ->assertSee('Product name', false)
            ->assertSee('SKU', false)
            ->assertSee('Description', false)
            ->assertSee('Category', false)
            ->assertSee('Product media', false)
            ->assertSee('Main image', false)
            ->assertSee('Gallery', false)
            ->assertSee('Image ordering', false)
            ->assertSee('Pricing', false)
            ->assertSee('Selling price', false)
            ->assertSee('Regular price', false)
            ->assertSee('Tax', false)
            ->assertSee('Discount', false)
            ->assertSee('Variants', false)
            ->assertSee('Size', false)
            ->assertSee('Color', false)
            ->assertSee('Variant price', false)
            ->assertSee('Inventory', false)
            ->assertSee('Available stock', false)
            ->assertSee('Reserved stock', false)
            ->assertSee('Low stock threshold', false)
            ->assertSee('School mapping', false)
            ->assertSee('School', false)
            ->assertSee('Branch', false)
            ->assertSee('Class eligibility', false)
            ->assertSee('Shipping', false)
            ->assertSee('Weight', false)
            ->assertSee('Dimensions', false)
            ->assertSee('Delivery options', false)
            ->assertSee('Return policy', false)
            ->assertSee('Return eligibility', false)
            ->assertSee('Return period', false)
            ->assertSee('Publishing', false)
            ->assertSee('Draft', false)
            ->assertSee('Submit for approval', false)
            ->assertSee('Publish', false)
            ->assertSee('Supporting documents', false)
            ->assertSee('Save draft', false);
        $this->get('/vendor/stock-adjustments')->assertSee('Current queue', false)->assertSee('Continue to review', false);
        $this->get('/vendor/customer-support')->assertSee('Activity history', false)->assertSee('Marketplace activity is protected', false);
        $this->get('/vendor/all-products')->assertSee('Search all products', false)->assertSee('Columns', false);
    }

    public function test_unknown_vendor_screen_returns_not_found(): void
    {
        $this->get('/vendor/unknown-screen')->assertNotFound();
    }
}
