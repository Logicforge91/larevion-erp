<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class DeallocateStudentFromHostelCommand implements Command
{
    public function __construct(
        public readonly string $allocationId,
        public readonly string $tenantId,
        public readonly string $endDate,
        public readonly ?string $vacateReason,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            allocationId: $dto->allocationId ?? throw new \InvalidArgumentException('allocationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            endDate: $dto->endDate ?? date('Y-m-d'),
            vacateReason: $dto->vacateReason,
        );
    }
}
