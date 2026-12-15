<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'tenant_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name).'_'.fake()->unique()->numberBetween(100, 999),
            'is_system' => false,
            'description' => fake()->sentence(),
        ];
    }
}
