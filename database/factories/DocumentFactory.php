<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'document_type_id' => DocumentType::query()->value('id'),
            'uploaded_by' => User::factory(),
            'title' => fake()->sentence(3),
            'type' => 'student-record',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'checksum' => hash('sha256', fake()->uuid()),
            'disk' => 'local',
            'path' => 'tenant-test/document.pdf',
            'status' => 'pending',
            'current_version' => 1,
        ];
    }
}
