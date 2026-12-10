<?php

namespace App\Http\Controllers;

use App\Models\InventoryAdjustment;
use App\Models\MarketplaceOrder;
use App\Models\School;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Support\MarketplaceNavigation;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceNavigation $navigation, private readonly SchoolWorkspace $workspace) {}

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
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $product = $this->catalogueQuery($request->user()?->school)->whereKey($data['product_id'])->firstOrFail();
        $quantity = ($request->session()->get('marketplace_cart.'.$product->id, 0)) + ($data['quantity'] ?? 1);
        abort_if($quantity > $product->stock_quantity, 422, 'The requested quantity exceeds available stock.');
        $request->session()->put('marketplace_cart.'.$product->id, $quantity);

        return redirect()->route('marketplace.screen', ['screen' => 'cart'])->with('status', 'Product added to your cart.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->school_id, 403, 'Sign in with a school account to place an order.');
        $data = $request->validate([
            'delivery_address' => ['required', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:invoice,bank_transfer'],
        ]);
        $cart = $request->session()->get('marketplace_cart', []);
        abort_if(empty($cart), 422, 'Your cart is empty.');

        $order = DB::transaction(function () use ($cart, $data, $user): MarketplaceOrder {
            $products = $this->catalogueQuery($user->school)
                ->whereIn('vendor_products.id', array_keys($cart))
                ->with('vendor')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            abort_unless($products->count() === count($cart), 422, 'One or more products are no longer available.');

            $subtotalMinor = 0;
            $lines = [];
            foreach ($cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                abort_unless($product && $product->status === 'active' && $product->vendor->status === 'active', 422, 'A product in your cart is no longer available.');
                abort_if((int) $quantity < 1 || (int) $quantity > $product->stock_quantity, 422, 'A product in your cart no longer has enough stock.');
                $unitPriceMinor = $this->priceMinor($product);
                $grossMinor = $unitPriceMinor * (int) $quantity;
                $commissionMinor = Money::percentage($grossMinor, $product->vendor->commission_rate);
                $lines[] = [
                    'product' => $product,
                    'quantity' => (int) $quantity,
                    'unitPriceMinor' => $unitPriceMinor,
                    'grossMinor' => $grossMinor,
                    'commissionMinor' => $commissionMinor,
                ];
                $subtotalMinor += $grossMinor;
            }

            $order = MarketplaceOrder::query()->create([
                'school_id' => $user->school_id,
                'buyer_user_id' => $user->id,
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'status' => 'new',
                'subtotal' => Money::fromMinor($subtotalMinor),
                'total' => Money::fromMinor($subtotalMinor),
                'delivery_address' => $data['delivery_address'],
                'payment_method' => $data['payment_method'],
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $product->decrement('stock_quantity', $line['quantity']);
                $order->items()->create([
                    'vendor_id' => $product->vendor_id,
                    'vendor_product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => Money::fromMinor($line['unitPriceMinor']),
                    'commission_amount' => Money::fromMinor($line['commissionMinor']),
                    'vendor_amount' => Money::fromMinor($line['grossMinor'] - $line['commissionMinor']),
                    'status' => 'new',
                ]);
                InventoryAdjustment::query()->create([
                    'vendor_id' => $product->vendor_id,
                    'vendor_product_id' => $product->id,
                    'user_id' => $user->id,
                    'quantity_change' => -$line['quantity'],
                    'quantity_before' => $product->stock_quantity + $line['quantity'],
                    'quantity_after' => $product->stock_quantity,
                    'reason' => 'Marketplace order '.$order->order_number,
                ]);
            }

            return $order;
        });

        $request->session()->forget('marketplace_cart');

        return redirect()->route('marketplace.screen', ['screen' => 'payment-confirmation'])->with('order_number', $order->order_number);
    }

    private function render(Request $request, string $screen): View
    {
        $screens = $this->catalog();
        abort_unless(isset($screens[$screen]), 404);

        $school = $this->workspace->current();

        $cart = $request->session()->get('marketplace_cart', []);
        $catalogueScreens = ['home', 'catalogue', 'categories', 'products', 'product-details', 'vendor-storefront'];
        $catalogueSchool = $request->user()?->school;
        $query = $this->catalogueQuery($catalogueSchool)->with('vendor')->orderBy('name');

        if ($screen === 'home') {
            $query->limit(12);
        } elseif (! in_array($screen, $catalogueScreens, true)) {
            $cartProductIds = array_map('intval', array_keys($cart));
            $query = empty($cartProductIds) ? $query->whereKey([]) : $query->whereKey($cartProductIds);
        } elseif ($screen === 'product-details') {
            $query->limit(1);
        }

        $productModels = $query->get();
        $products = $productModels->map(fn (VendorProduct $product): array => $this->productCard($product))->all();
        $cartItems = $productModels->whereIn('id', array_map('intval', array_keys($cart)))->map(fn (VendorProduct $product): array => [
            'product' => $this->productCard($product),
            'quantity' => (int) $cart[$product->id],
            'lineTotal' => '₹'.number_format((float) Money::fromMinor($this->priceMinor($product) * (int) $cart[$product->id]), 2),
            'lineTotalMinor' => $this->priceMinor($product) * (int) $cart[$product->id],
        ])->values()->all();
        $categories = $productModels->groupBy('category')->map(fn ($items, $category): array => ['name' => $category, 'description' => 'School-ready products', 'count' => $items->count(), 'tone' => 'purple', 'icon' => 'store'])->values()->all();
        $orders = $request->user()?->school_id
            ? MarketplaceOrder::query()->where('school_id', $request->user()->school_id)->where('buyer_user_id', $request->user()->id)->latest()->get()->map(fn (MarketplaceOrder $order): array => ['number' => $order->order_number, 'status' => ucfirst($order->status), 'amount' => '₹'.number_format((float) $order->total, 2)])->all()
            : [];

        return view('marketplace.index', [
            'screen' => $screen,
            'screenConfig' => $screens[$screen],
            'navigationGroups' => $this->navigation->groups(),
            'school' => $school,
            'products' => $products,
            'categories' => $categories,
            'storeCategories' => $categories,
            'featuredProducts' => $products,
            'orders' => $orders,
            'cartItems' => $cartItems,
            'cartTotal' => Money::fromMinor(collect($cartItems)->sum(fn (array $item): int => $item['lineTotalMinor'])),
            'vendor' => ['name' => 'Vendor storefronts', 'initials' => 'VS', 'rating' => 'New', 'reviews' => '0', 'products' => (string) count($products), 'schools' => '0', 'response' => '—', 'description' => 'Products from active marketplace vendors.'],
            'stats' => $this->stats($school, $catalogueSchool),
            'activeProduct' => $products[0] ?? ['name' => 'No product selected', 'category' => '—', 'vendor' => '—', 'price' => '—', 'regular' => '—', 'rating' => 'New', 'reviews' => '0 reviews', 'sku' => '—', 'availability' => '—', 'imageTone' => 'purple', 'tag' => 'No listing'],
        ]);
    }

    private function catalogueQuery(?School $school = null): Builder
    {
        $query = VendorProduct::query()
            ->where('status', 'active')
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

    private function priceMinor(VendorProduct $product): int
    {
        $mapping = $product->relationLoaded('schoolMappings') ? $product->schoolMappings->firstWhere('status', 'active') : null;

        return Money::toMinor($mapping?->price ?? $product->price);
    }

    private function productCard(VendorProduct $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category,
            'vendor' => $product->vendor->business_name,
            'price' => '₹'.number_format((float) Money::fromMinor($this->priceMinor($product)), 2),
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
            ? MarketplaceOrder::query()->where('school_id', $school->id)->whereIn('status', ['new', 'processing', 'shipped'])->count()
            : 0;

        return [
            ['value' => (string) $products, 'label' => 'School-ready products', 'hint' => 'Available vendor listings', 'tone' => 'purple'],
            ['value' => (string) $vendors, 'label' => 'Active vendors', 'hint' => 'Approved marketplace accounts', 'tone' => 'blue'],
            ['value' => (string) ($school->branches_count ?? 0), 'label' => 'Delivery branches', 'hint' => 'Current school workspace', 'tone' => 'green'],
            ['value' => (string) $orders, 'label' => 'Orders in progress', 'hint' => 'Current school orders', 'tone' => 'orange'],
        ];
    }
}
