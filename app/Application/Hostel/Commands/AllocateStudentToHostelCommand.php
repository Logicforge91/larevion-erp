<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class AllocateStudentToHostelCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $studentName,
        public readonly string $hostelId,
        public readonly string $roomId,
        public readonly string $bedNumber,
        public readonly string $allocationStartDate,
        public readonly ?string $allocationEndDate,
        public readonly int $monthlyCharge,
        public readonly int $securityDeposit,
        public readonly array $guardianContacts,
        public readonly ?string $medicalNotes,
        public readonly array $documents,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            studentId: $dto->studentId ?? throw new \InvalidArgumentException('studentId is required'),
            studentName: $dto->studentName ?? throw new \InvalidArgumentException('studentName is required'),
            hostelId: $dto->hostelId ?? throw new \InvalidArgumentException('hostelId is required'),
            roomId: $dto->roomId ?? throw new \InvalidArgumentException('roomId is required'),
            bedNumber: $dto->bedNumber ?? throw new \InvalidArgumentException('bedNumber is required'),
            allocationStartDate: $dto->allocationStartDate ?? date('Y-m-d'),
            allocationEndDate: $dto->allocationEndDate,
            monthlyCharge: $dto->monthlyCharge ?? 0,
            securityDeposit: $dto->securityDeposit ?? 0,
            guardianContacts: $dto->guardianContacts ?? [],
            medicalNotes: $dto->medicalNotes,
            documents: $dto->documents ?? [],
        );
    }
}
