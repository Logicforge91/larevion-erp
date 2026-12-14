<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class TicketCreated extends DomainEvent
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly ?string $ticketNumber,
        public readonly string $category,
        public readonly string $priority,
    ) {}

    public function toArray(): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'tenant_id' => $this->tenantId,
            'ticket_number' => $this->ticketNumber,
            'category' => $this->category,
            'priority' => $this->priority,
        ];
    }
}
