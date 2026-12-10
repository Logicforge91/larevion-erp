<?php

namespace Database\Factories;

use App\Models\DocumentTemplate;
use App\Models\School;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentTemplate>
 */
class DocumentTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::query()->value('id'),
            'school_id' => School::query()->value('id'),
            'code' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'type' => 'certificate',
            'status' => 'active',
            'content' => ['title' => 'Certificate', 'body' => 'Awarded to {student_name}', 'footer' => 'Authorized signature'],
            'version' => 1,
        ];
    }
}
