<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleMaintenance>
 */
class VehicleMaintenanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'vehicle_id' => Vehicle::factory(),
            'type' => 'service',
            'title' => fake()->words(3, true),
            'cost' => fake()->randomFloat(2, 500, 20000),
            'serviced_on' => now()->toDateString(),
            'status' => VehicleMaintenance::STATUS_COMPLETED,
        ];
    }
}
