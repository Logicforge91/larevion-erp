<?php

namespace App\Http\Controllers;

use App\Support\VendorNavigation;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(private readonly VendorNavigation $navigation)
    {
    }

    public static function screens(): array
    {
        return ['overview', 'sales-analytics', 'all-products', 'add-product', 'categories', 'variants', 'stock', 'warehouses', 'stock-adjustments', 'new-orders', 'processing', 'shipped', 'delivered', 'cancelled', 'return-requests', 'exchanges', 'refunds', 'assigned-schools', 'school-catalogues', 'earnings', 'commissions', 'settlements', 'invoices', 'coupons', 'offers', 'discounts', 'product-reviews', 'responses', 'tickets', 'customer-support', 'business-profile', 'bank-details', 'staff', 'permissions'];
    }

    public function index(): View { return $this->render('overview'); }

    public function show(string $screen): View { return $this->render($screen); }

    private function render(string $screen): View
    {
        $module = $this->moduleFor($screen);
        abort_unless($module !== null, 404);
        $config = $this->catalog()[$module];

        return view('vendor.index', [
            'vendor' => ['name' => auth()->user()?->name ?: 'Vendor workspace', 'initials' => '—', 'schools' => 0, 'products' => 0],
            'module' => $module, 'screen' => $screen, 'moduleConfig' => $config, 'screenConfig' => $config['screens'][$screen],
            'stats' => $this->stats($module), 'columns' => $this->columns($module), 'rows' => [], 'fields' => $this->fields($module, $screen),
            'detailBlocks' => $this->detailBlocks($module, $screen), 'sidebarGroups' => $this->navigation->visibleGroups(), 'activeSidebarKey' => $module,
        ]);
    }

    private function moduleFor(string $screen): ?string
    {
        foreach ($this->catalog() as $module => $config) if (isset($config['screens'][$screen])) return $module;
        return null;
    }

    private function catalog(): array
    {
        return [
            'dashboard' => $this->module('Dashboard', 'grid', 'overview', ['overview' => $this->screen('Vendor dashboard', 'dashboard'), 'sales-analytics' => $this->screen('Sales analytics', 'analytics')]),
            'products' => $this->module('Products', 'store', 'all-products', ['all-products' => $this->screen('All products'), 'add-product' => $this->screen('Add product', 'product-form'), 'categories' => $this->screen('Categories'), 'variants' => $this->screen('Variants')]),
            'inventory' => $this->module('Inventory', 'branch', 'stock', ['stock' => $this->screen('Stock'), 'warehouses' => $this->screen('Warehouses'), 'stock-adjustments' => $this->screen('Stock adjustments', 'workflow')]),
            'orders' => $this->module('Orders', 'report', 'new-orders', ['new-orders' => $this->screen('New orders'), 'processing' => $this->screen('Processing'), 'shipped' => $this->screen('Shipped'), 'delivered' => $this->screen('Delivered'), 'cancelled' => $this->screen('Cancelled')]),
            'returns' => $this->module('Returns', 'arrow', 'return-requests', ['return-requests' => $this->screen('Return requests'), 'exchanges' => $this->screen('Exchanges', 'workflow'), 'refunds' => $this->screen('Refunds')]),
            'schools' => $this->module('Schools', 'school', 'assigned-schools', ['assigned-schools' => $this->screen('Assigned schools'), 'school-catalogues' => $this->screen('School-specific catalogues')]),
            'finance' => $this->module('Finance', 'calculator', 'earnings', ['earnings' => $this->screen('Earnings', 'analytics'), 'commissions' => $this->screen('Commissions'), 'settlements' => $this->screen('Settlements', 'workflow'), 'invoices' => $this->screen('Invoices')]),
            'promotions' => $this->module('Promotions', 'chart', 'coupons', ['coupons' => $this->screen('Coupons'), 'offers' => $this->screen('Offers', 'form'), 'discounts' => $this->screen('Discounts')]),
            'reviews' => $this->module('Reviews', 'check', 'product-reviews', ['product-reviews' => $this->screen('Product reviews'), 'responses' => $this->screen('Responses', 'form')]),
            'support' => $this->module('Support', 'question', 'tickets', ['tickets' => $this->screen('Tickets'), 'customer-support' => $this->screen('Customer support', 'detail')]),
            'settings' => $this->module('Settings', 'settings', 'business-profile', ['business-profile' => $this->screen('Business profile', 'form'), 'bank-details' => $this->screen('Bank details', 'form'), 'staff' => $this->screen('Staff'), 'permissions' => $this->screen('Permissions')]),
        ];
    }

    private function module(string $label, string $icon, string $default, array $screens): array { return compact('label', 'icon', 'default', 'screens'); }

    private function screen(string $label, string $kind = 'list'): array
    {
        return ['label' => $label, 'title' => $label, 'kind' => $kind, 'action' => match ($kind) { 'form' => 'Save changes', 'product-form' => 'Submit for approval', 'workflow' => 'Continue workflow', 'dashboard', 'analytics' => 'View report', default => 'Add record' }, 'description' => 'Manage vendor records with permission-aware workflows and live data.'];
    }

    private function stats(string $module): array
    {
        $labels = match ($module) {
            'dashboard' => ['Total orders', 'Total sales', 'Pending orders', 'Pending settlements'],
            'products' => ['Active products', 'Catalogue views', 'Top category', 'Low stock'],
            'inventory' => ['Units in stock', 'Low stock items', 'Warehouses', 'Adjustments'],
            'orders' => ['Total orders', 'Processing', 'Delivered', 'Cancelled'],
            'returns' => ['Return requests', 'Exchanges', 'Refunds', 'Return rate'],
            'schools' => ['Assigned schools', 'Catalogue views', 'School orders', 'Pending requests'],
            'finance' => ['Gross earnings', 'Commissions', 'Settled', 'Next payout'],
            default => ['Total records', 'Active records', 'Pending records', 'Completed records'],
        };
        $tones = ['indigo', 'green', 'orange', 'blue'];
        return array_map(fn ($label, $index) => ['label' => $label, 'value' => '0', 'hint' => 'No records available', 'tone' => $tones[$index], 'icon' => 'report'], $labels, array_keys($labels));
    }

    private function columns(string $module): array
    {
        return [['key' => 'name', 'label' => $module === 'orders' ? 'Order' : 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']];
    }

    private function fields(string $module, string $screen): array
    {
        return [
            ['label' => $module === 'promotions' ? 'Promotion name or code' : 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name or title'],
            ['label' => 'Category', 'type' => 'select', 'options' => ['Select category']],
            ['label' => 'Price or amount', 'type' => 'number', 'placeholder' => '0.00'],
            ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending review']],
            ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting notes'],
        ];
    }

    private function detailBlocks(string $module, string $screen): array
    {
        return [['label' => 'Vendor', 'value' => auth()->user()?->name ?: 'Vendor workspace'], ['label' => 'Scope', 'value' => 'Current vendor account'], ['label' => 'Last updated', 'value' => '—'], ['label' => 'Audit trail', 'value' => 'Available to authorized vendor users']];
    }
}
