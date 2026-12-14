<?php

declare(strict_types=1);

namespace App\Application\Communication\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListMessageTemplatesQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly bool $activeOnly = false,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            activeOnly: $dto->activeOnly ?? false,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}
