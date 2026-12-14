<?php

namespace Database\Factories;

use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicketAttachment>
 */
class SupportTicketAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'support_ticket_id' => SupportTicket::factory(),
            'file_name' => fake()->word().'.pdf',
            'file_path' => 'ticket-attachments/1/'.fake()->word().'.pdf',
        ];
    }
}
