<?php

namespace Database\Factories;

use App\Models\EventParticipant;
use App\Models\School;
use App\Models\SchoolEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventParticipant>
 */
class EventParticipantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_event_id' => SchoolEvent::factory(),
            'participant_type' => EventParticipant::TYPE_STUDENT,
            'role' => 'attendee',
            'status' => EventParticipant::STATUS_INVITED,
        ];
    }
}
