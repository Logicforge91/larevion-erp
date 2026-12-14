<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class ApproveLeaveApplicationCommand implements Command
{
    public function __construct(
        public readonly string $leaveApplicationId,
        public readonly string $tenantId,
        public readonly string $approvedBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            leaveApplicationId: $dto->leaveApplicationId ?? throw new \InvalidArgumentException('leaveApplicationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            approvedBy: $dto->approvedBy ?? throw new \InvalidArgumentException('approvedBy is required'),
        );
    }
}
