<?php

namespace Database\Factories;

use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'tenant_id' => null,
            'school_id' => null,
            'user_id' => null,
            'task_id' => null,
            'target' => 'workspace_records',
            'module' => 'front-office',
            'screen' => 'visitors',
            'status' => ImportBatch::STATUS_DRAFT,
            'original_name' => 'records.csv',
            'storage_path' => null,
            'headers' => ['name'],
            'rows' => [['name' => 'Example record']],
            'mapping' => ['name' => 'name'],
            'validation_errors' => [],
            'total_rows' => 1,
            'valid_rows' => 1,
            'expires_at' => now()->addDay(),
        ];
    }
}
