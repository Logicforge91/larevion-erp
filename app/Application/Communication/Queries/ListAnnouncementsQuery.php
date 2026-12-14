<?php

declare(strict_types=1);

namespace App\Application\Communication\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListAnnouncementsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $audience = null,
        public readonly bool $publishedOnly = false,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            audience: $dto->audience,
            publishedOnly: $dto->publishedOnly ?? false,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}
