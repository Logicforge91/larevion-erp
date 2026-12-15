<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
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
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly InventoryService $inventory) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->inventory->dashboardStats($school)]);
    }

    public function categories(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            InventoryCategory::query()->where('school_id', $school->getKey()),
            $request,
            ['boolean' => ['is_active'], 'search' => ['name', 'description'], 'sortable' => ['name'], 'default_sort' => 'name'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeCategory(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->categoryRules($school));

        return response()->json(['data' => $this->inventory->createCategory($school, $data)], 201);
    }

    public function updateCategory(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $category = InventoryCategory::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->categoryRules($school, updating: true));

        return response()->json(['data' => $this->inventory->updateCategory($school, $category, $data)]);
    }

    public function warehouses(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            InventoryWarehouse::query()->where('school_id', $school->getKey()),
            $request,
            ['boolean' => ['is_active'], 'search' => ['name', 'location'], 'sortable' => ['name'], 'default_sort' => 'name'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeWarehouse(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->warehouseRules($school));

        return response()->json(['data' => $this->inventory->createWarehouse($school, $data)], 201);
    }

    public function updateWarehouse(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $warehouse = InventoryWarehouse::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->warehouseRules($school, updating: true));

        return response()->json(['data' => $this->inventory->updateWarehouse($school, $warehouse, $data)]);
    }

    public function suppliers(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Supplier::query()->where('school_id', $school->getKey())->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeSupplier(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->supplierRules($school));

        return response()->json(['data' => $this->inventory->createSupplier($school, $data)], 201);
    }

    public function updateSupplier(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $supplier = Supplier::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->supplierRules($school, updating: true));

        return response()->json(['data' => $this->inventory->updateSupplier($school, $supplier, $data)]);
    }

    public function items(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = InventoryItem::query()->where('school_id', $school->getKey())
            ->with(['category', 'warehouse', 'supplier'])->orderBy('name');
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }

        $items = $query->paginate($this->perPage($request));
        $items->getCollection()->transform(fn (InventoryItem $item): InventoryItem => $item->setAttribute('on_hand', $item->onHand()));

        return response()->json(['data' => $items]);
    }

    public function storeItem(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->itemRules($school));

        $item = $this->inventory->createItem($school, $data)->load(['category', 'warehouse', 'supplier']);
        $item->setAttribute('on_hand', 0);

        return response()->json(['data' => $item], 201);
    }

    public function updateItem(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $item = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->itemRules($school, updating: true, itemId: $id));

        $updated = $this->inventory->updateItem($school, $item, $data)->load(['category', 'warehouse', 'supplier']);
        $updated->setAttribute('on_hand', $updated->onHand());

        return response()->json(['data' => $updated]);
    }

    public function movements(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = StockMovement::query()->where('school_id', $school->getKey())->with(['item', 'warehouse', 'performer'])->latest('moved_at')->latest('id');
        if ($request->filled('inventory_item_id')) {
            $query->where('inventory_item_id', $request->integer('inventory_item_id'));
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeMovement(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $item = InventoryItem::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate([
            'type' => ['required', Rule::in(StockMovement::TYPES)],
            'quantity' => ['required', 'integer'],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('inventory_warehouses', 'id')->where('school_id', $school->getKey())],
            'moved_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $movement = $this->inventory->recordMovement($school, $item, $data['type'], $data, $request->user())->load(['item', 'warehouse']);
        $movement->setAttribute('on_hand_after', $item->onHand());

        return response()->json(['data' => $movement], 201);
    }

    public function purchaseOrders(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = PurchaseOrder::query()->where('school_id', $school->getKey())->with(['supplier', 'items.item'])->orderByDesc('created_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showPurchaseOrder(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $order = PurchaseOrder::query()->where('school_id', $school->getKey())->whereKey($id)
            ->with(['supplier', 'items.item', 'receipts'])->firstOrFail();

        return response()->json(['data' => $order]);
    }

    public function storePurchaseOrder(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('school_id', $school->getKey())],
            'order_date' => ['nullable', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.inventory_item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
        ]);
        $supplier = Supplier::query()->where('school_id', $school->getKey())->whereKey($data['supplier_id'])->firstOrFail();
        unset($data['supplier_id']);

        $order = $this->inventory->createPurchaseOrder($school, $supplier, $data['lines'], $data, $request->user())->load(['supplier', 'items.item']);

        return response()->json(['data' => $order], 201);
    }

    public function approvePurchaseOrder(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $order = $this->inventory->approvePurchaseOrder($school, $this->orderForSchool($school, $id));

        return response()->json(['data' => $order->load(['supplier', 'items.item'])]);
    }

    public function cancelPurchaseOrder(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $order = $this->inventory->cancelPurchaseOrder($school, $this->orderForSchool($school, $id));

        return response()->json(['data' => $order->load(['supplier', 'items.item'])]);
    }

    public function receivePurchaseOrder(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'received_at' => ['nullable', 'date'],
            'invoice_reference' => ['nullable', 'string', 'max:120'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.purchase_order_item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.warehouse_id' => ['nullable', 'integer', Rule::exists('inventory_warehouses', 'id')->where('school_id', $school->getKey())],
        ]);

        $receipt = $this->inventory->receiveGoods($school, $this->orderForSchool($school, $id), $data['lines'], $data, $request->user());

        return response()->json(['data' => $receipt->load('purchaseOrder.items')->setAttribute(
            'purchase_order_status',
            $receipt->purchaseOrder->status
        )], 201);
    }

    public function assets(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = SchoolAsset::query()->where('school_id', $school->getKey())->with(['item', 'assignedTo'])->orderBy('asset_tag');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('assigned_to_user_id')) {
            $query->where('assigned_to_user_id', $request->integer('assigned_to_user_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeAsset(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->assetRules($school));

        return response()->json(['data' => $this->inventory->createAsset($school, $data)->load(['item', 'assignedTo'])], 201);
    }

    public function updateAsset(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $asset = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->assetRules($school, updating: true, assetId: $id));

        return response()->json(['data' => $this->inventory->updateAsset($school, $asset, $data)->load(['item', 'assignedTo'])]);
    }

    public function assignAsset(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $asset = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();

        return response()->json(['data' => $this->inventory->assignAsset($school, $asset, $user)->load(['item', 'assignedTo'])]);
    }

    public function releaseAsset(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $asset = SchoolAsset::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->inventory->releaseAsset($school, $asset)->load(['item', 'assignedTo'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:120', Rule::unique('inventory_categories', 'name')->where('school_id', $school->getKey())],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function warehouseRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:120', Rule::unique('inventory_warehouses', 'name')->where('school_id', $school->getKey())],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function supplierRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:180', Rule::unique('suppliers', 'name')->where('school_id', $school->getKey())],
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
    private function itemRules(School $school, bool $updating = false, ?int $itemId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $skuUnique = Rule::unique('inventory_items', 'sku')->where('school_id', $school->getKey());
        if ($itemId !== null) {
            $skuUnique->ignore($itemId);
        }

        return [
            'category_id' => ['nullable', 'integer', Rule::exists('inventory_categories', 'id')->where('school_id', $school->getKey())],
            'warehouse_id' => ['nullable', 'integer', Rule::exists('inventory_warehouses', 'id')->where('school_id', $school->getKey())],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('school_id', $school->getKey())],
            'sku' => [$required, 'string', 'max:80', $skuUnique],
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
    private function assetRules(School $school, bool $updating = false, ?int $assetId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $tagUnique = Rule::unique('school_assets', 'asset_tag')->where('school_id', $school->getKey());
        if ($assetId !== null) {
            $tagUnique->ignore($assetId);
        }

        return [
            'inventory_item_id' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->where('school_id', $school->getKey())],
            'asset_tag' => [$required, 'string', 'max:80', $tagUnique],
            'name' => [$required, 'string', 'max:180'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'status' => ['sometimes', Rule::in(SchoolAsset::STATUSES)],
            'location' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage inventory.');

        return $tenant->schools()->firstOrFail();
    }

    private function orderForSchool(School $school, int $id): PurchaseOrder
    {
        return PurchaseOrder::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}
