<?php

namespace Database\Factories;

use App\Models\BackgroundTask;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BackgroundTask>
 */
class BackgroundTaskFactory extends Factory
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
            'type' => 'test_operation',
            'status' => BackgroundTask::STATUS_QUEUED,
            'progress' => 0,
            'total' => 10,
            'processed' => 0,
            'message' => null,
            'file_path' => null,
            'file_name' => null,
            'result' => null,
            'error' => null,
            'started_at' => null,
            'finished_at' => null,
            'failed_at' => null,
        ];
    }
}
