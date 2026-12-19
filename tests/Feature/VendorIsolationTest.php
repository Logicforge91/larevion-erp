<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsurePermission;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\School;
use App\Models\StockReservation;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Services\MarketplaceOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsurePermission::class);
    }

    public function test_vendor_product_listing_contains_only_the_authenticated_vendors_products(): void
    {
        $vendorA = Vendor::factory()->create(['status' => 'active']);
        $vendorB = Vendor::factory()->create(['status' => 'active']);
        $productA = VendorProduct::factory()->create([
            'vendor_id' => $vendorA->getKey(),
            'sku' => 'VENDOR-A-001',
            'name' => 'Vendor A product',
        ]);
        $productB = VendorProduct::factory()->create([
            'vendor_id' => $vendorB->getKey(),
            'sku' => 'VENDOR-B-001',
            'name' => 'Vendor B product',
        ]);

        $response = $this->actingAs($vendorA->user)->getJson('/api/v1/marketplace/vendor/products');

        $response->assertOk();
        $ids = collect($response->json('data.data'))->pluck('id')->all();

        $this->assertContains($productA->getKey(), $ids);
        $this->assertNotContains($productB->getKey(), $ids);
    }

    public function test_vendor_cannot_update_another_vendors_product_or_order(): void
    {
        $vendorA = Vendor::factory()->create(['status' => 'active']);
        $vendorB = Vendor::factory()->create(['status' => 'active']);
        $productB = VendorProduct::factory()->create([
            'vendor_id' => $vendorB->getKey(),
            'sku' => 'VENDOR-B-002',
        ]);
        $originalProductName = $productB->name;
        $order = $this->createOrder();
        $vendorOrderB = VendorOrder::create([
            'order_id' => $order->getKey(),
            'vendor_id' => $vendorB->getKey(),
            'sub_order_number' => 'VORD-VENDOR-B-001',
            'status' => 'new',
            'subtotal_minor' => 1000,
            'commission_minor' => 100,
            'vendor_total_minor' => 900,
        ]);

        $this->actingAs($vendorA->user)
            ->patchJson('/api/v1/marketplace/vendor/products/'.$productB->getKey(), ['name' => 'Tampered'])
            ->assertNotFound();

        $this->actingAs($vendorA->user)
            ->patchJson('/api/v1/marketplace/vendor/orders/'.$vendorOrderB->getKey(), ['status' => 'processing'])
            ->assertNotFound();

        $this->assertSame($originalProductName, $productB->refresh()->name);
        $this->assertSame('new', $vendorOrderB->refresh()->status);
    }

    public function test_expired_reservation_release_is_idempotent(): void
    {
        $vendor = Vendor::factory()->create(['status' => 'active']);
        $product = VendorProduct::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'stock_quantity' => 3,
            'sku' => 'VENDOR-A-003',
        ]);
        $inventory = Inventory::create([
            'vendor_id' => $vendor->getKey(),
            'vendor_product_id' => $product->getKey(),
            'warehouse_code' => 'default',
            'quantity_on_hand' => 3,
            'quantity_reserved' => 2,
            'reorder_level' => 1,
        ]);
        $reservation = StockReservation::create([
            'inventory_id' => $inventory->getKey(),
            'reservation_key' => 'test:expired:001',
            'quantity' => 2,
            'status' => 'active',
            'expires_at' => now()->subMinute(),
        ]);

        $service = app(MarketplaceOrderService::class);

        $this->assertSame(1, $service->releaseExpiredReservations());
        $this->assertSame(0, $service->releaseExpiredReservations());
        $this->assertSame('released', $reservation->refresh()->status);
        $this->assertSame(0, $inventory->refresh()->quantity_reserved);
        $this->assertSame(5, $product->refresh()->stock_quantity);
    }

    private function createOrder(): Order
    {
        $tenant = Tenant::factory()->create();
        $school = School::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Vendor Isolation School',
            'slug' => 'vendor-isolation-school-'.fake()->unique()->numberBetween(1000, 9999),
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $buyer = User::factory()->create([
            'role' => 'parent',
            'school_id' => $school->getKey(),
        ]);

        return Order::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->getKey(),
            'school_id' => $school->getKey(),
            'buyer_user_id' => $buyer->getKey(),
            'order_number' => 'ORD-VENDOR-ISOLATION-001',
            'status' => 'new',
            'payment_status' => 'pending',
            'currency' => 'INR',
            'subtotal_minor' => 1000,
            'discount_minor' => 0,
            'shipping_minor' => 0,
            'total_minor' => 1000,
            'delivery_address' => 'Synthetic test address',
            'payment_method' => 'invoice',
        ]);
    }
}
