<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\School;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'supplier_id' => Supplier::factory(),
            'po_number' => 'PO-'.fake()->unique()->numerify('#####'),
            'status' => PurchaseOrder::STATUS_DRAFT,
            'order_date' => now()->toDateString(),
            'total_amount' => 0,
        ];
    }
}
