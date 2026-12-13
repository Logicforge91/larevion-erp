<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\PurchaseOrder;
use App\Models\School;
use App\Models\SchoolAsset;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * School inventory gap-fill: items/categories/warehouses/suppliers, stock
 * movements (on-hand computed), purchase orders with goods receipts, and
 * asset assignment replace generic WorkspaceRecord JSON. inventory.view
 * comes from 2026_12_10_135230; create/update/delete from
 * 2026_12_13_102914 (granted to school_admin/principal). Distinct from the
 * vendor-marketplace Inventory model.
 */
class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private InventoryCategory $category;

    private InventoryWarehouse $warehouse;

    private Supplier $supplier;

    private InventoryItem $item;

    private InventoryItem $itemB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Inventory Test Tenant',
            'slug' => 'inventory-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'inventory-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'inventory-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');

        $this->category = InventoryCategory::create([
            'school_id' => $this->school->id, 'name' => 'Stationery', 'is_active' => true,
        ]);
        $this->warehouse = InventoryWarehouse::create([
            'school_id' => $this->school->id, 'name' => 'Main Store', 'is_active' => true,
        ]);
        $this->supplier = Supplier::create([
            'school_id' => $this->school->id, 'name' => 'Acme Supplies', 'status' => Supplier::STATUS_ACTIVE,
        ]);
        $this->item = InventoryItem::create([
            'school_id' => $this->school->id, 'category_id' => $this->category->id,
            'warehouse_id' => $this->warehouse->id, 'supplier_id' => $this->supplier->id,
            'sku' => 'PEN-001', 'name' => 'Ball Pens', 'unit' => 'pcs',
            'unit_cost' => 100, 'reorder_level' => 5, 'is_active' => true,
        ]);
        $this->itemB = InventoryItem::create([
            'school_id' => $this->school->id, 'warehouse_id' => $this->warehouse->id,
            'sku' => 'NB-001', 'name' => 'Notebooks', 'unit' => 'pcs',
            'unit_cost' => 200, 'reorder_level' => 0, 'is_active' => true,
        ]);
    }

    private function userFor(string $role, string $email, string $name, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_admin_creates_item_and_duplicate_sku_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/categories', ['name' => 'Sports'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sports');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/items', [
                'category_id' => $this->category->id,
                'warehouse_id' => $this->warehouse->id,
                'supplier_id' => $this->supplier->id,
                'sku' => 'PEN-002',
                'name' => 'Gel Pens',
                'unit_cost' => 150,
                'reorder_level' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sku', 'PEN-002')
            ->assertJsonPath('data.on_hand', 0);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/items', [
                'sku' => 'PEN-001',
                'name' => 'Duplicate Pens',
            ])
            ->assertUnprocessable();

        // Same SKU is allowed in another school.
        $this->assertTrue(InventoryItem::query()->where('sku', 'PEN-002')->exists());
    }

    public function test_stock_movements_track_on_hand_and_reject_oversell(): void
    {
        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$this->item->id}/movements", ['type' => 'out', 'quantity' => 1])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$this->item->id}/movements", ['type' => 'in', 'quantity' => 20])
            ->assertCreated()
            ->assertJsonPath('data.quantity', 20)
            ->assertJsonPath('data.on_hand_after', 20);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$this->item->id}/movements", ['type' => 'out', 'quantity' => 7])
            ->assertCreated()
            ->assertJsonPath('data.quantity', -7);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$this->item->id}/movements", ['type' => 'adjustment', 'quantity' => -3])
            ->assertCreated();

        $this->assertSame(10, $this->item->refresh()->onHand());
        $this->assertFalse($this->item->isLowStock());

        $this->actingAs($this->admin)
            ->getJson("/api/v1/inventory/items?warehouse_id={$this->warehouse->id}")
            ->assertOk();
    }

    public function test_purchase_order_approve_and_receive_flow(): void
    {
        $order = $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/purchase-orders', [
                'supplier_id' => $this->supplier->id,
                'order_date' => '2026-04-01',
                'lines' => [
                    ['inventory_item_id' => $this->item->id, 'quantity' => 10, 'unit_cost' => 90],
                    ['inventory_item_id' => $this->itemB->id, 'quantity' => 5, 'unit_cost' => 200],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', PurchaseOrder::STATUS_DRAFT)
            ->assertJsonPath('data.total_amount', '1900.00')
            ->json('data');

        $orderId = $order['id'];
        $lineA = collect($order['items'])->firstWhere('inventory_item_id', $this->item->id);
        $lineB = collect($order['items'])->firstWhere('inventory_item_id', $this->itemB->id);

        // Receiving before approval is rejected.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/purchase-orders/{$orderId}/receive", [
                'lines' => [['purchase_order_item_id' => $lineA['id'], 'quantity' => 4]],
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/purchase-orders/{$orderId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', PurchaseOrder::STATUS_APPROVED);

        // Over-receiving is rejected.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/purchase-orders/{$orderId}/receive", [
                'lines' => [['purchase_order_item_id' => $lineA['id'], 'quantity' => 11]],
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/purchase-orders/{$orderId}/receive", [
                'invoice_reference' => 'INV-77',
                'invoice_amount' => 360,
                'lines' => [['purchase_order_item_id' => $lineA['id'], 'quantity' => 4]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.invoice_reference', 'INV-77')
            ->assertJsonPath('data.purchase_order_status', PurchaseOrder::STATUS_PARTIALLY_RECEIVED);

        $this->assertSame(4, $this->item->refresh()->onHand());

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/purchase-orders/{$orderId}/receive", [
                'lines' => [
                    ['purchase_order_item_id' => $lineA['id'], 'quantity' => 6],
                    ['purchase_order_item_id' => $lineB['id'], 'quantity' => 5],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.purchase_order_status', PurchaseOrder::STATUS_RECEIVED);

        $this->assertSame(10, $this->item->refresh()->onHand());
        $this->assertSame(5, $this->itemB->refresh()->onHand());

        $this->actingAs($this->admin)
            ->getJson("/api/v1/inventory/purchase-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', PurchaseOrder::STATUS_RECEIVED);
    }

    public function test_other_school_supplier_and_item_are_rejected(): void
    {
        $otherSupplier = Supplier::create([
            'school_id' => $this->otherSchool->id, 'name' => 'Other Supplies', 'status' => Supplier::STATUS_ACTIVE,
        ]);
        $otherItem = InventoryItem::create([
            'school_id' => $this->otherSchool->id, 'sku' => 'PEN-001', 'name' => 'Other Pens',
            'unit_cost' => 50, 'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/purchase-orders', [
                'supplier_id' => $otherSupplier->id,
                'lines' => [['inventory_item_id' => $this->item->id, 'quantity' => 1]],
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/purchase-orders', [
                'supplier_id' => $this->supplier->id,
                'lines' => [['inventory_item_id' => $otherItem->id, 'quantity' => 1]],
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$otherItem->id}/movements", ['type' => 'in', 'quantity' => 5])
            ->assertNotFound();
    }

    public function test_asset_lifecycle_assign_release_and_unique_tag(): void
    {
        $asset = $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/assets', [
                'asset_tag' => 'AST-001',
                'name' => 'Projector',
                'inventory_item_id' => $this->item->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', SchoolAsset::STATUS_AVAILABLE)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/inventory/assets', ['asset_tag' => 'AST-001', 'name' => 'Duplicate'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/assets/{$asset['id']}/assign", ['user_id' => $this->teacher->id])
            ->assertOk()
            ->assertJsonPath('data.status', SchoolAsset::STATUS_ASSIGNED);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/assets/{$asset['id']}/assign", ['user_id' => $this->admin->id])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/assets/{$asset['id']}/release")
            ->assertOk()
            ->assertJsonPath('data.status', SchoolAsset::STATUS_AVAILABLE)
            ->assertJsonPath('data.assigned_to_user_id', null);
    }

    public function test_teacher_cannot_create_items_or_orders(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/inventory/items', ['sku' => 'X-1', 'name' => 'Nope'])
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/inventory/purchase-orders', [
                'supplier_id' => $this->supplier->id,
                'lines' => [['inventory_item_id' => $this->item->id, 'quantity' => 1]],
            ])
            ->assertForbidden();
    }

    public function test_inventory_screens_render_real_data_and_generic_records_are_closed(): void
    {
        $this->actingAs($this->admin)
            ->postJson("/api/v1/inventory/items/{$this->item->id}/movements", ['type' => 'in', 'quantity' => 12])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'items']))
            ->assertOk()
            ->assertSee('Ball Pens')
            ->assertSee(route('school-admin.inventory.items.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'stock-movements']))
            ->assertOk()
            ->assertSee('Ball Pens');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'inventory', 'screen' => 'items']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_items_and_assets(): void
    {
        SchoolAsset::create([
            'school_id' => $this->school->id, 'asset_tag' => 'AST-101', 'name' => 'Camera',
            'status' => SchoolAsset::STATUS_AVAILABLE,
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/inventory/dashboard')
            ->assertOk()
            ->assertJsonPath('data.items_active', 2)
            ->assertJsonPath('data.assets_available', 1)
            ->assertJsonPath('data.suppliers_active', 1);
    }
}
