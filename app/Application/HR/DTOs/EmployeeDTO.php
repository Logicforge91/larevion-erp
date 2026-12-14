<?php

declare(strict_types=1);

namespace App\Application\HR\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\HR\Employee;

final class EmployeeDTO extends DTO
{
    public function __construct(
        public readonly string $id,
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
        public readonly string $status,
        public readonly int $basicSalary,
        public readonly string $bankAccountNumber,
        public readonly string $bankIfsc,
        public readonly string $panNumber,
        public readonly string $aadhaarNumber,
        public readonly string $uanNumber,
        public readonly array $address,
        public readonly array $documents,
        public readonly ?string $terminationDate,
        public readonly ?string $terminationReason,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            userId: $data['user_id'],
            employeeNumber: $data['employee_number'],
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            email: $data['email'],
            phone: $data['phone'],
            dateOfBirth: $data['date_of_birth'],
            gender: $data['gender'],
            maritalStatus: $data['marital_status'],
            bloodGroup: $data['blood_group'],
            departmentId: $data['department_id'] ?? null,
            designationId: $data['designation_id'] ?? null,
            reportingManagerId: $data['reporting_manager_id'] ?? null,
            joiningDate: $data['joining_date'],
            status: $data['status'],
            basicSalary: $data['basic_salary'],
            bankAccountNumber: $data['bank_account_number'],
            bankIfsc: $data['bank_ifsc'],
            panNumber: $data['pan_number'],
            aadhaarNumber: $data['aadhaar_number'],
            uanNumber: $data['uan_number'],
            address: $data['address'] ?? [],
            documents: $data['documents'] ?? [],
            terminationDate: $data['termination_date'] ?? null,
            terminationReason: $data['termination_reason'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Employee $employee): self
    {
        return new self(
            id: $employee->id->value,
            tenantId: $employee->tenant_id,
            userId: $employee->user_id,
            employeeNumber: $employee->employee_number,
            firstName: $employee->first_name,
            lastName: $employee->last_name,
            email: $employee->email,
            phone: $employee->phone,
            dateOfBirth: $employee->date_of_birth,
            gender: $employee->gender,
            maritalStatus: $employee->marital_status,
            bloodGroup: $employee->blood_group,
            departmentId: $employee->department_id,
            designationId: $employee->designation_id,
            reportingManagerId: $employee->reporting_manager_id,
            joiningDate: $employee->joining_date->format('Y-m-d'),
            status: $employee->status->value,
            basicSalary: $employee->basic_salary,
            bankAccountNumber: $employee->bank_account_number,
            bankIfsc: $employee->bank_ifsc,
            panNumber: $employee->pan_number,
            aadhaarNumber: $employee->aadhaar_number,
            uanNumber: $employee->uan_number,
            address: $employee->address,
            documents: $employee->documents,
            terminationDate: $employee->termination_date?->toISOString(),
            terminationReason: $employee->termination_reason,
            createdAt: $employee->created_at?->toISOString(),
            updatedAt: $employee->updated_at?->toISOString(),
        );
    }

    public function getFullName(): string
    {
        return "{$this->firstName} {$this->lastName}";
    }
}
