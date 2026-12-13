<?php

namespace Database\Factories;

use App\Models\PayrollRun;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollRun>
 */
class PayrollRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'period_year' => now()->year,
            'period_month' => now()->month,
            'status' => PayrollRun::STATUS_DRAFT,
        ];
    }
}
