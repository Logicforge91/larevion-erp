<?php

declare(strict_types=1);

namespace App\Application\Support\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateSupportTicketCommand implements Command
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly ?string $schoolId,
        public readonly ?string $subject,
        public readonly ?string $description,
        public readonly ?string $category,
        public readonly ?string $priority,
        public readonly ?array $metadata,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            schoolId: $dto->schoolId,
            subject: $dto->subject,
            description: $dto->description,
            category: $dto->category,
            priority: $dto->priority,
            metadata: $dto->metadata,
        );
    }
}
