<?php

declare(strict_types=1);

namespace App\Application\Support\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class AssignSupportTicketCommand implements Command
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly string $assigneeId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            assigneeId: $dto->assigneeId ?? throw new \InvalidArgumentException('assigneeId is required'),
        );
    }
}
