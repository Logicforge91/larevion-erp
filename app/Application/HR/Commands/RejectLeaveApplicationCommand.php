<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class RejectLeaveApplicationCommand implements Command
{
    public function __construct(
        public readonly string $leaveApplicationId,
        public readonly string $tenantId,
        public readonly string $rejectedBy,
        public readonly string $rejectionReason,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            leaveApplicationId: $dto->leaveApplicationId ?? throw new \InvalidArgumentException('leaveApplicationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            rejectedBy: $dto->rejectedBy ?? throw new \InvalidArgumentException('rejectedBy is required'),
            rejectionReason: $dto->rejectionReason ?? throw new \InvalidArgumentException('rejectionReason is required'),
        );
    }
}
