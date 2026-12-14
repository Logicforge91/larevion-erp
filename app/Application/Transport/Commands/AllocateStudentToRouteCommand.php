<?php

declare(strict_types=1);

namespace App\Application\Transport\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class AllocateStudentToRouteCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $studentName,
        public readonly string $routeId,
        public readonly string $pickupPoint,
        public readonly string $pickupTime,
        public readonly string $dropPoint,
        public readonly string $dropTime,
        public readonly string $allocationStartDate,
        public readonly ?string $allocationEndDate,
        public readonly int $monthlyCharge,
        public readonly array $guardianContacts,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            studentId: $dto->studentId ?? throw new \InvalidArgumentException('studentId is required'),
            studentName: $dto->studentName ?? throw new \InvalidArgumentException('studentName is required'),
            routeId: $dto->routeId ?? throw new \InvalidArgumentException('routeId is required'),
            pickupPoint: $dto->pickupPoint ?? throw new \InvalidArgumentException('pickupPoint is required'),
            pickupTime: $dto->pickupTime ?? throw new \InvalidArgumentException('pickupTime is required'),
            dropPoint: $dto->dropPoint ?? $dto->pickupPoint,
            dropTime: $dto->dropTime ?? $dto->pickupTime,
            allocationStartDate: $dto->allocationStartDate ?? date('Y-m-d'),
            allocationEndDate: $dto->allocationEndDate,
            monthlyCharge: $dto->monthlyCharge ?? 0,
            guardianContacts: $dto->guardianContacts ?? [],
        );
    }
}
