<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Services\MarketplaceOrderService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_one_checkout_is_split_into_private_vendor_suborders(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'buyer' => $buyer] = $this->workspaceBuyer();
        $vendorA = Vendor::factory()->create(['status' => 'active']);
        $vendorB = Vendor::factory()->create(['status' => 'active']);
        $productA = VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'approval_status' => 'approved']);
        $productB = VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'approval_status' => 'approved']);

        app(TenantContext::class)->set($tenant);
        $service = app(MarketplaceOrderService::class);
        $service->addToCart($buyer, $school, $productA->load('vendor'), 2);
        $service->addToCart($buyer, $school, $productB->load('vendor'), 1);

        $order = $service->checkout($buyer, $school, 'School delivery desk', 'invoice', 'checkout-'.Str::random(12));

        $this->assertCount(2, $order->vendorOrders);
        $this->assertSame(
            [$vendorA->id, $vendorB->id],
            $order->vendorOrders->pluck('vendor_id')->sort()->values()->all(),
        );
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('vendor_orders', 2);
        $this->assertCount(1, VendorOrder::query()->where('vendor_id', $vendorA->id)->get());
        $this->assertCount(1, VendorOrder::query()->where('vendor_id', $vendorB->id)->get());

        $vendorAOrder = $order->vendorOrders->firstWhere('vendor_id', $vendorA->id);
        app(MarketplaceOrderService::class)->updateVendorOrder($vendorA, $vendorAOrder, 'cancelled');
        $this->assertDatabaseHas('vendor_products', ['id' => $productA->id, 'stock_quantity' => 25]);
        $this->assertDatabaseHas('vendor_products', ['id' => $productB->id, 'stock_quantity' => 24]);
    }

    public function test_repeating_the_same_checkout_key_returns_the_existing_order(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'buyer' => $buyer] = $this->workspaceBuyer();
        $vendor = Vendor::factory()->create(['status' => 'active']);
        $product = VendorProduct::factory()->create(['vendor_id' => $vendor->id, 'approval_status' => 'approved']);

        app(TenantContext::class)->set($tenant);
        $service = app(MarketplaceOrderService::class);
        $service->addToCart($buyer, $school, $product->load('vendor'), 1);

        $first = $service->checkout($buyer, $school, 'School delivery desk', 'invoice', 'same-checkout-key');
        $second = $service->checkout($buyer, $school, 'A different address', 'invoice', 'same-checkout-key');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('vendor_orders', 1);
    }

    public function test_students_cannot_open_the_marketplace(): void
    {
        ['tenant' => $tenant, 'school' => $school] = $this->workspaceBuyer();
        $student = User::factory()->create(['school_id' => $school->id, 'role' => 'student']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $student->id, 'role' => 'student', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($student)->get('/marketplace/categories')->assertForbidden();
    }

    /** @return array{tenant: Tenant, school: School, buyer: User} */
    private function workspaceBuyer(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Marketplace test workspace',
            'slug' => 'marketplace-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $buyer = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $buyer->id, 'role' => 'parent', 'status' => 'active']);

        return compact('tenant', 'school', 'buyer');
    }
}
