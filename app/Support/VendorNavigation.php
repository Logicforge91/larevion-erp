<?php

namespace App\Support;

class VendorNavigation
{
    private array $permissions = [
        'vendor.dashboard', 'vendor.products', 'vendor.inventory', 'vendor.orders', 'vendor.returns',
        'vendor.schools', 'vendor.finance', 'vendor.promotions', 'vendor.reviews', 'vendor.support', 'vendor.settings',
    ];

    public function groups(): array
    {
        $item = fn (string $label, string $screen, string $permission): array => [
            'label' => $label,
            'href' => route($screen === 'overview' ? 'vendor.dashboard' : 'vendor.screen', $screen === 'overview' ? [] : ['screen' => $screen]),
            'permission' => $permission,
        ];
        $group = fn (string $label, string $key, string $icon, string $permission, array $children): array => [
            'label' => $label,
            'key' => $key,
            'icon' => $icon,
            'permission' => $permission,
            'href' => $children ? $children[0]['href'] : route('vendor.dashboard'),
            'children' => $children,
        ];

        return [
            ['label' => 'Workspace', 'items' => [$group('Dashboard', 'dashboard', 'grid', 'vendor.dashboard', [$item('Overview', 'overview', 'vendor.dashboard'), $item('Sales analytics', 'sales-analytics', 'vendor.dashboard')])]],
            ['label' => 'Catalogue', 'items' => [$group('Products', 'products', 'store', 'vendor.products', [$item('All products', 'all-products', 'vendor.products'), $item('Add product', 'add-product', 'vendor.products'), $item('Categories', 'categories', 'vendor.products'), $item('Variants', 'variants', 'vendor.products')])]],
            ['label' => 'Operations', 'items' => [
                $group('Inventory', 'inventory', 'branch', 'vendor.inventory', [$item('Stock', 'stock', 'vendor.inventory'), $item('Warehouses', 'warehouses', 'vendor.inventory'), $item('Stock adjustments', 'stock-adjustments', 'vendor.inventory')]),
                $group('Orders', 'orders', 'report', 'vendor.orders', [$item('New', 'new-orders', 'vendor.orders'), $item('Processing', 'processing', 'vendor.orders'), $item('Shipped', 'shipped', 'vendor.orders'), $item('Delivered', 'delivered', 'vendor.orders'), $item('Cancelled', 'cancelled', 'vendor.orders')]),
                $group('Returns', 'returns', 'arrow', 'vendor.returns', [$item('Return requests', 'return-requests', 'vendor.returns'), $item('Exchanges', 'exchanges', 'vendor.returns'), $item('Refunds', 'refunds', 'vendor.returns')]),
            ]],
            ['label' => 'Partnerships', 'items' => [$group('Schools', 'schools', 'school', 'vendor.schools', [$item('Assigned schools', 'assigned-schools', 'vendor.schools'), $item('School-specific catalogues', 'school-catalogues', 'vendor.schools')])]],
            ['label' => 'Money', 'items' => [$group('Finance', 'finance', 'calculator', 'vendor.finance', [$item('Earnings', 'earnings', 'vendor.finance'), $item('Commissions', 'commissions', 'vendor.finance'), $item('Settlements', 'settlements', 'vendor.finance'), $item('Invoices', 'invoices', 'vendor.finance')])]],
            ['label' => 'Growth', 'items' => [$group('Promotions', 'promotions', 'chart', 'vendor.promotions', [$item('Coupons', 'coupons', 'vendor.promotions'), $item('Offers', 'offers', 'vendor.promotions'), $item('Discounts', 'discounts', 'vendor.promotions')])]],
            ['label' => 'Experience', 'items' => [$group('Reviews', 'reviews', 'check', 'vendor.reviews', [$item('Product reviews', 'product-reviews', 'vendor.reviews'), $item('Responses', 'responses', 'vendor.reviews')])]],
            ['label' => 'Help', 'items' => [$group('Support', 'support', 'question', 'vendor.support', [$item('Tickets', 'tickets', 'vendor.support'), $item('Customer support', 'customer-support', 'vendor.support')])]],
            ['label' => 'Account', 'items' => [$group('Settings', 'settings', 'settings', 'vendor.settings', [$item('Business profile', 'business-profile', 'vendor.settings'), $item('Bank details', 'bank-details', 'vendor.settings'), $item('Staff', 'staff', 'vendor.settings'), $item('Permissions', 'permissions', 'vendor.settings')])]],
        ];
    }

    public function visibleGroups(): array
    {
        return array_values(array_filter(array_map(function (array $group): ?array {
            $items = array_values(array_filter($group['items'], fn (array $item): bool => in_array($item['permission'], $this->permissions, true)));
            return $items ? ['label' => $group['label'], 'items' => $items] : null;
        }, $this->groups())));
    }
}
