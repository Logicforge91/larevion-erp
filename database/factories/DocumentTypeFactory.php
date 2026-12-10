<?php

namespace Database\Factories;

use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'max_size_kb' => 10240,
            'requires_expiry' => false,
            'is_restricted' => false,
            'is_active' => true,
        ];
    }
}
