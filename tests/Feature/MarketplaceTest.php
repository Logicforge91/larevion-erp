<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_marketplace_exposes_all_requested_pages(): void
    {
        $this->get('/marketplace')
            ->assertSuccessful()
            ->assertSee('School Store', false)
            ->assertSee('SCHOOL MARKETPLACE', false)
            ->assertSee('Available products', false)
            ->assertSee('No products available', false)
            ->assertSee('Explore products', false)
            ->assertSee('School essentials', false);

        foreach ([
            'catalogue' => 'School-specific product catalogue',
            'categories' => 'Category listing',
            'products' => 'Product listing',
            'product-details' => 'Product details',
            'vendor-storefront' => 'Vendor storefront',
            'wishlist' => 'Wishlist',
            'cart' => 'Shopping cart',
            'checkout' => 'Checkout',
            'payment-confirmation' => 'Payment confirmation',
            'orders' => 'My orders',
            'order-tracking' => 'Order tracking',
            'returns' => 'Return and refund requests',
            'invoices' => 'Invoice download',
            'support' => 'Customer support',
        ] as $screen => $title) {
            $this->get('/marketplace/'.$screen)->assertSuccessful()->assertSee($title, false);
        }
    }

    public function test_marketplace_catalogue_has_products_filters_and_vendor_discovery(): void
    {
        $this->get('/marketplace/catalogue')
            ->assertSee('Northbridge Academy · All branches', false)
            ->assertSee('Search products', false)
            ->assertSee('Categories', false)
            ->assertSee('No products available', false);

        $this->get('/marketplace/categories')->assertSee('No categories available', false);
        $this->get('/marketplace/vendor-storefront')->assertSee('Marketplace vendors', false)->assertSee('Vendor storefronts', false);
        $this->get('/marketplace/product-details')->assertSee('No product selected', false)->assertSee('No listing', false);
    }

    public function test_marketplace_purchase_orders_returns_invoices_and_support_are_actionable(): void
    {
        $this->get('/marketplace/cart')->assertSee('Cart items (0)', false)->assertSee('Your cart is empty', false);
        $this->get('/marketplace/checkout')->assertSee('Your cart is empty', false)->assertSee('Browse products', false);
        $this->get('/marketplace/payment-confirmation')->assertSee('No marketplace activity available', false);
        $this->get('/marketplace/orders')->assertSee('No orders found', false);
        $this->get('/marketplace/order-tracking')->assertSee('No marketplace activity available', false);
        $this->get('/marketplace/returns')->assertSee('No marketplace activity available', false);
        $this->get('/marketplace/invoices')->assertSee('No invoices found', false);
        $this->get('/marketplace/support')->assertSee('No marketplace activity available', false);
    }

    public function test_unknown_marketplace_screen_returns_not_found(): void
    {
        $this->get('/marketplace/unknown-screen')->assertNotFound();
    }
}
