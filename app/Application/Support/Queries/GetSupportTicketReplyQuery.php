<?php

declare(strict_types=1);

namespace App\Application\Support\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetSupportTicketReplyQuery implements Query
{
    public function __construct(
        public readonly string $replyId,
        public readonly string $ticketId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            replyId: $dto->replyId ?? throw new \InvalidArgumentException('replyId is required'),
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
