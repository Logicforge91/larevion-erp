<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class TicketAssigned extends DomainEvent
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly ?string $assigneeId,
    ) {}

    public function toArray(): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'tenant_id' => $this->tenantId,
            'assignee_id' => $this->assigneeId,
        ];
    }
}
