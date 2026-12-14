<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\HR\ValueObjects\LeaveType;

final class CreateLeaveApplicationCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $employeeId,
        public readonly LeaveType $leaveType,
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly string $reason,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            employeeId: $dto->employeeId ?? throw new \InvalidArgumentException('employeeId is required'),
            leaveType: new LeaveType($dto->leaveType ?? throw new \InvalidArgumentException('leaveType is required')),
            startDate: $dto->startDate ?? throw new \InvalidArgumentException('startDate is required'),
            endDate: $dto->endDate ?? throw new \InvalidArgumentException('endDate is required'),
            reason: $dto->reason ?? throw new \InvalidArgumentException('reason is required'),
        );
    }
}
