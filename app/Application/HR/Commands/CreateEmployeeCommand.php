<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class CreateEmployeeCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $userId,
        public readonly string $employeeNumber,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $dateOfBirth,
        public readonly string $gender,
        public readonly string $maritalStatus,
        public readonly string $bloodGroup,
        public readonly ?string $departmentId,
        public readonly ?string $designationId,
        public readonly ?string $reportingManagerId,
        public readonly string $joiningDate,
        public readonly int $basicSalary,
        public readonly string $bankAccountNumber,
        public readonly string $bankIfsc,
        public readonly string $panNumber,
        public readonly string $aadhaarNumber,
        public readonly string $uanNumber,
        public readonly array $address,
        public readonly array $documents,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            userId: $dto->userId ?? throw new \InvalidArgumentException('userId is required'),
            employeeNumber: $dto->employeeNumber ?? throw new \InvalidArgumentException('employeeNumber is required'),
            firstName: $dto->firstName ?? throw new \InvalidArgumentException('firstName is required'),
            lastName: $dto->lastName ?? throw new \InvalidArgumentException('lastName is required'),
            email: $dto->email ?? throw new \InvalidArgumentException('email is required'),
            phone: $dto->phone ?? throw new \InvalidArgumentException('phone is required'),
            dateOfBirth: $dto->dateOfBirth ?? throw new \InvalidArgumentException('dateOfBirth is required'),
            gender: $dto->gender ?? throw new \InvalidArgumentException('gender is required'),
            maritalStatus: $dto->maritalStatus ?? throw new \InvalidArgumentException('maritalStatus is required'),
            bloodGroup: $dto->bloodGroup ?? throw new \InvalidArgumentException('bloodGroup is required'),
            departmentId: $dto->departmentId,
            designationId: $dto->designationId,
            reportingManagerId: $dto->reportingManagerId,
            joiningDate: $dto->joiningDate ?? throw new \InvalidArgumentException('joiningDate is required'),
            basicSalary: $dto->basicSalary ?? throw new \InvalidArgumentException('basicSalary is required'),
            bankAccountNumber: $dto->bankAccountNumber ?? throw new \InvalidArgumentException('bankAccountNumber is required'),
            bankIfsc: $dto->bankIfsc ?? throw new \InvalidArgumentException('bankIfsc is required'),
            panNumber: $dto->panNumber ?? throw new \InvalidArgumentException('panNumber is required'),
            aadhaarNumber: $dto->aadhaarNumber ?? throw new \InvalidArgumentException('aadhaarNumber is required'),
            uanNumber: $dto->uanNumber ?? throw new \InvalidArgumentException('uanNumber is required'),
            address: $dto->address ?? [],
            documents: $dto->documents ?? [],
        );
    }
}
