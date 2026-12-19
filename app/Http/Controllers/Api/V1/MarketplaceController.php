<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Services\MarketplaceOrderService;
use App\Services\PermissionService;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketplaceController extends Controller
{
    public function catalogue(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:120'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $query = $this->catalogueQuery($school)->with(['vendor:id,business_name,slug', 'variants', 'images'])->orderBy('name');
        if (! empty($data['search'])) {
            $query->where(fn (Builder $products) => $products->where('name', 'like', '%'.$data['search'].'%')->orWhere('sku', 'like', '%'.$data['search'].'%'));
        }
        if (! empty($data['category'])) {
            $query->where('category', $data['category']);
        }

        return response()->json($query->paginate($data['per_page'] ?? 24)->through(fn (VendorProduct $product): array => $this->productData($product, $school)));
    }

    public function cart(Request $request, TenantContext $context, MarketplaceOrderService $orders): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->cartData($orders->cart($request->user(), $school))]);
    }

    public function addToCart(Request $request, TenantContext $context, MarketplaceOrderService $orders): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['vendor_product_id' => ['required', 'integer'], 'product_variant_id' => ['nullable', 'integer'], 'quantity' => ['required', 'integer', 'min:1', 'max:100']]);
        $product = $this->catalogueQuery($school)->findOrFail($data['vendor_product_id']);
        $variant = isset($data['product_variant_id']) ? ProductVariant::query()->where('vendor_product_id', $product->getKey())->findOrFail($data['product_variant_id']) : null;

        return response()->json(['data' => $orders->addToCart($request->user(), $school, $product->load('vendor'), $data['quantity'], $variant)], 201);
    }

    public function updateCartItem(Request $request, int $item, TenantContext $context, MarketplaceOrderService $orders): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:0,100']]);
        $updated = $orders->updateCartItem($request->user(), $school, $item, $data['quantity']);

        return response()->json(['data' => $updated]);
    }

    public function checkout(Request $request, TenantContext $context, MarketplaceOrderService $orders): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['delivery_address' => ['required', 'string', 'max:2000'], 'payment_method' => ['required', Rule::in(['invoice', 'bank_transfer', 'online'])], 'idempotency_key' => ['nullable', 'string', 'max:120']]);
        $order = $orders->checkout($request->user(), $school, $data['delivery_address'], $data['payment_method'], $data['idempotency_key'] ?? null);

        return response()->json(['data' => $order], 201);
    }

    public function orders(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = Order::query()->where('school_id', $school->getKey())->with(['vendorOrders.vendor:id,business_name', 'vendorOrders.items.product:id,name,sku'])->latest();
        if (! in_array($request->user()->role, ['super_admin', 'school_admin', 'principal', 'accountant'], true)) {
            $query->where('buyer_user_id', $request->user()->getKey());
        }

        return response()->json($query->paginate(min($request->integer('per_page', 25), 100)));
    }

    public function requestReturn(Request $request, int $item, TenantContext $context, MarketplaceOrderService $orders): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:180']]);
        $orderItem = OrderItem::query()
            ->whereHas('vendorOrder.order', fn (Builder $query): Builder => $query->where('school_id', $school->getKey()))
            ->with(['vendorOrder.order'])
            ->findOrFail($item);

        return response()->json(['data' => $orders->requestReturn($request->user(), $orderItem, $data['quantity'], $data['reason'])], 201);
    }

    public function vendorProducts(Request $request): JsonResponse
    {
        $vendor = $this->vendor($request);

        return response()->json(['data' => $vendor->products()->with(['categoryRecord', 'variants', 'images'])->latest()->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function storeVendorProduct(Request $request): JsonResponse
    {
        $vendor = $this->vendor($request);
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:80', Rule::unique('vendor_products', 'sku')->where(fn ($query) => $query->where('vendor_id', $vendor->getKey()))],
            'name' => ['required', 'string', 'max:180'], 'category' => ['required', 'string', 'max:120'], 'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'description' => ['nullable', 'string', 'max:5000'], 'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'], 'cost' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:10000000'], 'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);
        abort_unless($vendor->status === 'active', 403, 'Vendor verification is required before listing products.');
        if (! empty($data['category_id'])) {
            abort_unless(ProductCategory::query()->whereKey($data['category_id'])->where(function (Builder $query) use ($vendor): void {
                $query->whereNull('vendor_id')->orWhere('vendor_id', $vendor->getKey());
            })->exists(), 422, 'The selected category is not available to this vendor.');
        }
        $product = $vendor->products()->create($data + ['cost' => $data['cost'] ?? 0, 'status' => 'pending', 'approval_status' => 'pending', 'is_school_eligible' => true]);
        Inventory::query()->create(['vendor_id' => $vendor->getKey(), 'vendor_product_id' => $product->getKey(), 'warehouse_code' => 'default', 'quantity_on_hand' => $product->stock_quantity, 'reorder_level' => $product->low_stock_threshold]);

        return response()->json(['data' => $product->load('categoryRecord')], 201);
    }

    public function updateVendorProduct(Request $request, int $product): JsonResponse
    {
        $vendor = $this->vendor($request);
        $product = $vendor->products()->findOrFail($product);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:180'], 'category' => ['sometimes', 'string', 'max:120'], 'description' => ['sometimes', 'nullable', 'string', 'max:5000'], 'price' => ['sometimes', 'numeric', 'min:0.01', 'max:99999999'], 'low_stock_threshold' => ['sometimes', 'integer', 'min:0', 'max:10000000']]);
        $product->update($data + ['approval_status' => 'pending', 'status' => 'pending']);

        return response()->json(['data' => $product->refresh()], 200);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $vendor = $this->vendor($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:1000']]);
        $category = ProductCategory::query()->create(['vendor_id' => $vendor->getKey(), 'name' => $data['name'], 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)), 'description' => $data['description'] ?? null, 'status' => 'active']);

        return response()->json(['data' => $category], 201);
    }

    public function storeVariant(Request $request, int $product): JsonResponse
    {
        $vendor = $this->vendor($request);
        $product = $vendor->products()->findOrFail($product);
        $data = $request->validate(['sku' => ['required', 'string', 'max:80'], 'name' => ['required', 'string', 'max:160'], 'attributes' => ['nullable', 'array'], 'price' => ['nullable', 'numeric', 'min:0.01'], 'cost' => ['nullable', 'numeric', 'min:0']]);
        $variant = $product->variants()->create($data + ['is_active' => true]);

        return response()->json(['data' => $variant], 201);
    }

    public function storeProductImage(Request $request, int $product): JsonResponse
    {
        $vendor = $this->vendor($request);
        $product = $vendor->products()->findOrFail($product);
        $data = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'], 'alt_text' => ['nullable', 'string', 'max:255'], 'is_primary' => ['sometimes', 'boolean']]);
        $path = $data['image']->store('vendor-products', 'local');
        if ($request->boolean('is_primary')) {
            $product->images()->update(['is_primary' => false]);
        }
        $image = $product->images()->create(['file_path' => $path, 'alt_text' => $data['alt_text'] ?? null, 'is_primary' => $request->boolean('is_primary'), 'sort_order' => $product->images()->count()]);

        return response()->json(['data' => $image], 201);
    }

    public function uploadVendorDocument(Request $request): JsonResponse
    {
        $vendor = $this->vendor($request);
        $data = $request->validate(['document_type' => ['required', 'string', 'max:60'], 'document_number' => ['nullable', 'string', 'max:120'], 'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240']]);
        $path = $data['document']->store('vendor-documents', 'local');
        $document = $vendor->documents()->create(['document_type' => $data['document_type'], 'document_number' => $data['document_number'] ?? null, 'file_path' => $path, 'original_name' => $data['document']->getClientOriginalName(), 'mime_type' => $data['document']->getMimeType(), 'file_size' => $data['document']->getSize(), 'status' => 'pending']);

        return response()->json(['data' => $document], 201);
    }

    public function vendorOrders(Request $request): JsonResponse
    {
        $vendor = $this->vendor($request);
        $query = VendorOrder::query()->where('vendor_id', $vendor->getKey())->with([
            'order' => fn (Builder $query): Builder => $query->withoutGlobalScope(TenantScope::class),
            'order.school' => fn (Builder $query): Builder => $query->withoutGlobalScope(TenantScope::class),
            'items.product:id,name,sku',
            'shipments',
        ])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json($query->paginate(min($request->integer('per_page', 25), 100)));
    }

    public function updateVendorOrder(Request $request, int $vendorOrder, MarketplaceOrderService $orders): JsonResponse
    {
        $vendor = $this->vendor($request);
        $data = $request->validate(['status' => ['required', Rule::in(['processing', 'shipped', 'delivered', 'cancelled'])], 'carrier' => ['nullable', 'string', 'max:100'], 'tracking_number' => ['nullable', 'string', 'max:180']]);
        $record = $vendor->vendorOrders()->findOrFail($vendorOrder);

        return response()->json(['data' => $orders->updateVendorOrder($vendor, $record, $data['status'], $data['carrier'] ?? null, $data['tracking_number'] ?? null)]);
    }

    public function reviewReturn(Request $request, int $return, MarketplaceOrderService $orders): JsonResponse
    {
        $vendor = $this->vendor($request);
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'note' => ['nullable', 'string', 'max:1000']]);
        $record = OrderReturn::query()
            ->whereHas('vendorOrder', fn (Builder $query): Builder => $query->where('vendor_id', $vendor->getKey()))
            ->findOrFail($return);

        return response()->json(['data' => $orders->reviewReturn($vendor, $record, $data['decision'], $data['note'] ?? null, $request->user())]);
    }

    public function createSettlement(Request $request, int $vendor, MarketplaceOrderService $orders): JsonResponse
    {
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);

        return response()->json(['data' => $orders->settleVendor(Vendor::query()->findOrFail($vendor), CarbonImmutable::parse($data['from']), CarbonImmutable::parse($data['to']), $request->user())], 201);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        $schoolId = $request->integer('school_id');
        abort_unless($schoolId > 0, 422, 'A school must be selected.');

        return $tenant->schools()->whereKey($schoolId)->firstOrFail();
    }

    private function vendor(Request $request): Vendor
    {
        $vendor = $request->attributes->get('vendor') ?: $request->user()->vendor;
        abort_unless($vendor instanceof Vendor, 403, 'Vendor workspace access is required.');

        return $vendor;
    }

    private function catalogueQuery(School $school): Builder
    {
        return VendorProduct::query()->where('status', 'active')->whereIn('approval_status', ['active', 'approved'])->where('stock_quantity', '>', 0)->where('is_school_eligible', true)->whereHas('vendor', fn (Builder $query): Builder => $query->where('status', 'active'))->where(function (Builder $query) use ($school): void {
            $query->whereDoesntHave('schoolMappings')->orWhereHas('schoolMappings', fn (Builder $mapping): Builder => $mapping->where('school_id', $school->getKey())->where('status', 'active')->whereHas('vendor.schoolAssignments', fn (Builder $assignment): Builder => $assignment->where('school_id', $school->getKey())->where('status', 'active')));
        });
    }

    private function cartData(Cart $cart): array
    {
        $cart->load(['items.product', 'items.vendor', 'items.variant']);
        $totalMinor = $cart->items->sum(fn ($item): int => $item->unit_price_minor * $item->quantity);

        return ['id' => $cart->getKey(), 'currency' => $cart->currency, 'items' => $cart->items->map(fn ($item): array => ['id' => $item->getKey(), 'vendor_id' => $item->vendor_id, 'vendor' => $item->vendor?->business_name, 'product_id' => $item->vendor_product_id, 'product' => $item->product?->name, 'variant' => $item->variant?->name, 'quantity' => $item->quantity, 'unit_price' => Money::fromMinor($item->unit_price_minor), 'total' => Money::fromMinor($item->unit_price_minor * $item->quantity)])->all(), 'total_minor' => $totalMinor, 'total' => Money::fromMinor((int) $totalMinor)];
    }

    private function productData(VendorProduct $product, School $school): array
    {
        return ['id' => $product->getKey(), 'name' => $product->name, 'sku' => $product->sku, 'category' => $product->category, 'description' => $product->description, 'vendor' => $product->vendor?->only(['id', 'business_name', 'slug']), 'price' => Money::fromMinor(Money::toMinor($product->price)), 'stock_quantity' => $product->stock_quantity, 'variants' => $product->variants->map(fn (ProductVariant $variant): array => ['id' => $variant->getKey(), 'sku' => $variant->sku, 'name' => $variant->name, 'attributes' => $variant->attributes, 'price' => $variant->price ? Money::fromMinor(Money::toMinor($variant->price)) : null])->all(), 'images' => $product->images->map(fn (ProductImage $image): array => ['id' => $image->getKey(), 'alt_text' => $image->alt_text, 'url' => Storage::disk('local')->url($image->file_path)])->all(), 'school_id' => $school->getKey()];
    }
}
