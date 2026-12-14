<?php

declare(strict_types=1);

namespace App\Application\Library\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListLibraryTransactionsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $bookId = null,
        public readonly ?string $memberId = null,
        public readonly ?string $status = null,
        public readonly ?string $type = null,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly bool $overdueOnly = false,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            bookId: $dto->bookId,
            memberId: $dto->memberId,
            status: $dto->status,
            type: $dto->type,
            startDate: $dto->startDate,
            endDate: $dto->endDate,
            overdueOnly: $dto->overdueOnly ?? false,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}
