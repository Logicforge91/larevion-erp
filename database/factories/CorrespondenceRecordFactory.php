<?php

namespace Database\Factories;

use App\Models\CorrespondenceRecord;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrespondenceRecord>
 */
class CorrespondenceRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'reference_number' => 'COR-'.fake()->unique()->numerify('######'),
            'direction' => CorrespondenceRecord::DIRECTION_INBOUND,
            'subject' => 'Official correspondence',
            'correspondent_name' => fake()->name(),
            'channel' => 'letter',
            'status' => CorrespondenceRecord::STATUS_FILED,
        ];
    }
}
