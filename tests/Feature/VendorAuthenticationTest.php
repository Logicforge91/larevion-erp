<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendors_can_create_separate_accounts_and_cannot_see_another_vendor_products(): void
    {
        $this->post(route('vendor.register.store'), [
            'business_name' => 'North Star Supplies',
            'name' => 'Nora Vendor',
            'email' => 'nora@northstar.example',
            'phone' => '555-0101',
            'password' => 'NorthStar1234',
            'password_confirmation' => 'NorthStar1234',
            'terms' => '1',
        ])->assertRedirect(route('vendor.dashboard'));

        $firstVendorUser = User::query()->where('email', 'nora@northstar.example')->firstOrFail();
        $firstVendor = $firstVendorUser->vendor()->firstOrFail();
        $firstVendor->products()->create([
            'sku' => 'NS-001',
            'name' => 'North Star private catalogue item',
            'category' => 'Learning supplies',
            'price' => 125,
            'cost' => 70,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
            'is_school_eligible' => true,
        ]);

        $this->post(route('account.logout'));
        $this->post(route('vendor.register.store'), [
            'business_name' => 'Green Valley Traders',
            'name' => 'Gita Vendor',
            'email' => 'gita@greenvalley.example',
            'password' => 'GreenValley1234',
            'password_confirmation' => 'GreenValley1234',
            'terms' => '1',
        ])->assertRedirect(route('vendor.dashboard'));

        $secondVendorUser = User::query()->where('email', 'gita@greenvalley.example')->firstOrFail();
        $response = $this->get(route('vendor.screen', ['screen' => 'all-products']));

        $this->assertNotSame($firstVendor->id, $secondVendorUser->vendor->id);
        $this->assertAuthenticatedAs($secondVendorUser);
        $response->assertOk()->assertDontSee('North Star private catalogue item', false);
    }

    public function test_school_staff_account_cannot_open_the_vendor_workspace(): void
    {
        $schoolUser = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($schoolUser)
            ->get(route('vendor.dashboard'))
            ->assertForbidden();
    }
}
