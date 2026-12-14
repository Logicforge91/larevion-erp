<?php

declare(strict_types=1);

namespace App\Application\Support\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListSupportTicketsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $status = null,
        public readonly ?string $assigneeId = null,
        public readonly ?string $priority = null,
        public readonly bool $openOnly = false,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            status: $dto->status,
            assigneeId: $dto->assigneeId,
            priority: $dto->priority,
            openOnly: $dto->openOnly ?? false,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}
