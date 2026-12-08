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
        return [
            'overview', 'sales-analytics', 'all-products', 'add-product', 'categories', 'variants',
            'stock', 'warehouses', 'stock-adjustments', 'new-orders', 'processing', 'shipped', 'delivered', 'cancelled',
            'return-requests', 'exchanges', 'refunds', 'assigned-schools', 'school-catalogues',
            'earnings', 'commissions', 'settlements', 'invoices', 'coupons', 'offers', 'discounts',
            'product-reviews', 'responses', 'tickets', 'customer-support', 'business-profile', 'bank-details', 'staff', 'permissions',
        ];
    }

    public function index(): View
    {
        return $this->render('overview');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $module = $this->moduleFor($screen);
        abort_unless($module !== null, 404);
        $config = $this->catalog()[$module];
        $screenConfig = $config['screens'][$screen];

        return view('vendor.index', [
            'vendor' => ['name' => 'LearnWell Supplies', 'initials' => 'LS', 'schools' => 3, 'products' => 126],
            'module' => $module,
            'screen' => $screen,
            'moduleConfig' => $config,
            'screenConfig' => $screenConfig,
            'stats' => $this->stats($module),
            'columns' => $this->columns($module),
            'rows' => $this->rows($module),
            'fields' => $this->fields($module, $screen),
            'detailBlocks' => $this->detailBlocks($module, $screen),
            'sidebarGroups' => $this->navigation->visibleGroups(),
            'activeSidebarKey' => $module,
        ]);
    }

    private function moduleFor(string $screen): ?string
    {
        foreach ($this->catalog() as $module => $config) {
            if (isset($config['screens'][$screen])) {
                return $module;
            }
        }

        return null;
    }

    private function catalog(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'grid', 'default' => 'overview', 'screens' => [
                'overview' => self::screen('Vendor Dashboard', 'dashboard'), 'sales-analytics' => self::screen('Sales analytics', 'analytics'),
            ]],
            'products' => ['label' => 'Products', 'icon' => 'store', 'default' => 'all-products', 'screens' => [
                'all-products' => self::screen('All products'), 'add-product' => self::screen('Add product', 'product-form'),
                'categories' => self::screen('Categories'), 'variants' => self::screen('Variants'),
            ]],
            'inventory' => ['label' => 'Inventory', 'icon' => 'branch', 'default' => 'stock', 'screens' => [
                'stock' => self::screen('Stock'), 'warehouses' => self::screen('Warehouses'), 'stock-adjustments' => self::screen('Stock adjustments', 'workflow'),
            ]],
            'orders' => ['label' => 'Orders', 'icon' => 'report', 'default' => 'new-orders', 'screens' => [
                'new-orders' => self::screen('New orders'), 'processing' => self::screen('Processing'), 'shipped' => self::screen('Shipped'),
                'delivered' => self::screen('Delivered'), 'cancelled' => self::screen('Cancelled'),
            ]],
            'returns' => ['label' => 'Returns', 'icon' => 'arrow', 'default' => 'return-requests', 'screens' => [
                'return-requests' => self::screen('Return requests'), 'exchanges' => self::screen('Exchanges', 'workflow'), 'refunds' => self::screen('Refunds'),
            ]],
            'schools' => ['label' => 'Schools', 'icon' => 'school', 'default' => 'assigned-schools', 'screens' => [
                'assigned-schools' => self::screen('Assigned schools'), 'school-catalogues' => self::screen('School-specific catalogues'),
            ]],
            'finance' => ['label' => 'Finance', 'icon' => 'calculator', 'default' => 'earnings', 'screens' => [
                'earnings' => self::screen('Earnings', 'analytics'), 'commissions' => self::screen('Commissions'), 'settlements' => self::screen('Settlements', 'workflow'), 'invoices' => self::screen('Invoices'),
            ]],
            'promotions' => ['label' => 'Promotions', 'icon' => 'chart', 'default' => 'coupons', 'screens' => [
                'coupons' => self::screen('Coupons'), 'offers' => self::screen('Offers', 'form'), 'discounts' => self::screen('Discounts'),
            ]],
            'reviews' => ['label' => 'Reviews', 'icon' => 'check', 'default' => 'product-reviews', 'screens' => [
                'product-reviews' => self::screen('Product reviews'), 'responses' => self::screen('Responses', 'form'),
            ]],
            'support' => ['label' => 'Support', 'icon' => 'question', 'default' => 'tickets', 'screens' => [
                'tickets' => self::screen('Tickets'), 'customer-support' => self::screen('Customer support', 'detail'),
            ]],
            'settings' => ['label' => 'Settings', 'icon' => 'settings', 'default' => 'business-profile', 'screens' => [
                'business-profile' => self::screen('Business profile', 'form'), 'bank-details' => self::screen('Bank details', 'form'),
                'staff' => self::screen('Staff'), 'permissions' => self::screen('Permissions'),
            ]],
        ];
    }

    private static function screen(string $label, string $kind = 'list'): array
    {
        return [
            'label' => $label,
            'title' => $label,
            'kind' => $kind,
            'action' => match ($kind) { 'form' => 'Save changes', 'product-form' => 'Submit for approval', 'workflow' => 'Continue workflow', 'dashboard', 'analytics' => 'View report', default => 'Add record' },
            'description' => match ($kind) {
                'dashboard' => 'A clear view of marketplace performance, fulfilment health and next actions for your business.',
                'analytics' => 'Understand sales velocity, school demand and product performance across your assigned catalogue.',
                'form', 'product-form' => 'Keep your marketplace information accurate with clear fields, validation and approval history.',
                'workflow' => 'Move records through review, fulfilment and approval steps with an auditable workflow.',
                'detail' => 'Review the full context, conversation history and permission-aware actions for this record.',
                default => 'Search, filter and manage your marketplace records with a consistent vendor workflow.',
            },
        ];
    }

    private function stats(string $module): array
    {
        $sets = [
            'dashboard' => [['label' => 'Total orders', 'value' => '248', 'hint' => 'Across assigned schools'], ['label' => 'Total sales', 'value' => '₹2.48L', 'hint' => 'This academic month'], ['label' => 'Pending orders', 'value' => '32', 'hint' => 'Need fulfilment'], ['label' => 'Pending settlements', 'value' => '₹45,200', 'hint' => 'Awaiting approval'], ['label' => 'Active products', 'value' => '128', 'hint' => 'Published catalogue'], ['label' => 'Low stock products', 'value' => '12', 'hint' => 'Needs restocking']],
            'products' => [['label' => 'Active products', 'value' => '126', 'hint' => '8 drafts in progress'], ['label' => 'Catalogue views', 'value' => '18.4K', 'hint' => 'This month'], ['label' => 'Top category', 'value' => 'Books', 'hint' => '42% of sales'], ['label' => 'Low stock', 'value' => '8', 'hint' => 'Needs attention']],
            'inventory' => [['label' => 'Units in stock', 'value' => '8,420', 'hint' => 'Across 3 warehouses'], ['label' => 'Low stock items', 'value' => '8', 'hint' => 'Reorder recommended'], ['label' => 'Warehouses', 'value' => '3', 'hint' => 'All active'], ['label' => 'Adjustments', 'value' => '12', 'hint' => 'This month']],
            'orders' => [['label' => 'Total orders', 'value' => '248', 'hint' => 'This month'], ['label' => 'Processing', 'value' => '32', 'hint' => 'Due within 24 hours'], ['label' => 'Delivered', 'value' => '196', 'hint' => '92% on time'], ['label' => 'Cancelled', 'value' => '4', 'hint' => '1.6% cancellation rate']],
            'returns' => [['label' => 'Return requests', 'value' => '12', 'hint' => '4 need review'], ['label' => 'Exchanges', 'value' => '6', 'hint' => 'In progress'], ['label' => 'Refunds', 'value' => '₹18,400', 'hint' => 'This month'], ['label' => 'Return rate', 'value' => '2.8%', 'hint' => 'Below category average']],
            'schools' => [['label' => 'Assigned schools', 'value' => '3', 'hint' => '2 active catalogues'], ['label' => 'Catalogue views', 'value' => '4.8K', 'hint' => 'This month'], ['label' => 'School orders', 'value' => '84', 'hint' => 'Across 3 schools'], ['label' => 'Pending requests', 'value' => '2', 'hint' => 'Need response']],
            'finance' => [['label' => 'Gross earnings', 'value' => '₹6.8L', 'hint' => 'October 2026'], ['label' => 'Commissions', 'value' => '₹34,000', 'hint' => '5% marketplace rate'], ['label' => 'Settled', 'value' => '₹5.2L', 'hint' => 'This financial year'], ['label' => 'Next payout', 'value' => '31 Oct', 'hint' => '₹1.24L scheduled']],
            'promotions' => [['label' => 'Active coupons', 'value' => '8', 'hint' => '2 ending this week'], ['label' => 'Offer redemptions', 'value' => '184', 'hint' => 'This month'], ['label' => 'Discount value', 'value' => '₹24,800', 'hint' => 'Customer savings'], ['label' => 'Conversion lift', 'value' => '12.8%', 'hint' => 'Compared with baseline']],
            'reviews' => [['label' => 'Product reviews', 'value' => '842', 'hint' => 'Across 126 products'], ['label' => 'Average rating', 'value' => '4.8', 'hint' => 'Out of 5.0'], ['label' => 'Response rate', 'value' => '96%', 'hint' => 'Within 48 hours'], ['label' => 'Needs response', 'value' => '18', 'hint' => 'Customer follow-up']],
            'support' => [['label' => 'Open tickets', 'value' => '8', 'hint' => '2 high priority'], ['label' => 'First response', 'value' => '1h 42m', 'hint' => 'This month average'], ['label' => 'Resolved', 'value' => '42', 'hint' => 'This quarter'], ['label' => 'Satisfaction', 'value' => '4.9/5', 'hint' => 'From 32 ratings']],
            'settings' => [['label' => 'Profile completion', 'value' => '92%', 'hint' => 'Add tax details to finish'], ['label' => 'Staff members', 'value' => '6', 'hint' => '3 active today'], ['label' => 'Permissions', 'value' => '4 roles', 'hint' => 'Last reviewed today'], ['label' => 'Verification', 'value' => 'Active', 'hint' => 'Business verified']],
        ];
        $tones = ['indigo', 'green', 'orange', 'blue', 'indigo', 'orange'];
        $icons = ['report', 'calculator', 'warning', 'calculator', 'store', 'warning'];

        return array_map(fn (array $stat, int $index): array => $stat + ['tone' => $tones[$index], 'icon' => $icons[$index]], $sets[$module], array_keys($sets[$module]));
    }

    private function columns(string $module): array
    {
        return match ($module) {
            'products' => [['key' => 'name', 'label' => 'Product'], ['key' => 'detail', 'label' => 'Category'], ['key' => 'owner', 'label' => 'Price'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'inventory' => [['key' => 'name', 'label' => 'Item'], ['key' => 'detail', 'label' => 'Warehouse'], ['key' => 'owner', 'label' => 'Quantity'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'orders' => [['key' => 'name', 'label' => 'Order'], ['key' => 'detail', 'label' => 'School'], ['key' => 'owner', 'label' => 'Amount'], ['key' => 'updated', 'label' => 'Date'], ['key' => 'status', 'label' => 'Status']],
            'returns' => [['key' => 'name', 'label' => 'Request'], ['key' => 'detail', 'label' => 'Order / reason'], ['key' => 'owner', 'label' => 'Amount'], ['key' => 'updated', 'label' => 'Requested'], ['key' => 'status', 'label' => 'Status']],
            'schools' => [['key' => 'name', 'label' => 'School'], ['key' => 'detail', 'label' => 'Catalogue'], ['key' => 'owner', 'label' => 'Orders'], ['key' => 'updated', 'label' => 'Last activity'], ['key' => 'status', 'label' => 'Status']],
            'finance' => [['key' => 'name', 'label' => 'Finance record'], ['key' => 'detail', 'label' => 'Period / reference'], ['key' => 'owner', 'label' => 'Amount'], ['key' => 'updated', 'label' => 'Date'], ['key' => 'status', 'label' => 'Status']],
            'promotions' => [['key' => 'name', 'label' => 'Promotion'], ['key' => 'detail', 'label' => 'Type / audience'], ['key' => 'owner', 'label' => 'Usage'], ['key' => 'updated', 'label' => 'Ends'], ['key' => 'status', 'label' => 'Status']],
            'reviews' => [['key' => 'name', 'label' => 'Product'], ['key' => 'detail', 'label' => 'School / rating'], ['key' => 'owner', 'label' => 'Response'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'support' => [['key' => 'name', 'label' => 'Ticket'], ['key' => 'detail', 'label' => 'Requester / topic'], ['key' => 'owner', 'label' => 'Priority'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'settings' => [['key' => 'name', 'label' => 'Setting'], ['key' => 'detail', 'label' => 'Scope'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            default => [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
        };
    }

    private function rows(string $module): array
    {
        $sets = [
            'dashboard' => [['order' => 'ORD-1001', 'product' => 'School uniform', 'status' => 'Processing', 'tone' => 'pending'], ['order' => 'ORD-1002', 'product' => 'Textbook bundle', 'status' => 'Shipped', 'tone' => 'information'], ['order' => 'ORD-1003', 'product' => 'Stationery kit', 'status' => 'Delivered', 'tone' => 'approved']],
            'products' => [['name' => 'Grade 10 Physics Kit · SKU-2048', 'detail' => 'Science · School supplies', 'owner' => '₹2,400', 'updated' => 'Today · 10:20', 'status' => 'Published', 'tone' => 'active'], ['name' => 'A4 ruled notebooks · SKU-1882', 'detail' => 'Stationery · Bulk pack', 'owner' => '₹420', 'updated' => '20 Oct 2026', 'status' => 'Published', 'tone' => 'approved'], ['name' => 'Geometry box · SKU-1024', 'detail' => 'Stationery · Student kit', 'owner' => '₹180', 'updated' => '19 Oct 2026', 'status' => 'Low stock', 'tone' => 'warning'], ['name' => 'Teacher planner · SKU-0881', 'detail' => 'Office · Staff resources', 'owner' => '₹650', 'updated' => '18 Oct 2026', 'status' => 'Draft', 'tone' => 'pending']],
            'inventory' => [['name' => 'A4 ruled notebooks · SKU-1882', 'detail' => 'Main warehouse', 'owner' => '420 units', 'updated' => 'Today · 09:10', 'status' => 'In stock', 'tone' => 'active'], ['name' => 'Science lab kit · SKU-2048', 'detail' => 'North branch store', 'owner' => '18 units', 'updated' => '20 Oct 2026', 'status' => 'Low stock', 'tone' => 'warning'], ['name' => 'Teacher planners · SKU-0881', 'detail' => 'South warehouse', 'owner' => '86 units', 'updated' => '19 Oct 2026', 'status' => 'In stock', 'tone' => 'approved'], ['name' => 'Stock adjustment · ADJ-012', 'detail' => 'Damaged items · Main warehouse', 'owner' => '−12 units', 'updated' => '18 Oct 2026', 'status' => 'Awaiting review', 'tone' => 'pending']],
            'orders' => [['name' => 'ORD-2026-2048', 'detail' => 'Northbridge Academy · 10 items', 'owner' => '₹84,000', 'updated' => '21 Oct 2026', 'status' => 'New', 'tone' => 'pending'], ['name' => 'ORD-2026-2041', 'detail' => 'Greenfield School · 18 items', 'owner' => '₹1,24,000', 'updated' => '20 Oct 2026', 'status' => 'Processing', 'tone' => 'information'], ['name' => 'ORD-2026-2032', 'detail' => 'Lakeside Academy · 6 items', 'owner' => '₹42,800', 'updated' => '19 Oct 2026', 'status' => 'Shipped', 'tone' => 'active'], ['name' => 'ORD-2026-2018', 'detail' => 'Northbridge Academy · 24 items', 'owner' => '₹2,18,400', 'updated' => '17 Oct 2026', 'status' => 'Delivered', 'tone' => 'approved']],
            'returns' => [['name' => 'RET-2026-018', 'detail' => 'ORD-2026-1998 · Damaged packaging', 'owner' => '₹2,400', 'updated' => '21 Oct 2026', 'status' => 'Pending review', 'tone' => 'pending'], ['name' => 'EXC-2026-006', 'detail' => 'ORD-2026-1940 · Size exchange', 'owner' => '₹650', 'updated' => '20 Oct 2026', 'status' => 'Exchange approved', 'tone' => 'approved'], ['name' => 'REF-2026-014', 'detail' => 'ORD-2026-1872 · Duplicate order', 'owner' => '₹8,400', 'updated' => '18 Oct 2026', 'status' => 'Refund processing', 'tone' => 'information'], ['name' => 'RET-2026-011', 'detail' => 'ORD-2026-1804 · Wrong item', 'owner' => '₹1,200', 'updated' => '15 Oct 2026', 'status' => 'Resolved', 'tone' => 'active']],
            'schools' => [['name' => 'Northbridge Academy', 'detail' => 'Primary catalogue · 84 products', 'owner' => '42 orders', 'updated' => 'Today · 09:42', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Greenfield School', 'detail' => 'Books catalogue · 62 products', 'owner' => '28 orders', 'updated' => '20 Oct 2026', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'Lakeside Academy', 'detail' => 'Pending catalogue access', 'owner' => '14 orders', 'updated' => '18 Oct 2026', 'status' => 'Needs response', 'tone' => 'pending'], ['name' => 'School catalogue request · REQ-08', 'detail' => 'New category: STEM kits', 'owner' => 'Vendor action', 'updated' => '17 Oct 2026', 'status' => 'Review', 'tone' => 'warning']],
            'finance' => [['name' => 'Sales earnings · OCT-26', 'detail' => '01–21 Oct · Marketplace', 'owner' => '₹6,80,000', 'updated' => '21 Oct 2026', 'status' => 'Calculated', 'tone' => 'active'], ['name' => 'Commission · OCT-26', 'detail' => 'Standard marketplace rate', 'owner' => '₹34,000', 'updated' => '21 Oct 2026', 'status' => 'Applied', 'tone' => 'information'], ['name' => 'Settlement · SET-018', 'detail' => '01–15 Oct 2026', 'owner' => '₹1,24,000', 'updated' => '18 Oct 2026', 'status' => 'Ready', 'tone' => 'pending'], ['name' => 'INV-2026-042', 'detail' => 'Marketplace service invoice', 'owner' => '₹34,000', 'updated' => '15 Oct 2026', 'status' => 'Paid', 'tone' => 'approved']],
            'promotions' => [['name' => 'BACKTOSCHOOL20', 'detail' => 'Coupon · All schools', 'owner' => '184 uses', 'updated' => '31 Oct 2026', 'status' => 'Active', 'tone' => 'active'], ['name' => 'STEM kit bundle', 'detail' => 'Offer · Science category', 'owner' => '42 redemptions', 'updated' => '15 Nov 2026', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'Bulk order discount', 'detail' => 'Discount · Orders over ₹50K', 'owner' => '12 uses', 'updated' => '30 Nov 2026', 'status' => 'Scheduled', 'tone' => 'information'], ['name' => 'TERM1SAVE', 'detail' => 'Coupon · All schools', 'owner' => '62 uses', 'updated' => '15 Oct 2026', 'status' => 'Expired', 'tone' => 'inactive']],
            'reviews' => [['name' => 'Grade 10 Physics Kit', 'detail' => 'Northbridge Academy · 5.0/5', 'owner' => 'Responded', 'updated' => 'Today · 08:20', 'status' => 'Published', 'tone' => 'approved'], ['name' => 'A4 ruled notebooks', 'detail' => 'Greenfield School · 4.5/5', 'owner' => 'Responded', 'updated' => '20 Oct 2026', 'status' => 'Published', 'tone' => 'active'], ['name' => 'Teacher planner', 'detail' => 'Lakeside Academy · 3.0/5', 'owner' => 'Needs response', 'updated' => '19 Oct 2026', 'status' => 'Pending', 'tone' => 'pending'], ['name' => 'Science lab kit', 'detail' => 'Northbridge Academy · 4.8/5', 'owner' => 'Response sent', 'updated' => '18 Oct 2026', 'status' => 'Published', 'tone' => 'approved']],
            'support' => [['name' => 'TKT-2026-104 · Catalogue sync', 'detail' => 'Northbridge Academy · Product data', 'owner' => 'High', 'updated' => 'Today · 09:42', 'status' => 'Open', 'tone' => 'warning'], ['name' => 'TKT-2026-103 · Settlement question', 'detail' => 'Finance · Payouts', 'owner' => 'Medium', 'updated' => 'Today · 08:36', 'status' => 'In progress', 'tone' => 'information'], ['name' => 'TKT-2026-102 · Add category', 'detail' => 'Products · Catalogue', 'owner' => 'Low', 'updated' => '20 Oct 2026', 'status' => 'Resolved', 'tone' => 'approved'], ['name' => 'TKT-2026-101 · Bank verification', 'detail' => 'Settings · Compliance', 'owner' => 'Medium', 'updated' => '18 Oct 2026', 'status' => 'Closed', 'tone' => 'inactive']],
            'settings' => [['name' => 'Business profile', 'detail' => 'Vendor-wide · Account owner', 'owner' => '92% complete', 'updated' => 'Today · 09:10', 'status' => 'Verified', 'tone' => 'approved'], ['name' => 'Bank details', 'detail' => 'Payout account · Finance team', 'owner' => '•••• 9284', 'updated' => '20 Oct 2026', 'status' => 'Verified', 'tone' => 'active'], ['name' => 'Catalogue manager', 'detail' => 'Staff role · 3 members', 'owner' => 'Products + inventory', 'updated' => '19 Oct 2026', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Order processor', 'detail' => 'Staff role · 2 members', 'owner' => 'Orders + returns', 'updated' => '18 Oct 2026', 'status' => 'Active', 'tone' => 'active']],
        ];

        return $sets[$module];
    }

    private function fields(string $module, string $screen): array
    {
        $fields = [
            ['label' => 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name or title'],
            ['label' => 'Category', 'type' => 'select', 'options' => ['Books & learning', 'Stationery', 'Science kits', 'Office supplies']],
            ['label' => 'Price or amount', 'type' => 'number', 'placeholder' => '0.00'],
            ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending review']],
            ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting notes'],
        ];
        if ($module === 'settings') {
            $fields[0]['label'] = $screen === 'bank-details' ? 'Account holder name' : 'Business name';
            $fields[1] = ['label' => 'Verification status', 'type' => 'select', 'options' => ['Verified', 'Pending review', 'Needs update']];
        }
        if ($module === 'promotions') {
            $fields[0]['label'] = 'Promotion name or code';
            $fields[1] = ['label' => 'Audience', 'type' => 'select', 'options' => ['All assigned schools', 'Northbridge Academy', 'Greenfield School']];
        }
        if ($module === 'reviews') {
            $fields[0]['label'] = 'Response subject';
            $fields[1] = ['label' => 'Response tone', 'type' => 'select', 'options' => ['Helpful', 'Apologetic', 'Thankful']];
        }

        return $fields;
    }

    private function detailBlocks(string $module, string $screen): array
    {
        return match ($module) {
            'support' => [['label' => 'Ticket', 'value' => 'TKT-2026-104 · Catalogue sync'], ['label' => 'Requester', 'value' => 'Northbridge Academy admin'], ['label' => 'SLA target', 'value' => '4 hours'], ['label' => 'Assigned team', 'value' => 'Marketplace support']],
            'settings' => [['label' => 'Business', 'value' => 'LearnWell Supplies'], ['label' => 'Verification', 'value' => 'Verified on 04 Oct 2026'], ['label' => 'Assigned schools', 'value' => '3 active accounts'], ['label' => 'Last reviewed', 'value' => '21 Oct 2026 · 09:10']],
            default => [['label' => 'Vendor', 'value' => 'LearnWell Supplies'], ['label' => 'Scope', 'value' => 'All assigned school accounts'], ['label' => 'Last updated', 'value' => '21 Oct 2026 · 10:20'], ['label' => 'Audit trail', 'value' => 'Available to vendor administrators']],
        };
    }
}
