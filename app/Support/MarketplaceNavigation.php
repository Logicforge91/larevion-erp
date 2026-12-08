<?php

namespace App\Support;

class MarketplaceNavigation
{
    public function groups(): array
    {
        $link = fn (string $label, string $screen, string $icon = 'store'): array => [
            'label' => $label,
            'screen' => $screen,
            'icon' => $icon,
            'href' => $screen === 'home' ? route('marketplace.home') : route('marketplace.screen', ['screen' => $screen]),
        ];

        return [
            ['label' => 'Shop', 'items' => [$link('Marketplace home', 'home', 'grid'), $link('School catalogue', 'catalogue', 'school'), $link('Categories', 'categories', 'branch')]],
            ['label' => 'Discover', 'items' => [$link('All products', 'products', 'store'), $link('Vendor storefront', 'vendor-storefront', 'users'), $link('Wishlist', 'wishlist', 'check')]],
            ['label' => 'Purchase', 'items' => [$link('Shopping cart', 'cart', 'calculator'), $link('Checkout', 'checkout', 'arrow'), $link('Payment confirmation', 'payment-confirmation', 'check')]],
            ['label' => 'Orders', 'items' => [$link('My orders', 'orders', 'report'), $link('Order tracking', 'order-tracking', 'branch'), $link('Returns & refunds', 'returns', 'arrow'), $link('Invoices', 'invoices', 'download')]],
            ['label' => 'Help', 'items' => [$link('Customer support', 'support', 'question')]],
        ];
    }
}
