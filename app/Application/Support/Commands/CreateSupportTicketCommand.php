<?php

declare(strict_types=1);

namespace App\Application\Support\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Support\ValueObjects\TicketCategory;
use App\Domain\Support\ValueObjects\TicketPriority;

final class CreateSupportTicketCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $schoolId,
        public readonly ?string $requesterId,
        public readonly ?string $assigneeId,
        public readonly string $subject,
        public readonly string $description,
        public readonly TicketCategory $category,
        public readonly TicketPriority $priority,
        public readonly array $metadata,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            schoolId: $dto->schoolId,
            requesterId: $dto->requesterId,
            assigneeId: $dto->assigneeId,
            subject: $dto->subject ?? throw new \InvalidArgumentException('subject is required'),
            description: $dto->description ?? throw new \InvalidArgumentException('description is required'),
            category: new TicketCategory($dto->category ?? TicketCategory::GENERAL),
            priority: new TicketPriority($dto->priority ?? TicketPriority::NORMAL),
            metadata: $dto->metadata ?? [],
        );
    }
}
