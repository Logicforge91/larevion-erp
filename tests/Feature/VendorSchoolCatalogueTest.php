<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\VendorProductSchoolMapping;
use App\Models\VendorSchoolAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorSchoolCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_products_are_visible_only_to_approved_mapped_schools(): void
    {
        $school = School::factory()->create(['name' => 'Approved School']);
        $otherSchool = School::factory()->create(['name' => 'Other School']);
        $vendor = Vendor::factory()->create();
        $product = VendorProduct::factory()->for($vendor)->create(['name' => 'Mapped school product']);

        $this->actingAs($vendor->user)->post(route('vendor.school-assignments.store'), ['school_id' => $school->id])->assertRedirect();
        $assignment = VendorSchoolAssignment::query()->whereBelongsTo($vendor)->whereBelongsTo($school)->firstOrFail();

        $this->assertSame('pending', $assignment->status);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post(route('super-admin.vendor-school-assignments.approve', ['assignment' => $assignment]))
            ->assertRedirect();
        $this->assertDatabaseHas('vendor_school_assignments', ['id' => $assignment->id, 'status' => 'active']);

        $this->actingAs($vendor->user)->post(route('vendor.product-school-mappings.store'), [
            'vendor_product_id' => $product->id,
            'school_id' => $school->id,
            'class_eligibility' => '10-A, 10-B',
            'price' => '599.00',
        ])->assertRedirect();

        $this->assertDatabaseHas('vendor_product_school_mappings', [
            'vendor_product_id' => $product->id,
            'school_id' => $school->id,
            'status' => 'active',
            'price' => '599.00',
        ]);

        $buyer = User::factory()->create(['role' => 'student', 'school_id' => $school->id]);
        $this->actingAs($buyer)->get(route('marketplace.screen', ['screen' => 'products']))
            ->assertOk()
            ->assertSee('Mapped school product', false);

        $buyer->update(['school_id' => $otherSchool->id]);
        $this->actingAs($buyer)->get(route('marketplace.screen', ['screen' => 'products']))
            ->assertOk()
            ->assertDontSee('Mapped school product', false);

        $this->assertModelExists(VendorProductSchoolMapping::query()->where('vendor_product_id', $product->id)->firstOrFail());
    }
}
