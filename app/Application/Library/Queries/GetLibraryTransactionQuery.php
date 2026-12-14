<?php

declare(strict_types=1);

namespace App\Application\Library\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetLibraryTransactionQuery implements Query
{
    public function __construct(
        public readonly string $transactionId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            transactionId: $dto->transactionId ?? throw new \InvalidArgumentException('transactionId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
