<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\School;
use App\Models\SchoolAsset;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array{name: string, description?: ?string, is_active?: bool}  $data
     */
    public function createCategory(School $school, array $data): InventoryCategory
    {
        $category = InventoryCategory::create([
            'school_id' => $school->getKey(),
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
        $this->audit->record($school, 'inventory.category.created', InventoryCategory::class, $category->getKey());

        return $category;
    }

    /**
     * @param  array{name?: string, location?: ?string, is_active?: bool}  $data
     */
    public function updateCategory(School $school, InventoryCategory $category, array $data): InventoryCategory
    {
        $this->assertSchool($school, $category);
        $category->update($data);
        $this->audit->record($school, 'inventory.category.updated', InventoryCategory::class, $category->getKey());

        return $category->refresh();
    }

    /**
     * @param  array{name: string, location?: ?string, is_active?: bool}  $data
     */
    public function createWarehouse(School $school, array $data): InventoryWarehouse
    {
        $warehouse = InventoryWarehouse::create([
            'school_id' => $school->getKey(),
            'name' => trim((string) $data['name']),
            'location' => $data['location'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
        $this->audit->record($school, 'inventory.warehouse.created', InventoryWarehouse::class, $warehouse->getKey());

        return $warehouse;
    }

    /**
     * @param  array{name?: string, location?: ?string, is_active?: bool}  $data
     */
    public function updateWarehouse(School $school, InventoryWarehouse $warehouse, array $data): InventoryWarehouse
    {
        $this->assertSchool($school, $warehouse);
        $warehouse->update($data);
        $this->audit->record($school, 'inventory.warehouse.updated', InventoryWarehouse::class, $warehouse->getKey());

        return $warehouse->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSupplier(School $school, array $data): Supplier
    {
        $supplier = Supplier::create([
            'school_id' => $school->getKey(),
            'name' => trim((string) $data['name']),
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? Supplier::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'inventory.supplier.created', Supplier::class, $supplier->getKey());

        return $supplier;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSupplier(School $school, Supplier $supplier, array $data): Supplier
    {
        $this->assertSchool($school, $supplier);
        $supplier->update($data);
        $this->audit->record($school, 'inventory.supplier.updated', Supplier::class, $supplier->getKey());

        return $supplier->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createItem(School $school, array $data): InventoryItem
    {
        $this->assertCategoryBelongs($school, $data['category_id'] ?? null);
        $this->assertWarehouseBelongs($school, $data['warehouse_id'] ?? null);
        $this->assertSupplierBelongs($school, $data['supplier_id'] ?? null);

        $item = InventoryItem::create([
            'school_id' => $school->getKey(),
            'category_id' => $data['category_id'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'sku' => trim((string) $data['sku']),
            'name' => trim((string) $data['name']),
            'unit' => $data['unit'] ?? 'pcs',
            'unit_cost' => round((float) ($data['unit_cost'] ?? 0), 2),
            'reorder_level' => (int) ($data['reorder_level'] ?? 0),
            'is_active' => $data['is_active'] ?? true,
            'description' => $data['description'] ?? null,
        ]);
        $this->audit->record($school, 'inventory.item.created', InventoryItem::class, $item->getKey(), ['sku' => $item->sku]);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(School $school, InventoryItem $item, array $data): InventoryItem
    {
        $this->assertSchool($school, $item);
        if (array_key_exists('category_id', $data)) {
            $this->assertCategoryBelongs($school, $data['category_id']);
        }
        if (array_key_exists('warehouse_id', $data)) {
            $this->assertWarehouseBelongs($school, $data['warehouse_id']);
        }
        if (array_key_exists('supplier_id', $data)) {
            $this->assertSupplierBelongs($school, $data['supplier_id']);
        }
        if (isset($data['unit_cost'])) {
            $data['unit_cost'] = round((float) $data['unit_cost'], 2);
        }
        $item->update($data);
        $this->audit->record($school, 'inventory.item.updated', InventoryItem::class, $item->getKey());

        return $item->refresh();
    }

    /**
     * Record a stock movement. `in`/`out` quantities are positive; an
     * `adjustment` quantity is signed. Stock out cannot exceed on-hand.
     *
     * @param  array{warehouse_id?: ?int, quantity: int, notes?: ?string, moved_at?: ?string}  $data
     */
    public function recordMovement(School $school, InventoryItem $item, string $type, array $data, ?User $performedBy = null): StockMovement
    {
        $this->assertSchool($school, $item);
        abort_unless($item->is_active, 422, 'Movements cannot be recorded for an inactive item.');
        abort_unless(in_array($type, StockMovement::TYPES, true), 422, 'Unknown movement type.');

        $warehouseId = $data['warehouse_id'] ?? $item->warehouse_id;
        $this->assertWarehouseBelongs($school, $warehouseId);

        $quantity = (int) $data['quantity'];
        if ($type === StockMovement::TYPE_ADJUSTMENT) {
            abort_if($quantity === 0, 422, 'Adjustment quantity cannot be zero.');
            $signed = $quantity;
        } else {
            abort_if($quantity <= 0, 422, 'Movement quantity must be greater than zero.');
            $signed = $type === StockMovement::TYPE_IN ? $quantity : -$quantity;
        }

        $onHand = $item->onHand($warehouseId !== null ? (int) $warehouseId : null);
        abort_if($onHand + $signed < 0, 422, 'Insufficient stock for this movement.');

        $movement = StockMovement::create([
            'school_id' => $school->getKey(),
            'inventory_item_id' => $item->getKey(),
            'warehouse_id' => $warehouseId,
            'performed_by' => $performedBy?->getKey(),
            'type' => $type,
            'quantity' => $signed,
            'notes' => $data['notes'] ?? null,
            'moved_at' => $data['moved_at'] ?? now()->toDateString(),
        ]);
        $this->audit->record($school, 'inventory.stock.movement', StockMovement::class, $movement->getKey(), [
            'item_id' => $item->getKey(), 'type' => $type, 'quantity' => $signed,
        ]);

        return $movement;
    }

    /**
     * @param  list<array{inventory_item_id: int, quantity: int, unit_cost?: mixed}>  $lines
     * @param  array<string, mixed>  $data
     */
    public function createPurchaseOrder(School $school, Supplier $supplier, array $lines, array $data, ?User $createdBy = null): PurchaseOrder
    {
        $this->assertSchool($school, $supplier);
        abort_unless($supplier->status === Supplier::STATUS_ACTIVE, 422, 'Purchase orders can only be placed with an active supplier.');
        abort_if($lines === [], 422, 'A purchase order needs at least one line.');

        return DB::transaction(function () use ($school, $supplier, $lines, $data, $createdBy): PurchaseOrder {
            $order = PurchaseOrder::create([
                'school_id' => $school->getKey(),
                'supplier_id' => $supplier->getKey(),
                'po_number' => $this->nextPoNumber($school),
                'status' => PurchaseOrder::STATUS_DRAFT,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_date' => $data['expected_date'] ?? null,
                'total_amount' => 0,
                'created_by' => $createdBy?->getKey(),
                'notes' => $data['notes'] ?? null,
            ]);

            $total = 0.0;
            $seen = [];
            foreach ($lines as $line) {
                $itemId = (int) $line['inventory_item_id'];
                abort_if(isset($seen[$itemId]), 422, 'Each item may appear only once per purchase order.');
                $seen[$itemId] = true;

                $item = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($itemId)->first();
                abort_unless($item, 422, 'A purchase order line references an item outside this school.');
                abort_if((int) $line['quantity'] <= 0, 422, 'Purchase order quantities must be greater than zero.');

                $unitCost = round((float) ($line['unit_cost'] ?? $item->unit_cost), 2);
                abort_if($unitCost < 0, 422, 'Unit cost cannot be negative.');

                PurchaseOrderItem::create([
                    'school_id' => $school->getKey(),
                    'purchase_order_id' => $order->getKey(),
                    'inventory_item_id' => $item->getKey(),
                    'quantity' => (int) $line['quantity'],
                    'quantity_received' => 0,
                    'unit_cost' => $unitCost,
                ]);
                $total += (int) $line['quantity'] * $unitCost;
            }

            $order->update(['total_amount' => round($total, 2)]);
            $this->audit->record($school, 'inventory.purchase_order.created', PurchaseOrder::class, $order->getKey(), ['po_number' => $order->po_number, 'total' => round($total, 2)]);

            return $order->refresh();
        });
    }

    public function approvePurchaseOrder(School $school, PurchaseOrder $order): PurchaseOrder
    {
        $this->assertSchool($school, $order);
        abort_unless($order->status === PurchaseOrder::STATUS_DRAFT, 422, 'Only a draft purchase order can be approved.');

        $order->update(['status' => PurchaseOrder::STATUS_APPROVED]);
        $this->audit->record($school, 'inventory.purchase_order.approved', PurchaseOrder::class, $order->getKey());

        return $order->refresh();
    }

    public function cancelPurchaseOrder(School $school, PurchaseOrder $order): PurchaseOrder
    {
        $this->assertSchool($school, $order);
        abort_if(in_array($order->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_CANCELLED], true), 422, 'A received or cancelled purchase order cannot be cancelled.');
        abort_if($order->receipts()->exists(), 422, 'A purchase order with receipts cannot be cancelled.');

        $order->update(['status' => PurchaseOrder::STATUS_CANCELLED]);
        $this->audit->record($school, 'inventory.purchase_order.cancelled', PurchaseOrder::class, $order->getKey());

        return $order->refresh();
    }

    /**
     * Receive goods against an approved order: creates the goods receipt,
     * bumps received quantities, posts `in` stock movements and advances
     * the order status to partially_received / received.
     *
     * @param  list<array{purchase_order_item_id: int, quantity: int, warehouse_id?: ?int}>  $lines
     * @param  array{received_at?: ?string, invoice_reference?: ?string, invoice_amount?: mixed, notes?: ?string}  $data
     */
    public function receiveGoods(School $school, PurchaseOrder $order, array $lines, array $data, ?User $receivedBy = null): GoodsReceipt
    {
        $this->assertSchool($school, $order);
        abort_unless(in_array($order->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true), 422, 'Goods can only be received against an approved purchase order.');
        abort_if($lines === [], 422, 'A goods receipt needs at least one line.');

        return DB::transaction(function () use ($school, $order, $lines, $data, $receivedBy): GoodsReceipt {
            $order->load('items');
            $snapshot = [];
            $resolved = [];

            foreach ($lines as $line) {
                $orderItem = $order->items->firstWhere('id', (int) $line['purchase_order_item_id']);
                abort_unless($orderItem, 422, 'A receipt line references an item outside this purchase order.');
                $quantity = (int) $line['quantity'];
                abort_if($quantity <= 0, 422, 'Received quantities must be greater than zero.');
                abort_if($quantity > $orderItem->pendingQuantity(), 422, 'Received quantity exceeds the pending quantity for this line.');

                $warehouseId = $line['warehouse_id'] ?? $orderItem->item?->warehouse_id;
                $this->assertWarehouseBelongs($school, $warehouseId);
                $resolved[] = [$orderItem, $quantity, $warehouseId];
                $snapshot[] = [
                    'purchase_order_item_id' => $orderItem->getKey(),
                    'inventory_item_id' => $orderItem->inventory_item_id,
                    'quantity' => $quantity,
                ];
            }

            $receipt = GoodsReceipt::create([
                'school_id' => $school->getKey(),
                'purchase_order_id' => $order->getKey(),
                'received_by' => $receivedBy?->getKey(),
                'received_at' => $data['received_at'] ?? now()->toDateString(),
                'invoice_reference' => $data['invoice_reference'] ?? null,
                'invoice_amount' => isset($data['invoice_amount']) ? round((float) $data['invoice_amount'], 2) : null,
                'lines' => $snapshot,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($resolved as [$orderItem, $quantity, $warehouseId]) {
                $orderItem->increment('quantity_received', $quantity);
                StockMovement::create([
                    'school_id' => $school->getKey(),
                    'inventory_item_id' => $orderItem->inventory_item_id,
                    'warehouse_id' => $warehouseId,
                    'purchase_order_id' => $order->getKey(),
                    'goods_receipt_id' => $receipt->getKey(),
                    'performed_by' => $receivedBy?->getKey(),
                    'type' => StockMovement::TYPE_IN,
                    'quantity' => $quantity,
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $receipt->getKey(),
                    'moved_at' => $receipt->received_at,
                ]);
            }

            $order->load('items');
            $order->update([
                'status' => $order->isFullyReceived() ? PurchaseOrder::STATUS_RECEIVED : PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ]);
            $this->audit->record($school, 'inventory.goods_receipt.recorded', GoodsReceipt::class, $receipt->getKey(), [
                'purchase_order_id' => $order->getKey(), 'status' => $order->status,
            ]);

            return $receipt;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAsset(School $school, array $data): SchoolAsset
    {
        $itemId = $data['inventory_item_id'] ?? null;
        if ($itemId !== null) {
            $item = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($itemId)->first();
            abort_unless($item, 422, 'The linked inventory item does not belong to this school.');
        }

        $asset = SchoolAsset::create([
            'school_id' => $school->getKey(),
            'inventory_item_id' => $itemId,
            'asset_tag' => trim((string) $data['asset_tag']),
            'name' => trim((string) $data['name']),
            'serial_number' => $data['serial_number'] ?? null,
            'status' => SchoolAsset::STATUS_AVAILABLE,
            'location' => $data['location'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? null,
            'purchase_cost' => isset($data['purchase_cost']) ? round((float) $data['purchase_cost'], 2) : null,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'inventory.asset.created', SchoolAsset::class, $asset->getKey(), ['asset_tag' => $asset->asset_tag]);

        return $asset;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAsset(School $school, SchoolAsset $asset, array $data): SchoolAsset
    {
        $this->assertSchool($school, $asset);
        if (isset($data['status'])) {
            $this->assertAssetStatusTransition($asset, $data['status']);
            if ($data['status'] !== SchoolAsset::STATUS_ASSIGNED) {
                unset($data['assigned_to_user_id'], $data['assigned_at']);
                $asset->assigned_to_user_id = null;
                $asset->assigned_at = null;
            }
        }
        if (isset($data['purchase_cost'])) {
            $data['purchase_cost'] = round((float) $data['purchase_cost'], 2);
        }
        $asset->update($data);
        $this->audit->record($school, 'inventory.asset.updated', SchoolAsset::class, $asset->getKey());

        return $asset->refresh();
    }

    public function assignAsset(School $school, SchoolAsset $asset, User $user): SchoolAsset
    {
        $this->assertSchool($school, $asset);
        abort_unless((int) $user->school_id === (int) $school->getKey(), 422, 'Assets can only be assigned to users in this school.');
        abort_unless($asset->status === SchoolAsset::STATUS_AVAILABLE, 422, 'Only an available asset can be assigned.');

        $asset->update([
            'status' => SchoolAsset::STATUS_ASSIGNED,
            'assigned_to_user_id' => $user->getKey(),
            'assigned_at' => now()->toDateString(),
        ]);
        $this->audit->record($school, 'inventory.asset.assigned', SchoolAsset::class, $asset->getKey(), ['user_id' => $user->getKey()]);

        return $asset->refresh();
    }

    public function releaseAsset(School $school, SchoolAsset $asset): SchoolAsset
    {
        $this->assertSchool($school, $asset);
        abort_unless($asset->status === SchoolAsset::STATUS_ASSIGNED, 422, 'Only an assigned asset can be released.');

        $asset->update([
            'status' => SchoolAsset::STATUS_AVAILABLE,
            'assigned_to_user_id' => null,
            'assigned_at' => null,
        ]);
        $this->audit->record($school, 'inventory.asset.released', SchoolAsset::class, $asset->getKey());

        return $asset->refresh();
    }

    public function onHand(InventoryItem $item, ?int $warehouseId = null): int
    {
        return $item->onHand($warehouseId);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        $items = InventoryItem::query()->where('school_id', $school->getKey())->where('is_active', true)->get();
        $outstanding = PurchaseOrder::query()->where('school_id', $school->getKey())
            ->whereIn('status', [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])->count();

        return [
            'items_active' => $items->count(),
            'low_stock_items' => $items->filter(fn (InventoryItem $item): bool => $item->isLowStock())->count(),
            'stock_value' => round($items->sum(fn (InventoryItem $item): float => $item->stockValue()), 2),
            'movements_total' => StockMovement::query()->where('school_id', $school->getKey())->count(),
            'suppliers_active' => Supplier::query()->where('school_id', $school->getKey())->where('status', Supplier::STATUS_ACTIVE)->count(),
            'purchase_orders_outstanding' => $outstanding,
            'assets_available' => SchoolAsset::query()->where('school_id', $school->getKey())->where('status', SchoolAsset::STATUS_AVAILABLE)->count(),
            'assets_assigned' => SchoolAsset::query()->where('school_id', $school->getKey())->where('status', SchoolAsset::STATUS_ASSIGNED)->count(),
        ];
    }

    private function nextPoNumber(School $school): string
    {
        $prefix = 'PO-'.now()->format('Y').'-';
        $count = PurchaseOrder::query()->where('school_id', $school->getKey())->where('po_number', 'like', $prefix.'%')->count();
        $number = $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
        while (PurchaseOrder::query()->where('school_id', $school->getKey())->where('po_number', $number)->exists()) {
            $count++;
            $number = $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
        }

        return $number;
    }

    private function assertAssetStatusTransition(SchoolAsset $asset, string $to): void
    {
        abort_unless(in_array($to, SchoolAsset::STATUSES, true), 422, 'Unknown asset status.');
        if ($to === SchoolAsset::STATUS_ASSIGNED) {
            abort_unless($asset->status === SchoolAsset::STATUS_AVAILABLE, 422, 'An asset can only become assigned from available; use the assign action.');
        }
        if ($to === SchoolAsset::STATUS_AVAILABLE) {
            abort_unless(in_array($asset->status, [SchoolAsset::STATUS_ASSIGNED, SchoolAsset::STATUS_MAINTENANCE], true), 422, 'Only an assigned or maintenance asset can return to available.');
        }
        if ($to === SchoolAsset::STATUS_MAINTENANCE) {
            abort_unless($asset->status === SchoolAsset::STATUS_AVAILABLE, 422, 'Only an available asset can move to maintenance.');
        }
        if ($to === SchoolAsset::STATUS_RETIRED) {
            abort_if($asset->status === SchoolAsset::STATUS_ASSIGNED, 422, 'An assigned asset cannot be retired; release it first.');
        }
    }

    private function assertCategoryBelongs(School $school, mixed $categoryId): void
    {
        if ($categoryId === null || $categoryId === '') {
            return;
        }
        abort_unless(InventoryCategory::query()->where('school_id', $school->getKey())->whereKey($categoryId)->exists(), 422, 'The category does not belong to this school.');
    }

    private function assertWarehouseBelongs(School $school, mixed $warehouseId): void
    {
        if ($warehouseId === null || $warehouseId === '') {
            return;
        }
        abort_unless(InventoryWarehouse::query()->where('school_id', $school->getKey())->whereKey($warehouseId)->exists(), 422, 'The warehouse does not belong to this school.');
    }

    private function assertSupplierBelongs(School $school, mixed $supplierId): void
    {
        if ($supplierId === null || $supplierId === '') {
            return;
        }
        abort_unless(Supplier::query()->where('school_id', $school->getKey())->whereKey($supplierId)->exists(), 422, 'The supplier does not belong to this school.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}
