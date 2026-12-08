<?php

namespace App\Http\Controllers;

use App\Models\InventoryAdjustment;
use App\Models\Vendor;
use App\Models\VendorOrderItem;
use App\Models\VendorProduct;
use App\Support\VendorNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(private readonly VendorNavigation $navigation) {}

    public static function screens(): array
    {
        return ['overview', 'sales-analytics', 'all-products', 'add-product', 'categories', 'variants', 'stock', 'warehouses', 'stock-adjustments', 'new-orders', 'processing', 'shipped', 'delivered', 'cancelled', 'return-requests', 'exchanges', 'refunds', 'assigned-schools', 'school-catalogues', 'earnings', 'commissions', 'settlements', 'invoices', 'coupons', 'offers', 'discounts', 'product-reviews', 'responses', 'tickets', 'customer-support', 'business-profile', 'bank-details', 'staff', 'permissions'];
    }

    public function index(Request $request): View
    {
        return $this->render($request, 'overview');
    }

    public function show(Request $request, string $screen): View
    {
        return $this->render($request, $screen);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $vendor = $request->attributes->get('vendor');
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:80', 'unique:vendor_products,sku,NULL,id,vendor_id,'.$vendor->id],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'cost' => ['nullable', 'numeric', 'min:0', 'lte:price', 'max:99999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:10000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        DB::transaction(function () use ($vendor, $data, $request): void {
            $product = $vendor->products()->create($data + [
                'cost' => $data['cost'] ?? 0,
                'status' => 'active',
                'is_school_eligible' => true,
            ]);

            if ($product->stock_quantity > 0) {
                InventoryAdjustment::query()->create([
                    'vendor_id' => $vendor->id,
                    'vendor_product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'quantity_change' => $product->stock_quantity,
                    'quantity_before' => 0,
                    'quantity_after' => $product->stock_quantity,
                    'reason' => 'Opening stock',
                ]);
            }
        });

        return redirect()->route('vendor.screen', ['screen' => 'all-products'])->with('status', 'Product added to your catalogue.');
    }

    public function adjustStock(Request $request): RedirectResponse
    {
        $vendor = $request->attributes->get('vendor');
        $data = $request->validate([
            'vendor_product_id' => ['required', 'integer'],
            'quantity_change' => ['required', 'integer', 'not_in:0', 'between:-10000000,10000000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($vendor, $data, $request): void {
            $product = $vendor->products()->whereKey($data['vendor_product_id'])->lockForUpdate()->firstOrFail();
            $before = $product->stock_quantity;
            $after = $before + $data['quantity_change'];
            abort_if($after < 0, 422, 'Stock cannot be reduced below zero.');

            $product->update(['stock_quantity' => $after]);
            InventoryAdjustment::query()->create([
                'vendor_id' => $vendor->id,
                'vendor_product_id' => $product->id,
                'user_id' => $request->user()->id,
                'quantity_change' => $data['quantity_change'],
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reason' => $data['reason'],
            ]);
        });

        return redirect()->route('vendor.screen', ['screen' => 'stock'])->with('status', 'Inventory updated and adjustment recorded.');
    }

    public function updateOrderItem(Request $request, VendorOrderItem $item): RedirectResponse
    {
        $vendor = $request->attributes->get('vendor');
        abort_unless((int) $item->vendor_id === (int) $vendor->id, 404);
        $data = $request->validate(['status' => ['required', 'in:processing,shipped,delivered,cancelled']]);
        $transitions = [
            'new' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered', 'cancelled'],
        ];
        abort_unless(in_array($data['status'], $transitions[$item->status] ?? [], true), 422, 'This fulfillment status transition is not allowed.');

        $item->update([
            'status' => $data['status'],
            'fulfilled_at' => $data['status'] === 'delivered' ? now() : $item->fulfilled_at,
        ]);
        $statuses = $item->order->items()->pluck('status');
        $orderStatus = $statuses->every(fn (string $status): bool => $status === 'cancelled')
            ? 'cancelled'
            : ($statuses->every(fn (string $status): bool => in_array($status, ['delivered', 'cancelled'], true)) ? 'delivered' : ($statuses->contains('shipped') ? 'shipped' : 'processing'));
        $item->order->update(['status' => $orderStatus]);

        return back()->with('status', 'Order status updated.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $vendor = $request->attributes->get('vendor');
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'tax_id' => ['nullable', 'string', 'max:80'],
        ]);
        $vendor->update($data);

        return back()->with('status', 'Business profile saved.');
    }

    public function updateBankDetails(Request $request): RedirectResponse
    {
        $vendor = $request->attributes->get('vendor');
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:180'],
            'bank_account_holder' => ['required', 'string', 'max:180'],
            'bank_account_number' => ['required', 'string', 'max:100'],
            'bank_routing_code' => ['required', 'string', 'max:40'],
        ]);
        $vendor->update($data);

        return back()->with('status', 'Payout bank details saved.');
    }

    private function render(Request $request, string $screen): View
    {
        $module = $this->moduleFor($screen);
        abort_unless($module !== null, 404);
        $vendor = $request->attributes->get('vendor');
        $config = $this->catalog()[$module];

        return view('vendor.index', [
            'vendor' => ['name' => $vendor->business_name, 'initials' => collect(explode(' ', $vendor->business_name))->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode(''), 'schools' => 0, 'products' => $vendor->products()->count()],
            'module' => $module,
            'screen' => $screen,
            'moduleConfig' => $config,
            'screenConfig' => $config['screens'][$screen],
            'stats' => $this->stats($vendor, $module),
            'columns' => $this->columns($module, $screen),
            'rows' => $this->rows($vendor, $module, $screen),
            'fields' => $this->fields($module, $screen, $vendor),
            'products' => $vendor->products()->orderBy('name')->get(['id', 'name', 'sku', 'stock_quantity']),
            'detailBlocks' => $this->detailBlocks($vendor),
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
            'dashboard' => $this->module('Dashboard', 'grid', 'overview', ['overview' => $this->screen('Vendor dashboard', 'dashboard'), 'sales-analytics' => $this->screen('Sales analytics', 'analytics')]),
            'products' => $this->module('Products', 'store', 'all-products', ['all-products' => $this->screen('All products'), 'add-product' => $this->screen('Add product', 'product-form'), 'categories' => $this->screen('Categories'), 'variants' => $this->screen('Variants')]),
            'inventory' => $this->module('Inventory', 'branch', 'stock', ['stock' => $this->screen('Stock'), 'warehouses' => $this->screen('Warehouses'), 'stock-adjustments' => $this->screen('Stock adjustments', 'inventory-form')]),
            'orders' => $this->module('Orders', 'report', 'new-orders', ['new-orders' => $this->screen('New orders'), 'processing' => $this->screen('Processing'), 'shipped' => $this->screen('Shipped'), 'delivered' => $this->screen('Delivered'), 'cancelled' => $this->screen('Cancelled')]),
            'returns' => $this->module('Returns', 'arrow', 'return-requests', ['return-requests' => $this->screen('Return requests'), 'exchanges' => $this->screen('Exchanges', 'workflow'), 'refunds' => $this->screen('Refunds')]),
            'schools' => $this->module('Schools', 'school', 'assigned-schools', ['assigned-schools' => $this->screen('Assigned schools'), 'school-catalogues' => $this->screen('School-specific catalogues')]),
            'finance' => $this->module('Finance', 'calculator', 'earnings', ['earnings' => $this->screen('Earnings', 'analytics'), 'commissions' => $this->screen('Commissions'), 'settlements' => $this->screen('Settlements', 'workflow'), 'invoices' => $this->screen('Invoices')]),
            'promotions' => $this->module('Promotions', 'chart', 'coupons', ['coupons' => $this->screen('Coupons'), 'offers' => $this->screen('Offers'), 'discounts' => $this->screen('Discounts')]),
            'reviews' => $this->module('Reviews', 'check', 'product-reviews', ['product-reviews' => $this->screen('Product reviews'), 'responses' => $this->screen('Responses')]),
            'support' => $this->module('Support', 'question', 'tickets', ['tickets' => $this->screen('Tickets'), 'customer-support' => $this->screen('Customer support', 'detail')]),
            'settings' => $this->module('Settings', 'settings', 'business-profile', ['business-profile' => $this->screen('Business profile', 'business-form'), 'bank-details' => $this->screen('Bank details', 'bank-form'), 'staff' => $this->screen('Staff'), 'permissions' => $this->screen('Permissions')]),
        ];
    }

    private function module(string $label, string $icon, string $default, array $screens): array
    {
        return compact('label', 'icon', 'default', 'screens');
    }

    private function screen(string $label, string $kind = 'list'): array
    {
        $action = match ($kind) {
            'product-form' => 'Add product',
            'inventory-form' => 'Update stock',
            'business-form', 'bank-form' => 'Save changes',
            'workflow' => 'Continue workflow',
            'dashboard', 'analytics' => 'View report',
            default => 'Add record',
        };

        return ['label' => $label, 'title' => $label, 'kind' => $kind, 'action' => $action, 'description' => 'Manage your catalogue, stock, orders, and business records.'];
    }

    private function stats(Vendor $vendor, string $module): array
    {
        $orderItems = $vendor->orderItems();
        $values = match ($module) {
            'dashboard', 'orders' => [
                $orderItems->count(), $orderItems->where('status', 'processing')->count(), $orderItems->where('status', 'delivered')->count(), $orderItems->where('status', 'cancelled')->count(),
            ],
            'products' => [$vendor->products()->where('status', 'active')->count(), $vendor->products()->count(), $vendor->products()->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(), $vendor->products()->distinct('category')->count('category')],
            'inventory' => [$vendor->products()->sum('stock_quantity'), $vendor->products()->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(), 1, $vendor->inventoryAdjustments()->count()],
            'finance' => [$orderItems->sum('vendor_amount'), $orderItems->sum('commission_amount'), $orderItems->where('status', 'delivered')->sum('vendor_amount'), 0],
            default => [$vendor->products()->count(), $orderItems->count(), $orderItems->where('status', 'new')->count(), $orderItems->where('status', 'delivered')->count()],
        };
        $labels = match ($module) {
            'dashboard', 'orders' => ['Order items', 'Processing', 'Delivered', 'Cancelled'],
            'products' => ['Active products', 'Catalogue views', 'Low stock', 'Categories'],
            'inventory' => ['Units in stock', 'Low stock items', 'Warehouses', 'Adjustments'],
            'finance' => ['Net earnings', 'Commissions', 'Delivered earnings', 'Next payout'],
            default => ['Total records', 'Active records', 'Pending records', 'Completed records'],
        };
        $tones = ['indigo', 'green', 'orange', 'blue'];

        return array_map(fn ($value, $index): array => ['label' => $labels[$index], 'value' => $index < 3 && $module === 'finance' ? '₹'.number_format((float) $value, 2) : number_format((float) $value), 'hint' => 'Current vendor account', 'tone' => $tones[$index], 'icon' => 'report'], $values, array_keys($values));
    }

    private function columns(string $module, string $screen): array
    {
        if ($screen === 'categories') {
            return [['key' => 'name', 'label' => 'Category'], ['key' => 'detail', 'label' => 'Products'], ['key' => 'owner', 'label' => 'Stock units'], ['key' => 'updated', 'label' => 'Last updated'], ['key' => 'status', 'label' => 'Status']];
        }

        return match ($module) {
            'products', 'inventory' => [['key' => 'name', 'label' => 'Product'], ['key' => 'detail', 'label' => 'SKU / Category'], ['key' => 'owner', 'label' => 'Price'], ['key' => 'updated', 'label' => 'Stock'], ['key' => 'status', 'label' => 'Status']],
            'orders' => [['key' => 'name', 'label' => 'Order'], ['key' => 'detail', 'label' => 'Product'], ['key' => 'owner', 'label' => 'School'], ['key' => 'updated', 'label' => 'Amount'], ['key' => 'status', 'label' => 'Status']],
            'finance' => [['key' => 'name', 'label' => 'Order'], ['key' => 'detail', 'label' => 'Product'], ['key' => 'owner', 'label' => 'Gross'], ['key' => 'updated', 'label' => 'Commission'], ['key' => 'status', 'label' => 'Net']],
            default => [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
        };
    }

    private function rows(Vendor $vendor, string $module, string $screen): array
    {
        if ($module === 'products' || $module === 'inventory') {
            if ($screen === 'variants' || ($module === 'inventory' && $screen === 'warehouses')) {
                return [];
            }

            if ($screen === 'categories') {
                return $vendor->products()->select('category')->selectRaw('COUNT(*) as products_count, SUM(stock_quantity) as stock_units')->groupBy('category')->orderBy('category')->get()->map(fn ($category): array => [
                    'name' => $category->category,
                    'detail' => (string) $category->products_count,
                    'owner' => number_format((int) $category->stock_units),
                    'updated' => '—',
                    'status' => 'Active',
                ])->all();
            }

            $query = $vendor->products()->orderBy('name');

            return $query->get()->map(fn (VendorProduct $product): array => ['name' => $product->name, 'detail' => $product->sku.' · '.$product->category, 'owner' => '₹'.number_format((float) $product->price, 2), 'updated' => number_format($product->stock_quantity).' units', 'status' => ucfirst($product->status)])->all();
        }

        if ($module === 'orders' || $module === 'finance' || $module === 'dashboard') {
            $query = $vendor->orderItems()->with(['order.school', 'product'])->latest();
            $status = match ($screen) {
                'new-orders' => 'new',
                'processing' => 'processing',
                'shipped' => 'shipped',
                'delivered' => 'delivered',
                'cancelled' => 'cancelled',
                default => null,
            };
            if ($status !== null) {
                $query->where('status', $status);
            }

            return $query->limit(10)->get()->map(fn (VendorOrderItem $item): array => [
                'id' => $item->id,
                'name' => $item->order->order_number,
                'detail' => $item->product->name.' × '.$item->quantity,
                'owner' => $module === 'finance' ? '₹'.number_format((float) ($item->unit_price * $item->quantity), 2) : $item->order->school->name,
                'updated' => $module === 'finance' ? '₹'.number_format((float) $item->commission_amount, 2) : '₹'.number_format((float) ($item->unit_price * $item->quantity), 2),
                'status' => $module === 'finance' ? '₹'.number_format((float) $item->vendor_amount, 2) : ucfirst($item->status),
                'availableStatuses' => match ($item->status) {
                    'new' => ['processing', 'cancelled'],
                    'processing' => ['shipped', 'cancelled'],
                    'shipped' => ['delivered', 'cancelled'],
                    default => [],
                },
            ])->all();
        }

        if ($module === 'settings' && $screen === 'business-profile') {
            return [['name' => $vendor->business_name, 'detail' => $vendor->email, 'owner' => $vendor->phone ?: '—', 'updated' => $vendor->updated_at?->format('d M Y') ?: '—', 'status' => ucfirst($vendor->status)]];
        }

        if ($module === 'schools') {
            return $vendor->orderItems()->with('order.school')->get()->map(fn (VendorOrderItem $item): array => [
                'school' => $item->order->school,
                'name' => $item->order->school->name,
                'detail' => 'Marketplace customer',
                'owner' => '1 order',
                'updated' => $item->order->created_at->format('d M Y'),
                'status' => ucfirst($item->status),
            ])->unique(fn (array $row): int => $row['school']->id)->map(function (array $row): array {
                unset($row['school']);

                return $row;
            })->values()->all();
        }

        return [];
    }

    private function fields(string $module, string $screen, Vendor $vendor): array
    {
        if ($screen === 'add-product') {
            return [
                ['name' => 'sku', 'label' => 'SKU', 'type' => 'text', 'required' => true],
                ['name' => 'name', 'label' => 'Product name', 'type' => 'text', 'required' => true],
                ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'required' => true],
                ['name' => 'price', 'label' => 'Selling price (₹)', 'type' => 'number', 'step' => '0.01', 'required' => true],
                ['name' => 'cost', 'label' => 'Unit cost (₹)', 'type' => 'number', 'step' => '0.01'],
                ['name' => 'stock_quantity', 'label' => 'Opening stock', 'type' => 'number', 'required' => true],
                ['name' => 'low_stock_threshold', 'label' => 'Low stock alert at', 'type' => 'number', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ];
        }

        if ($screen === 'stock-adjustments') {
            return [
                ['name' => 'vendor_product_id', 'label' => 'Product', 'type' => 'product-select', 'required' => true],
                ['name' => 'quantity_change', 'label' => 'Quantity change (+/-)', 'type' => 'number', 'required' => true],
                ['name' => 'reason', 'label' => 'Reason', 'type' => 'text', 'required' => true],
            ];
        }

        if ($screen === 'business-profile') {
            return [
                ['name' => 'business_name', 'label' => 'Business name', 'type' => 'text', 'value' => $vendor->business_name, 'required' => true],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'value' => $vendor->phone],
                ['name' => 'address', 'label' => 'Business address', 'type' => 'textarea', 'value' => $vendor->address],
                ['name' => 'tax_id', 'label' => 'Tax ID', 'type' => 'text', 'value' => $vendor->tax_id],
            ];
        }

        if ($screen === 'bank-details') {
            return [
                ['name' => 'bank_name', 'label' => 'Bank name', 'type' => 'text', 'value' => $vendor->bank_name, 'required' => true],
                ['name' => 'bank_account_holder', 'label' => 'Account holder', 'type' => 'text', 'value' => $vendor->bank_account_holder, 'required' => true],
                ['name' => 'bank_account_number', 'label' => 'Account number', 'type' => 'text', 'value' => $vendor->bank_account_number, 'required' => true],
                ['name' => 'bank_routing_code', 'label' => 'Routing / IFSC code', 'type' => 'text', 'value' => $vendor->bank_routing_code, 'required' => true],
            ];
        }

        return [['name' => 'name', 'label' => $module === 'promotions' ? 'Promotion name or code' : 'Name or title', 'type' => 'text']];
    }

    private function detailBlocks(Vendor $vendor): array
    {
        return [
            ['label' => 'Vendor', 'value' => $vendor->business_name],
            ['label' => 'Status', 'value' => ucfirst($vendor->status)],
            ['label' => 'Commission', 'value' => $vendor->commission_rate.'%'],
            ['label' => 'Last updated', 'value' => $vendor->updated_at?->format('d M Y') ?: '—'],
        ];
    }
}
