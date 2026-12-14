<?php

declare(strict_types=1);

namespace App\Application\Support\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateSupportTicketReplyCommand implements Command
{
    public function __construct(
        public readonly string $replyId,
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly ?string $body,
        public readonly ?bool $isInternal,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            replyId: $dto->replyId ?? throw new \InvalidArgumentException('replyId is required'),
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            body: $dto->body,
            isInternal: $dto->isInternal,
        );
    }
}
