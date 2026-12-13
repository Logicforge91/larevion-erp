<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolAsset>
 */
class SchoolAssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'asset_tag' => fake()->unique()->bothify('AST-####'),
            'name' => fake()->words(2, true),
            'status' => SchoolAsset::STATUS_AVAILABLE,
        ];
    }
}
