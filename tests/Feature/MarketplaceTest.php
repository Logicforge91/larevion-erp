<?php

namespace Tests\Feature;

use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    public function test_marketplace_exposes_all_requested_pages(): void
    {
        $this->get('/marketplace')
            ->assertSuccessful()
            ->assertSee('School Store', false)
            ->assertSee('Search school essentials', false)
            ->assertSee('BACK TO SCHOOL', false)
            ->assertSee('Everything for the academic year', false)
            ->assertSee('School-approved books, uniforms and stationery.', false)
            ->assertSee('Explore products', false)
            ->assertSee('Books', false)
            ->assertSee('Uniforms', false)
            ->assertSee('Stationery', false)
            ->assertSee('Bags', false)
            ->assertSee('School essentials', false)
            ->assertSee('Textbook bundle', false)
            ->assertSee('₹1,499', false)
            ->assertSee('School uniform', false)
            ->assertSee('₹899', false)
            ->assertSee('Stationery kit', false)
            ->assertSee('₹399', false)
            ->assertSee('School backpack', false)
            ->assertSee('₹749', false)
            ->assertSee('Sample product', false)
            ->assertSee('Sample listings', false);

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
            ->assertSee('In stock', false)
            ->assertSee('Grade 10 Physics Kit', false)
            ->assertSee('Add', false);

        $this->get('/marketplace/categories')->assertSee('Books &amp; learning', false)->assertSee('Science &amp; STEM', false)->assertSee('School-approved catalogue', false);
        $this->get('/marketplace/vendor-storefront')->assertSee('LearnWell Supplies', false)->assertSee('Verified marketplace vendor', false)->assertSee('Follow vendor', false);
        $this->get('/marketplace/product-details')->assertSee('Class eligibility', false)->assertSee('Delivery &amp; returns', false)->assertSee('Save to wishlist', false);
    }

    public function test_marketplace_purchase_orders_returns_invoices_and_support_are_actionable(): void
    {
        $this->get('/marketplace/cart')->assertSee('Order summary', false)->assertSee('Proceed to checkout', false)->assertSee('₹29,702', false);
        $this->get('/marketplace/checkout')->assertSee('Delivery details', false)->assertSee('Payment method', false)->assertSee('Place order', false);
        $this->get('/marketplace/payment-confirmation')->assertSee('Your order is confirmed', false)->assertSee('ORD-2026-2048', false)->assertSee('Track order', false);
        $this->get('/marketplace/orders')->assertSee('ORD-2026-2048', false)->assertSee('Track order', false)->assertSee('Invoice', false);
        $this->get('/marketplace/order-tracking')->assertSee('Delivery progress', false)->assertSee('Preparing', false)->assertSee('Order activity', false);
        $this->get('/marketplace/returns')->assertSee('Create return or refund request', false)->assertSee('Return policy', false)->assertSee('Submit request', false);
        $this->get('/marketplace/invoices')->assertSee('INV-2026-042', false)->assertSee('Download', false)->assertSee('Documented spend', false);
        $this->get('/marketplace/support')->assertSee('How can we help?', false)->assertSee('Create support ticket', false)->assertSee('Open tickets', false);
    }

    public function test_unknown_marketplace_screen_returns_not_found(): void
    {
        $this->get('/marketplace/unknown-screen')->assertNotFound();
    }
}
