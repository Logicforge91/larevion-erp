<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateEmployeeCommand implements Command
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly ?string $dateOfBirth,
        public readonly ?string $gender,
        public readonly ?string $maritalStatus,
        public readonly ?string $bloodGroup,
        public readonly ?string $departmentId,
        public readonly ?string $designationId,
        public readonly ?string $reportingManagerId,
        public readonly ?int $basicSalary,
        public readonly ?string $bankAccountNumber,
        public readonly ?string $bankIfsc,
        public readonly ?string $panNumber,
        public readonly ?string $aadhaarNumber,
        public readonly ?string $uanNumber,
        public readonly ?array $address,
        public readonly ?array $documents,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            employeeId: $dto->employeeId ?? throw new \InvalidArgumentException('employeeId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            firstName: $dto->firstName,
            lastName: $dto->lastName,
            email: $dto->email,
            phone: $dto->phone,
            dateOfBirth: $dto->dateOfBirth,
            gender: $dto->gender,
            maritalStatus: $dto->maritalStatus,
            bloodGroup: $dto->bloodGroup,
            departmentId: $dto->departmentId,
            designationId: $dto->designationId,
            reportingManagerId: $dto->reportingManagerId,
            basicSalary: $dto->basicSalary,
            bankAccountNumber: $dto->bankAccountNumber,
            bankIfsc: $dto->bankIfsc,
            panNumber: $dto->panNumber,
            aadhaarNumber: $dto->aadhaarNumber,
            uanNumber: $dto->uanNumber,
            address: $dto->address,
            documents: $dto->documents,
        );
    }
}
