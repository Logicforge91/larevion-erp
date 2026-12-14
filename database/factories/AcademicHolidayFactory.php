<?php

namespace Database\Factories;

use App\Models\AcademicHoliday;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicHoliday>
 */
class AcademicHolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $starts = now()->addMonth()->startOfMonth();

        return [
            'school_id' => School::factory(),
            'name' => fake()->words(2, true).' holiday',
            'starts_on' => $starts->toDateString(),
            'ends_on' => $starts->copy()->addDay()->toDateString(),
            'type' => 'holiday',
        ];
    }
}
