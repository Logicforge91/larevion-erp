<?php

namespace App\Http\Controllers;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\PurchaseOrder;
use App\Models\School;
use App\Models\SchoolAsset;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeCategory(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->categoryRules($school));
        $this->inventory->createCategory($school, $data);

        return back()->with('status', 'Category created.');
    }

    public function updateCategory(Request $request, int $category): RedirectResponse
    {
        $school = $this->school();
        $model = InventoryCategory::query()->where('school_id', $school->getKey())->whereKey($category)->firstOrFail();
        $data = $request->validate($this->categoryRules($school, ignoreId: $category));
        $this->inventory->updateCategory($school, $model, $data);

        return back()->with('status', 'Category updated.');
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->warehouseRules($school));
        $this->inventory->createWarehouse($school, $data);

        return back()->with('status', 'Warehouse created.');
    }

    public function updateWarehouse(Request $request, int $warehouse): RedirectResponse
    {
        $school = $this->school();
        $model = InventoryWarehouse::query()->where('school_id', $school->getKey())->whereKey($warehouse)->firstOrFail();
        $data = $request->validate($this->warehouseRules($school, ignoreId: $warehouse));
        $this->inventory->updateWarehouse($school, $model, $data);

        return back()->with('status', 'Warehouse updated.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->supplierRules($school));
        $this->inventory->createSupplier($school, $data);

        return back()->with('status', 'Supplier created.');
    }

    public function updateSupplier(Request $request, int $supplier): RedirectResponse
    {
        $school = $this->school();
        $model = Supplier::query()->where('school_id', $school->getKey())->whereKey($supplier)->firstOrFail();
        $data = $request->validate($this->supplierRules($school, ignoreId: $supplier));
        $this->inventory->updateSupplier($school, $model, $data);

        return back()->with('status', 'Supplier updated.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->itemRules($school));
        $this->inventory->createItem($school, $data);

        return back()->with('status', 'Item created.');
    }

    public function updateItem(Request $request, int $item): RedirectResponse
    {
        $school = $this->school();
        $model = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($item)->firstOrFail();
        $data = $request->validate($this->itemRules($school, ignoreId: $item));
        $this->inventory->updateItem($school, $model, $data);

        return back()->with('status', 'Item updated.');
    }

    public function recordMovement(Request $request, int $item): RedirectResponse
    {
        $school = $this->school();
        $model = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($item)->firstOrFail();
        $data = $request->validate([
            'type' => ['required', Rule::in(StockMovement::TYPES)],
            'quantity' => ['required', 'integer'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('inventory_warehouses', 'id')->where('school_id', $school->getKey())],
            'moved_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $this->inventory->recordMovement($school, $model, $data['type'], $data, $request->user());

        return back()->with('status', 'Stock movement recorded.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('school_id', $school->getKey())],
            'order_date' => ['nullable', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $lines = $this->orderLines($request);
        $supplier = Supplier::query()->where('school_id', $school->getKey())->whereKey($data['supplier_id'])->firstOrFail();
        unset($data['supplier_id']);
        $this->inventory->createPurchaseOrder($school, $supplier, $lines, $data, $request->user());

        return back()->with('status', 'Purchase order created.');
    }

    public function approvePurchaseOrder(int $order): RedirectResponse
    {
        $school = $this->school();
        $this->inventory->approvePurchaseOrder($school, $this->orderForSchool($school, $order));

        return back()->with('status', 'Purchase order approved.');
    }

    public function cancelPurchaseOrder(int $order): RedirectResponse
    {
        $school = $this->school();
        $this->inventory->cancelPurchaseOrder($school, $this->orderForSchool($school, $order));

        return back()->with('status', 'Purchase order cancelled.');
    }

    public function receivePurchaseOrder(Request $request, int $order): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'received_at' => ['nullable', 'date'],
            'invoice_reference' => ['nullable', 'string', 'max:120'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $lines = $this->receiptLines($request, $school);
        $this->inventory->receiveGoods($school, $this->orderForSchool($school, $order), $lines, $data, $request->user());

        return back()->with('status', 'Goods received.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->assetRules($school));
        $this->inventory->createAsset($school, $data);

        return back()->with('status', 'Asset created.');
    }

    public function updateAsset(Request $request, int $asset): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($asset)->firstOrFail();
        $data = $request->validate($this->assetRules($school, ignoreId: $asset));
        $this->inventory->updateAsset($school, $model, $data);

        return back()->with('status', 'Asset updated.');
    }

    public function assignAsset(Request $request, int $asset): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $model = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($asset)->firstOrFail();
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        $this->inventory->assignAsset($school, $model, $user);

        return back()->with('status', 'Asset assigned.');
    }

    public function releaseAsset(int $asset): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($asset)->firstOrFail();
        $this->inventory->releaseAsset($school, $model);

        return back()->with('status', 'Asset released.');
    }

    /**
     * Build purchase order lines from parallel form arrays.
     *
     * @return list<array{inventory_item_id: int, quantity: int, unit_cost?: float}>
     */
    private function orderLines(Request $request): array
    {
        $itemIds = (array) $request->input('line_item_id', []);
        $quantities = (array) $request->input('line_quantity', []);
        $costs = (array) $request->input('line_unit_cost', []);
        $lines = [];
        foreach ($itemIds as $index => $itemId) {
            if ($itemId === null || $itemId === '') {
                continue;
            }
            abort_unless(is_numeric($itemId), 422, 'Order lines must reference an item.');
            $quantity = $quantities[$index] ?? null;
            abort_unless($quantity !== null && $quantity !== '' && is_numeric($quantity) && (int) $quantity > 0, 422, 'Order line quantities must be greater than zero.');
            $line = ['inventory_item_id' => (int) $itemId, 'quantity' => (int) $quantity];
            if (isset($costs[$index]) && $costs[$index] !== '' && $costs[$index] !== null) {
                abort_unless(is_numeric($costs[$index]) && (float) $costs[$index] >= 0, 422, 'Unit costs cannot be negative.');
                $line['unit_cost'] = (float) $costs[$index];
            }
            $lines[] = $line;
        }
        abort_if($lines === [], 422, 'A purchase order needs at least one line.');

        return $lines;
    }

    /**
     * Build goods receipt lines from parallel form arrays.
     *
     * @return list<array{purchase_order_item_id: int, quantity: int, warehouse_id?: ?int}>
     */
    private function receiptLines(Request $request, School $school): array
    {
        $orderItemIds = (array) $request->input('received_order_item_id', []);
        $quantities = (array) $request->input('received_quantity', []);
        $warehouseIds = (array) $request->input('received_warehouse_id', []);
        $lines = [];
        foreach ($orderItemIds as $index => $orderItemId) {
            if ($orderItemId === null || $orderItemId === '') {
                continue;
            }
            $quantity = $quantities[$index] ?? null;
            if ($quantity === null || $quantity === '' || (is_numeric($quantity) && (int) $quantity === 0)) {
                continue;
            }
            abort_unless(is_numeric($quantity) && (int) $quantity > 0, 422, 'Received quantities must be greater than zero.');
            $warehouseId = $warehouseIds[$index] ?? null;
            if ($warehouseId !== null && $warehouseId !== '') {
                abort_unless(InventoryWarehouse::query()->where('school_id', $school->getKey())->whereKey($warehouseId)->exists(), 422, 'The warehouse does not belong to this school.');
                $warehouseId = (int) $warehouseId;
            } else {
                $warehouseId = null;
            }
            $lines[] = [
                'purchase_order_item_id' => (int) $orderItemId,
                'quantity' => (int) $quantity,
                'warehouse_id' => $warehouseId,
            ];
        }
        abort_if($lines === [], 422, 'A goods receipt needs at least one line.');

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('inventory_categories', 'name')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'name' => [$required, 'string', 'max:120', $unique],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function warehouseRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('inventory_warehouses', 'name')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'name' => [$required, 'string', 'max:120', $unique],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function supplierRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('suppliers', 'name')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'name' => [$required, 'string', 'max:180', $unique],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(Supplier::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('inventory_items', 'sku')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'category_id' => ['nullable', 'integer', Rule::exists('inventory_categories', 'id')->where('school_id', $school->getKey())],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('inventory_warehouses', 'id')->where('school_id', $school->getKey())],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('school_id', $school->getKey())],
            'sku' => [$required, 'string', 'max:80', $unique],
            'name' => [$required, 'string', 'max:180'],
            'unit' => ['sometimes', 'string', 'max:40'],
            'unit_cost' => ['sometimes', 'numeric', 'min:0'],
            'reorder_level' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assetRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('school_assets', 'asset_tag')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'inventory_item_id' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->where('school_id', $school->getKey())],
            'asset_tag' => [$required, 'string', 'max:80', $unique],
            'name' => [$required, 'string', 'max:180'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'status' => ['sometimes', Rule::in(SchoolAsset::STATUSES)],
            'location' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using inventory.');

        return $school;
    }

    private function orderForSchool(School $school, int $id): PurchaseOrder
    {
        return PurchaseOrder::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }
}
