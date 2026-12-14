<?php

declare(strict_types=1);

namespace App\Application\Support\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class AddSupportTicketReplyCommand implements Command
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly string $authorId,
        public readonly string $body,
        public readonly bool $isInternal,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            authorId: $dto->authorId ?? throw new \InvalidArgumentException('authorId is required'),
            body: $dto->body ?? throw new \InvalidArgumentException('body is required'),
            isInternal: $dto->isInternal ?? false,
        );
    }
}
