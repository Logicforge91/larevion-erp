<?php

declare(strict_types=1);

namespace App\Application\Library\Queries;

use App\Application\Shared\Kernel\Query;
use App\Domain\Shared\Kernel\DTO;

final class GetBookQuery implements Query
{
    public function __construct(
        public readonly string $bookId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            bookId: $dto->bookId ?? throw new \InvalidArgumentException('bookId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}