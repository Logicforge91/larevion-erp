<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\School;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Services\MarketplaceOrderService;
use App\Services\PermissionService;
use App\Support\CurrencySymbol;
use App\Support\DashboardShell;
use App\Support\MarketplaceNavigation;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceNavigation $navigation, private readonly SchoolWorkspace $workspace, private readonly MarketplaceOrderService $orders, private readonly DashboardShell $shell) {}

    public static function screens(): array
    {
        return ['catalogue', 'categories', 'products', 'product-details', 'vendor-storefront', 'wishlist', 'cart', 'checkout', 'payment-confirmation', 'orders', 'order-tracking', 'returns', 'invoices', 'support'];
    }

    public function index(Request $request): View
    {
        return $this->render($request, 'home');
    }

    public function show(Request $request, string $screen): View
    {
        return $this->render($request, $screen);
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $this->authorizeMarketplaceUser($request);
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Sign in with a school account to use the marketplace.');
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $product = $this->catalogueQuery($school)->whereKey($data['product_id'])->firstOrFail();
        $this->orders->addToCart($request->user(), $school, $product->load('vendor'), (int) ($data['quantity'] ?? 1));

        return redirect()->route('marketplace.screen', ['screen' => 'cart'])->with('status', 'Product added to your cart.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $this->authorizeMarketplaceUser($request);
        $school = $this->workspace->current();
        $user = $request->user();
        abort_unless($user && $school->exists && (app(PermissionService::class)->hasPlatformAccess($user) || (int) $user->school_id === (int) $school->id), 403, 'Sign in with a school account to place an order.');
        $data = $request->validate([
            'delivery_address' => ['required', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:invoice,bank_transfer,online'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);
        $order = $this->orders->checkout($user, $school, $data['delivery_address'], $data['payment_method'], $data['idempotency_key'] ?? null);

        return redirect()->route('marketplace.screen', ['screen' => 'payment-confirmation'])->with('order_number', $order->order_number);
    }

    private function render(Request $request, string $screen): View
    {
        $this->authorizeMarketplaceUser($request);
        $screens = $this->catalog();
        abort_unless(isset($screens[$screen]), 404);
        $navigationGroups = $this->navigation->groups();
        $menuScreen = $screen === 'product-details' ? 'products' : $screen;
        abort_unless(collect($navigationGroups)->pluck('items')->collapse()->contains('screen', $menuScreen), 403);

        $school = $this->workspace->current();

        $cart = $request->user()?->id && $school->exists
            ? $this->orders->cart($request->user(), $school)->load(['items.product.vendor', 'items.variant'])
            : null;
        $cartProductIds = $cart?->items->pluck('vendor_product_id')->map(fn (mixed $id): int => (int) $id)->all() ?? array_map('intval', array_keys($request->session()->get($this->cartSessionKey(), [])));
        $catalogueScreens = ['home', 'catalogue', 'categories', 'products', 'product-details', 'vendor-storefront'];
        $catalogueSchool = $school->exists ? $school : null;
        $query = $this->catalogueQuery($catalogueSchool)->with('vendor')->orderBy('name');

        if ($screen === 'home') {
            $query->limit(12);
        } elseif (! in_array($screen, $catalogueScreens, true)) {
            $query = empty($cartProductIds) ? $query->whereKey([]) : $query->whereKey($cartProductIds);
        } elseif ($screen === 'product-details') {
            if ($request->filled('product_id')) {
                $query->whereKey($request->integer('product_id'));
            }

            $query->limit(1);
        } elseif ($screen === 'vendor-storefront' && $request->filled('vendor_id')) {
            $query->where('vendor_id', $request->integer('vendor_id'));
        }

        $productModels = $query->get();
        abort_if($screen === 'product-details' && $request->filled('product_id') && $productModels->isEmpty(), 404, 'Product not found.');
        $products = $productModels->map(fn (VendorProduct $product): array => $this->productCard($product))->all();
        $currencySymbol = CurrencySymbol::forSchool($catalogueSchool);
        $cartItems = $cart?->items->map(function ($item) use ($catalogueSchool, $currencySymbol): array {
            $item->product->load(['schoolMappings' => fn (HasMany $query) => $query->where('school_id', $catalogueSchool->getKey())->where('status', 'active')]);
            $lineTotalMinor = $item->unit_price_minor * $item->quantity;

            return ['product' => $this->productCard($item->product), 'quantity' => $item->quantity, 'lineTotal' => $currencySymbol.number_format((float) Money::fromMinor($lineTotalMinor), 2), 'lineTotalMinor' => $lineTotalMinor];
        })->values()->all() ?? $productModels->whereIn('id', $cartProductIds)->map(fn (VendorProduct $product): array => [
            'product' => $this->productCard($product), 'quantity' => 0, 'lineTotal' => $currencySymbol.'0.00', 'lineTotalMinor' => 0,
        ])->values()->all();
        $branchNames = $school->exists ? $school->branches()->where('is_active', true)->orderBy('name')->pluck('name') : collect();
        $academicYear = $school->exists ? $school->academicYears()->where('is_current', true)->value('name') : null;
        $categories = $productModels->groupBy('category')->map(fn ($items, $category): array => ['name' => $category, 'description' => 'School-ready products', 'count' => $items->count(), 'tone' => 'purple', 'icon' => 'store'])->values()->all();
        $orders = $request->user()?->id && $school->exists
            ? Order::query()->where('school_id', $school->id)->where('buyer_user_id', $request->user()->id)->latest()->limit(10)->get()->map(fn (Order $order): array => ['number' => $order->order_number, 'status' => ucfirst($order->status), 'amount' => CurrencySymbol::forSchool($school).number_format($order->total_minor / 100, 2)])->all()
            : [];

        return view('marketplace.index', [
            'shell' => DashboardShell::flatten($this->shell->build($request, [
                'groups' => $navigationGroups,
                'activeKey' => $screen,
                'badges' => ['cart' => count($cartItems)],
                'brand' => ['name' => 'EduNexa', 'accent' => '', 'descriptor' => 'School marketplace', 'icon' => 'store'],
                'showUser' => false,
                'ariaLabel' => 'Marketplace navigation',
                'school' => $school,
                'breadcrumbs' => [['label' => 'EduNexa'], ['label' => 'Marketplace'], ['label' => $screens[$screen]['title'] ?? $screen]],
            ])),
            'screen' => $screen,
            'screenConfig' => $screens[$screen],
            'navigationGroups' => $navigationGroups,
            'school' => $school,
            'marketplaceBranchLabel' => $branchNames->count() === 1 ? $branchNames->first() : ($branchNames->isNotEmpty() ? 'All branches' : 'No branches configured'),
            'marketplaceAcademicYear' => $academicYear ?: 'No academic year configured',
            'products' => $products,
            'categories' => $categories,
            'storeCategories' => $categories,
            'featuredProducts' => $products,
            'orders' => $orders,
            'cartItems' => $cartItems,
            'cartTotal' => Money::fromMinor(collect($cartItems)->sum(fn (array $item): int => $item['lineTotalMinor'])),
            'currencySymbol' => $currencySymbol,
            'vendor' => $this->storefront($productModels, $products),
            'stats' => $this->stats($school, $catalogueSchool),
            'activeProduct' => $products[0] ?? ['name' => 'No product selected', 'category' => '—', 'vendor' => '—', 'price' => '—', 'regular' => '—', 'rating' => 'New', 'reviews' => '0 reviews', 'sku' => '—', 'availability' => '—', 'imageTone' => 'purple', 'tag' => 'No listing'],
        ]);
    }

    private function authorizeMarketplaceUser(Request $request): void
    {
        abort_unless(
            app(PermissionService::class)->allowsForAction($request->user(), __METHOD__),
            403,
            'The marketplace is available only to authorized adult buyers.',
        );
    }

    private function catalogueQuery(?School $school = null): Builder
    {
        $query = VendorProduct::query()
            ->where('status', 'active')
            ->whereIn('approval_status', ['active', 'approved'])
            ->where('stock_quantity', '>', 0)
            ->where('is_school_eligible', true)
            ->whereHas('vendor', fn (Builder $query): Builder => $query->where('status', 'active'));

        if (! $school?->exists) {
            return $query;
        }

        $query->with(['schoolMappings' => function (HasMany $query) use ($school): void {
            $query->where('school_id', $school->getKey())->where('status', 'active');
        }]);

        return $query->where(function (Builder $query) use ($school): void {
            $query->whereDoesntHave('schoolMappings')
                ->orWhereHas('schoolMappings', function (Builder $query) use ($school): void {
                    $query->where('school_id', $school->getKey())
                        ->where('status', 'active')
                        ->whereHas('vendor.schoolAssignments', fn (Builder $query): Builder => $query->where('school_id', $school->getKey())->where('status', 'active'));
                });
        });
    }

    private function cartSessionKey(): string
    {
        return 'marketplace_cart.'.(app(TenantContext::class)->id() ?? 'public');
    }

    private function priceMinor(VendorProduct $product): int
    {
        $mapping = $product->relationLoaded('schoolMappings') ? $product->schoolMappings->firstWhere('status', 'active') : null;

        return Money::toMinor($mapping?->price ?? $product->price);
    }

    private function productCard(VendorProduct $product): array
    {
        $school = $this->workspace->current();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category,
            'vendor_id' => $product->vendor_id,
            'vendor' => $product->vendor->business_name,
            'price' => CurrencySymbol::forSchool($school).number_format((float) Money::fromMinor($this->priceMinor($product)), 2),
            'regular' => '',
            'rating' => 'New',
            'reviews' => '0',
            'sku' => $product->sku,
            'availability' => $product->stock_quantity.' in stock',
            'imageTone' => 'purple',
            'tag' => 'School-ready',
            'detail' => $product->vendor->business_name.' · '.$product->sku,
        ];
    }

    private function storefront(Collection $productModels, array $products): array
    {
        $vendor = $productModels->first()?->vendor;
        $name = $vendor?->business_name ?: 'Vendor storefronts';

        return [
            'id' => $vendor?->getKey(),
            'name' => $name,
            'initials' => str($name)->explode(' ')->map(fn (string $part): string => str($part)->substr(0, 1))->take(2)->implode('') ?: 'VS',
            'rating' => 'New',
            'reviews' => '0',
            'products' => (string) count($products),
            'schools' => '0',
            'response' => '—',
            'description' => $vendor ? 'Products from this active marketplace vendor.' : 'Products from active marketplace vendors.',
        ];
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

    private function stats(School $school, ?School $catalogueSchool = null): array
    {
        $products = $this->catalogueQuery($catalogueSchool)->count();
        $vendors = $catalogueSchool?->exists
            ? Vendor::query()->where('status', 'active')->whereHas('schoolAssignments', fn (Builder $query): Builder => $query->where('school_id', $catalogueSchool->getKey())->where('status', 'active'))->count()
            : Vendor::query()->where('status', 'active')->count();
        $orders = $school->exists
            ? Order::query()->where('school_id', $school->id)->whereIn('status', ['new', 'processing', 'shipped'])->count()
            : 0;

        return [
            ['value' => (string) $products, 'label' => 'School-ready products', 'hint' => 'Available vendor listings', 'tone' => 'purple'],
            ['value' => (string) $vendors, 'label' => 'Active vendors', 'hint' => 'Approved marketplace accounts', 'tone' => 'blue'],
            ['value' => (string) ($school->branches_count ?? 0), 'label' => 'Delivery branches', 'hint' => 'Current school workspace', 'tone' => 'green'],
            ['value' => (string) $orders, 'label' => 'Orders in progress', 'hint' => 'Current school orders', 'tone' => 'orange'],
        ];
    }
}
