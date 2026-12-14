<?php

declare(strict_types=1);

namespace App\Application\HR\Queries;

use App\Application\Shared\Kernel\Query;
use App\Domain\Shared\Kernel\DTO;

final class GetLeaveApplicationQuery implements Query
{
    public function __construct(
        public readonly string $leaveApplicationId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            leaveApplicationId: $dto->leaveApplicationId ?? throw new \InvalidArgumentException('leaveApplicationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
