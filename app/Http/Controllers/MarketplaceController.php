<?php

namespace App\Http\Controllers;

use App\Support\MarketplaceNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceNavigation $navigation, private readonly SchoolWorkspace $workspace)
    {
    }

    public static function screens(): array
    {
        return ['catalogue', 'categories', 'products', 'product-details', 'vendor-storefront', 'wishlist', 'cart', 'checkout', 'payment-confirmation', 'orders', 'order-tracking', 'returns', 'invoices', 'support'];
    }

    public function index(): View { return $this->render('home'); }

    public function show(string $screen): View { return $this->render($screen); }

    private function render(string $screen): View
    {
        $screens = $this->catalog();
        abort_unless(isset($screens[$screen]), 404);

        $school = $this->workspace->current();

        return view('marketplace.index', [
            'screen' => $screen,
            'screenConfig' => $screens[$screen],
            'navigationGroups' => $this->navigation->groups(),
            'school' => $school,
            'products' => [],
            'categories' => [],
            'storeCategories' => [],
            'sampleProducts' => [],
            'orders' => [],
            'cartItems' => [],
            'vendor' => ['name' => '—', 'initials' => '—', 'rating' => '—', 'reviews' => '0', 'products' => '0', 'schools' => '0', 'response' => '—', 'description' => 'No vendor record is available.'],
            'stats' => $this->stats($school),
        ]);
    }

    private function catalog(): array
    {
        return [
            'home' => $this->screen('School Store', 'home', 'School-approved products available to this workspace.'),
            'catalogue' => $this->screen('School-specific product catalogue', 'catalogue', 'Browse products curated for the current school and its active branches.'),
            'categories' => $this->screen('Category listing', 'categories', 'Explore available marketplace categories.'),
            'products' => $this->screen('Product listing', 'products', 'Compare products with filters for category, vendor, price and availability.'),
            'product-details' => $this->screen('Product details', 'product-detail', 'Review product information, eligibility, delivery and vendor policies.'),
            'vendor-storefront' => $this->screen('Vendor storefront', 'vendor', 'Explore the catalogue and service profile for a marketplace vendor.'),
            'wishlist' => $this->screen('Wishlist', 'wishlist', 'Save products for later.'),
            'cart' => $this->screen('Shopping cart', 'cart', 'Review selected products, quantities and order totals.'),
            'checkout' => $this->screen('Checkout', 'checkout', 'Confirm delivery, billing and payment details.'),
            'payment-confirmation' => $this->screen('Payment confirmation', 'confirmation', 'Review marketplace payment and order status.'),
            'orders' => $this->screen('My orders', 'orders', 'View purchases and order status.'),
            'order-tracking' => $this->screen('Order tracking', 'tracking', 'Follow fulfilment milestones.'),
            'returns' => $this->screen('Return and refund requests', 'returns', 'Create and monitor return or refund requests.'),
            'invoices' => $this->screen('Invoice download', 'invoices', 'Download marketplace invoices.'),
            'support' => $this->screen('Customer support', 'support', 'Get help with products, payments, delivery and access.'),
        ];
    }

    private function screen(string $title, string $kind, string $description): array
    {
        return compact('title', 'kind', 'description');
    }

    private function stats($school): array
    {
        return [
            ['value' => '0', 'label' => 'School-ready products', 'hint' => 'No catalogue records', 'tone' => 'purple'],
            ['value' => '0', 'label' => 'Active vendors', 'hint' => 'No vendor records', 'tone' => 'blue'],
            ['value' => (string) ($school->branches_count ?? 0), 'label' => 'Delivery branches', 'hint' => 'Current school workspace', 'tone' => 'green'],
            ['value' => '0', 'label' => 'Orders in progress', 'hint' => 'No marketplace orders', 'tone' => 'orange'],
        ];
    }
}
