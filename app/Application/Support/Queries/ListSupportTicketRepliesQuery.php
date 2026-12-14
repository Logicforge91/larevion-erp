<?php

declare(strict_types=1);

namespace App\Application\Support\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListSupportTicketRepliesQuery implements Query
{
    public function __construct(
        public readonly string $ticketId,
        public readonly string $tenantId,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            ticketId: $dto->ticketId ?? throw new \InvalidArgumentException('ticketId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}
