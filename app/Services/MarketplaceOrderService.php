<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CommissionRule;
use App\Models\Inventory;
use App\Models\MarketplaceCommission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\SettlementItem;
use App\Models\Shipment;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Models\VendorSettlement;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MarketplaceOrderService
{
    /**
     * @return Collection<int, VendorProduct>
     */
    public function availableProducts(School $school, int $limit = 12): Collection
    {
        if (! $school->exists) {
            return collect();
        }

        return VendorProduct::query()
            ->where('status', 'active')
            ->whereIn('approval_status', ['active', 'approved'])
            ->where('stock_quantity', '>', 0)
            ->where('is_school_eligible', true)
            ->whereHas('vendor', fn (Builder $query): Builder => $query->where('status', 'active'))
            ->with([
                'vendor',
                'schoolMappings' => fn ($query) => $query->where('school_id', $school->getKey())->where('status', 'active'),
            ])
            ->where(function (Builder $query) use ($school): void {
                $query->whereDoesntHave('schoolMappings')
                    ->orWhereHas('schoolMappings', function (Builder $mappingQuery) use ($school): void {
                        $mappingQuery->where('school_id', $school->getKey())
                            ->where('status', 'active')
                            ->whereHas('vendor.schoolAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery
                                ->where('school_id', $school->getKey())
                                ->where('status', 'active'));
                    });
            })
            ->orderBy('name')
            ->limit(max(1, $limit))
            ->get();
    }

    public function priceMinorForSchool(VendorProduct $product, School $school): int
    {
        $mapping = $product->relationLoaded('schoolMappings')
            ? $product->schoolMappings->firstWhere('status', 'active')
            : $product->schoolMappings()->where('school_id', $school->getKey())->where('status', 'active')->first();

        return Money::toMinor($mapping?->price ?? $product->price);
    }

    public function cart(User $buyer, School $school): Cart
    {
        return Cart::query()->firstOrCreate([
            'school_id' => $school->getKey(),
            'buyer_user_id' => $buyer->getKey(),
            'status' => 'active',
        ], [
            'tenant_id' => $school->tenant_id,
            'currency' => strtoupper((string) ($school->currency ?: 'INR')),
        ]);
    }

    public function addToCart(User $buyer, School $school, VendorProduct $product, int $quantity, ?ProductVariant $variant = null): CartItem
    {
        abort_unless($quantity > 0 && $quantity <= 100, 422, 'Quantity must be between 1 and 100.');
        abort_unless($product->vendor?->status === 'active' && $product->status === 'active' && $product->approval_status !== 'rejected', 422, 'This product is not available.');
        if ($variant) {
            abort_unless($variant->vendor_product_id === $product->getKey() && $variant->is_active, 422, 'This product variant is not available.');
        }

        $cart = $this->cart($buyer, $school);
        $unitPriceMinor = $this->unitPriceMinor($product, $school, $variant);
        $item = $cart->items()->firstOrNew([
            'vendor_product_id' => $product->getKey(),
            'product_variant_id' => $variant?->getKey(),
        ]);
        $item->fill([
            'vendor_id' => $product->vendor_id,
            'quantity' => (int) ($item->quantity ?? 0) + $quantity,
            'unit_price_minor' => $unitPriceMinor,
        ]);
        abort_if($item->quantity > 100, 422, 'A cart line cannot exceed 100 units.');
        $item->save();

        return $item->load(['product.vendor', 'variant']);
    }

    public function updateCartItem(User $buyer, School $school, int $itemId, int $quantity): CartItem|false
    {
        $cart = $this->cart($buyer, $school);
        $item = $cart->items()->findOrFail($itemId);
        if ($quantity < 1) {
            $item->delete();

            return false;
        }
        abort_if($quantity > 100, 422, 'A cart line cannot exceed 100 units.');
        $item->update(['quantity' => $quantity]);

        return $item->refresh();
    }

    public function checkout(User $buyer, School $school, string $deliveryAddress, string $paymentMethod, ?string $idempotencyKey = null): Order
    {
        $idempotencyKey = filled($idempotencyKey) ? trim($idempotencyKey) : null;
        if ($idempotencyKey) {
            $existing = $this->existingIdempotentOrder($buyer, $school, $idempotencyKey);
            if ($existing) {
                return $this->loadOrder($existing);
            }
        }

        try {
            return DB::transaction(function () use ($buyer, $school, $deliveryAddress, $paymentMethod, $idempotencyKey): Order {
                if ($idempotencyKey) {
                    $existing = $this->existingIdempotentOrder($buyer, $school, $idempotencyKey);
                    if ($existing) {
                        return $this->loadOrder($existing);
                    }
                }

                $cart = $this->cart($buyer, $school)->load(['items.product.vendor', 'items.variant']);
                $cart = Cart::query()->whereKey($cart->getKey())->lockForUpdate()->firstOrFail();
                $items = CartItem::query()->where('cart_id', $cart->getKey())->with(['product.vendor', 'variant'])->lockForUpdate()->get();
                abort_if($items->isEmpty(), 422, 'Your cart is empty.');

                $grouped = [];
                $subtotalMinor = 0;
                foreach ($items as $item) {
                    $product = VendorProduct::query()->with('vendor')->lockForUpdate()->find($item->vendor_product_id);
                    abort_unless($product && $product->status === 'active' && $product->approval_status !== 'rejected' && $product->vendor?->status === 'active', 422, 'A product in your cart is no longer available.');
                    $available = $this->availableStock($product, $item->product_variant_id);
                    abort_if($item->quantity > $available, 422, "Only {$available} units remain for {$product->name}.");
                    $lineTotalMinor = $item->unit_price_minor * $item->quantity;
                    $subtotalMinor += $lineTotalMinor;
                    $grouped[$product->vendor_id][] = compact('item', 'product', 'lineTotalMinor');
                }

                $order = Order::query()->create([
                    'tenant_id' => $school->tenant_id,
                    'school_id' => $school->getKey(),
                    'buyer_user_id' => $buyer->getKey(),
                    'cart_id' => $cart->getKey(),
                    'order_number' => $this->uniqueNumber('ORD'),
                    'status' => 'new',
                    'payment_status' => 'pending',
                    'currency' => $cart->currency,
                    'subtotal_minor' => $subtotalMinor,
                    'discount_minor' => 0,
                    'shipping_minor' => 0,
                    'total_minor' => $subtotalMinor,
                    'delivery_address' => $deliveryAddress,
                    'payment_method' => $paymentMethod,
                    'payment_reference' => null,
                    'idempotency_key' => $idempotencyKey,
                ]);

                foreach ($grouped as $vendorId => $vendorLines) {
                    $vendorSubtotal = array_sum(array_column($vendorLines, 'lineTotalMinor'));
                    $vendorOrder = $order->vendorOrders()->create([
                        'vendor_id' => $vendorId,
                        'sub_order_number' => $this->uniqueNumber('VORD'),
                        'status' => 'new',
                        'subtotal_minor' => $vendorSubtotal,
                        'commission_minor' => 0,
                        'vendor_total_minor' => $vendorSubtotal,
                    ]);
                    $vendorCommission = 0;

                    foreach ($vendorLines as $line) {
                        $item = $line['item'];
                        $product = $line['product'];
                        $orderItem = $vendorOrder->items()->create([
                            'vendor_id' => $vendorId,
                            'vendor_product_id' => $product->getKey(),
                            'product_variant_id' => $item->product_variant_id,
                            'quantity' => $item->quantity,
                            'unit_price_minor' => $item->unit_price_minor,
                            'total_minor' => $line['lineTotalMinor'],
                            'status' => 'new',
                        ]);
                        $rate = $this->commissionRate($product);
                        $commissionMinor = Money::percentage($line['lineTotalMinor'], $rate);
                        $vendorCommission += $commissionMinor;
                        MarketplaceCommission::query()->create([
                            'order_id' => $order->getKey(),
                            'vendor_order_id' => $vendorOrder->getKey(),
                            'order_item_id' => $orderItem->getKey(),
                            'vendor_id' => $vendorId,
                            'rate' => $rate,
                            'gross_minor' => $line['lineTotalMinor'],
                            'commission_minor' => $commissionMinor,
                            'vendor_net_minor' => $line['lineTotalMinor'] - $commissionMinor,
                            'status' => 'pending',
                        ]);
                        $this->reserveStock($order, $cart, $vendorOrder, $orderItem, $product, $item->product_variant_id, $item->quantity);
                    }

                    $vendorOrder->update([
                        'commission_minor' => $vendorCommission,
                        'vendor_total_minor' => $vendorSubtotal - $vendorCommission,
                    ]);
                }

                $cart->update(['status' => 'converted']);
                $cart->items()->delete();

                return $this->loadOrder($order);
            });
        } catch (QueryException $exception) {
            if ($idempotencyKey && $exception->getCode() === '23000') {
                $existing = $this->existingIdempotentOrder($buyer, $school, $idempotencyKey);
                if ($existing) {
                    return $this->loadOrder($existing);
                }
            }

            throw $exception;
        }
    }

    public function updateVendorOrder(Vendor $vendor, VendorOrder $vendorOrder, string $status, ?string $carrier = null, ?string $trackingNumber = null): VendorOrder
    {
        abort_unless((int) $vendorOrder->vendor_id === (int) $vendor->getKey(), 404);
        $allowed = [
            'new' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
        ];
        abort_unless(in_array($status, $allowed[$vendorOrder->status] ?? [], true), 422, 'This fulfillment transition is not allowed.');

        return DB::transaction(function () use ($vendorOrder, $status, $carrier, $trackingNumber): VendorOrder {
            $vendorOrder = VendorOrder::query()->whereKey($vendorOrder->getKey())->with('items')->lockForUpdate()->firstOrFail();
            if ($status === 'cancelled') {
                $this->releaseOrderReservations($vendorOrder);
            }
            $vendorOrder->update(['status' => $status, 'fulfilled_at' => $status === 'delivered' ? now() : $vendorOrder->fulfilled_at]);
            $vendorOrder->items()->update(['status' => $status]);
            if ($status === 'shipped' || $carrier !== null || $trackingNumber !== null) {
                Shipment::query()->updateOrCreate(['vendor_order_id' => $vendorOrder->getKey()], [
                    'carrier' => $carrier,
                    'tracking_number' => $trackingNumber,
                    'status' => $status === 'shipped' ? 'shipped' : 'pending',
                    'shipped_at' => $status === 'shipped' ? now() : null,
                ]);
            }
            $this->syncOrderStatus($vendorOrder->order_id);

            return $vendorOrder->refresh()->load(['items.product', 'shipments']);
        });
    }

    public function requestReturn(User $buyer, OrderItem $item, int $quantity, string $reason): OrderReturn
    {
        $vendorOrder = $item->vendorOrder()->with('order')->firstOrFail();
        abort_unless((int) $vendorOrder->order->buyer_user_id === (int) $buyer->getKey(), 404);
        abort_unless(in_array($vendorOrder->status, ['shipped', 'delivered'], true), 422, 'This item is not eligible for return yet.');
        $requested = (int) $item->returns()->whereIn('status', ['pending', 'approved'])->sum('quantity');
        abort_unless($quantity > 0 && $requested + $quantity <= $item->quantity, 422, 'Return quantity exceeds the remaining eligible quantity.');

        return OrderReturn::query()->create([
            'order_id' => $vendorOrder->order_id,
            'vendor_order_id' => $vendorOrder->getKey(),
            'order_item_id' => $item->getKey(),
            'requested_by' => $buyer->getKey(),
            'quantity' => $quantity,
            'reason' => $reason,
            'status' => 'pending',
        ]);
    }

    public function reviewReturn(Vendor $vendor, OrderReturn $return, string $decision, ?string $note, User $reviewer): OrderReturn
    {
        abort_unless((int) $return->vendorOrder()->value('vendor_id') === (int) $vendor->getKey(), 404);
        abort_unless($return->status === 'pending', 422, 'This return has already been reviewed.');
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        $return->update(['status' => $decision, 'decision_note' => $note, 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now()]);

        if ($decision === 'approved') {
            $return->item()->update(['status' => 'return_approved']);
        }

        return $return->refresh()->load(['item.product', 'vendorOrder']);
    }

    public function settleVendor(Vendor $vendor, CarbonImmutable $from, CarbonImmutable $to, User $actor): VendorSettlement
    {
        return DB::transaction(function () use ($vendor, $from, $to): VendorSettlement {
            $commissions = MarketplaceCommission::query()->where('vendor_id', $vendor->getKey())->where('status', 'pending')->whereHas('vendorOrder', fn ($query) => $query->where('status', 'delivered'))->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->lockForUpdate()->get();
            abort_if($commissions->isEmpty(), 422, 'There are no delivered commissions to settle for this period.');
            $gross = (int) $commissions->sum('gross_minor');
            $commission = (int) $commissions->sum('commission_minor');
            $settlement = VendorSettlement::query()->create([
                'vendor_id' => $vendor->getKey(),
                'settlement_number' => $this->uniqueNumber('SET'),
                'period_starts_on' => $from->toDateString(),
                'period_ends_on' => $to->toDateString(),
                'gross_minor' => $gross,
                'commission_minor' => $commission,
                'net_minor' => $gross - $commission,
                'status' => 'approved',
            ]);
            foreach ($commissions as $entry) {
                SettlementItem::query()->create(['vendor_settlement_id' => $settlement->getKey(), 'commission_id' => $entry->getKey(), 'amount_minor' => $entry->vendor_net_minor]);
                $entry->update(['status' => 'settled']);
            }

            return $settlement->load('items.commission');
        });
    }

    public function releaseExpiredReservations(): int
    {
        return DB::transaction(function (): int {
            $reservations = StockReservation::query()->where('status', 'active')->where('expires_at', '<', now())->lockForUpdate()->get();
            foreach ($reservations as $reservation) {
                $inventory = Inventory::query()->lockForUpdate()->find($reservation->inventory_id);
                if ($inventory) {
                    $inventory->decrement('quantity_reserved', min($reservation->quantity, $inventory->quantity_reserved));
                    $inventory->product()->first()?->increment('stock_quantity', (int) $reservation->quantity);
                }
                $reservation->update(['status' => 'released']);
            }

            return $reservations->count();
        });
    }

    private function reserveStock(Order $order, Cart $cart, VendorOrder $vendorOrder, OrderItem $orderItem, VendorProduct $product, ?int $variantId, int $quantity): void
    {
        $inventory = Inventory::query()->firstOrCreate([
            'vendor_product_id' => $product->getKey(),
            'product_variant_id' => $variantId,
            'warehouse_code' => 'default',
        ], [
            'vendor_id' => $product->vendor_id,
            'quantity_on_hand' => $product->stock_quantity,
            'quantity_reserved' => 0,
            'reorder_level' => $product->low_stock_threshold,
        ]);
        $inventory = Inventory::query()->lockForUpdate()->findOrFail($inventory->getKey());
        abort_if($inventory->quantity_on_hand - $inventory->quantity_reserved < $quantity, 422, "Only {$product->stock_quantity} units remain for {$product->name}.");
        $inventory->increment('quantity_reserved', $quantity);
        $product->decrement('stock_quantity', $quantity);
        StockReservation::query()->create([
            'inventory_id' => $inventory->getKey(),
            'cart_id' => $cart->getKey(),
            'order_id' => $order->getKey(),
            'vendor_order_id' => $vendorOrder->getKey(),
            'order_item_id' => $orderItem->getKey(),
            'reservation_key' => 'order:'.$order->getKey(),
            'quantity' => $quantity,
            'status' => 'active',
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    private function releaseOrderReservations(VendorOrder $vendorOrder): void
    {
        $reservations = StockReservation::query()->where('vendor_order_id', $vendorOrder->getKey())->where('status', 'active')->lockForUpdate()->get();
        if ($reservations->isEmpty() && VendorOrder::query()->where('order_id', $vendorOrder->order_id)->count() === 1) {
            $reservations = StockReservation::query()->where('order_id', $vendorOrder->order_id)->where('status', 'active')->lockForUpdate()->get();
        }
        foreach ($reservations as $reservation) {
            $inventory = Inventory::query()->lockForUpdate()->find($reservation->inventory_id);
            if ($inventory) {
                $inventory->decrement('quantity_reserved', min($reservation->quantity, $inventory->quantity_reserved));
                $inventory->product()->first()?->increment('stock_quantity', (int) $reservation->quantity);
            }
            $reservation->update(['status' => 'released']);
        }
    }

    private function availableStock(VendorProduct $product, ?int $variantId): int
    {
        $inventory = Inventory::query()->where('vendor_product_id', $product->getKey())->where('product_variant_id', $variantId)->where('warehouse_code', 'default')->first();

        return $inventory ? max(0, $inventory->quantity_on_hand - $inventory->quantity_reserved) : (int) $product->stock_quantity;
    }

    private function unitPriceMinor(VendorProduct $product, School $school, ?ProductVariant $variant): int
    {
        $mappingPrice = $product->schoolMappings()->where('school_id', $school->getKey())->where('status', 'active')->value('price');
        $price = $variant?->price ?? $mappingPrice ?? $product->price;

        return Money::toMinor($price);
    }

    private function commissionRate(VendorProduct $product): float
    {
        $rule = CommissionRule::query()->where('status', 'active')->where(function ($query) use ($product): void {
            $query->whereNull('vendor_id')->orWhere('vendor_id', $product->vendor_id);
        })->where(function ($query) use ($product): void {
            $query->whereNull('category')->orWhere('category', $product->category);
        })->where(function ($query): void {
            $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
        })->where(function ($query): void {
            $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
        })->get()->sort(function (CommissionRule $left, CommissionRule $right): int {
            $leftVendorPriority = $left->vendor_id === null ? 1 : 0;
            $rightVendorPriority = $right->vendor_id === null ? 1 : 0;
            if ($leftVendorPriority !== $rightVendorPriority) {
                return $leftVendorPriority <=> $rightVendorPriority;
            }

            return (int) $left->priority <=> (int) $right->priority;
        })->first();

        return (float) ($rule?->rate ?? $product->vendor?->commission_rate ?? 0);
    }

    private function syncOrderStatus(int $orderId): void
    {
        $statuses = VendorOrder::query()->where('order_id', $orderId)->pluck('status');
        $status = $statuses->every(fn (string $value): bool => $value === 'cancelled')
            ? 'cancelled'
            : ($statuses->every(fn (string $value): bool => in_array($value, ['delivered', 'cancelled'], true)) ? 'delivered' : ($statuses->contains('shipped') ? 'shipped' : ($statuses->contains('processing') ? 'processing' : 'new')));
        Order::withoutGlobalScope(TenantScope::class)->whereKey($orderId)->update(['status' => $status]);
    }

    private function uniqueNumber(string $prefix): string
    {
        return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8));
    }

    private function existingIdempotentOrder(User $buyer, School $school, string $idempotencyKey): ?Order
    {
        return Order::query()
            ->where('tenant_id', $school->tenant_id)
            ->where('school_id', $school->getKey())
            ->where('buyer_user_id', $buyer->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    private function loadOrder(Order $order): Order
    {
        return $order->load(['vendorOrders.vendor', 'vendorOrders.items.product', 'vendorOrders.shipments']);
    }
}
