<?php

declare(strict_types=1);

namespace App\Application\Library\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetLibraryMemberQuery implements Query
{
    public function __construct(
        public readonly string $memberId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            memberId: $dto->memberId ?? throw new \InvalidArgumentException('memberId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
