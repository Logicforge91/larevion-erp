<?php

namespace Database\Factories;

use App\Models\PerformanceMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceMetric>
 */
class PerformanceMetricFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurred_at' => now()->subMinutes(fake()->numberBetween(0, 60)),
            'environment' => 'testing',
            'route' => 'testing.performance',
            'method' => 'GET',
            'status' => 200,
            'duration_ms' => 120.00,
            'db_time_ms' => 30.00,
            'db_query_count' => 4,
            'duplicate_query_count' => 0,
            'memory_peak_mb' => 24.50,
            'request_id' => fake()->uuid(),
            'query_signatures' => [],
            'slow_queries' => [],
            'is_slow' => false,
            'is_error' => false,
        ];
    }
}
