<?php

namespace Database\Factories;

use App\Models\HostelComplaint;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelComplaint>
 */
class HostelComplaintFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'category' => 'maintenance',
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'status' => HostelComplaint::STATUS_OPEN,
        ];
    }
}
