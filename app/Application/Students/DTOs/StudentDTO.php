<?php

declare(strict_types=1);

namespace App\Application\Students\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Students\Student;

final class StudentDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $userId,
        public readonly string $admissionNumber,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $dateOfBirth,
        public readonly string $gender,
        public readonly string $bloodGroup,
        public readonly string $religion,
        public readonly string $category,
        public readonly string $status,
        public readonly ?string $currentClassId,
        public readonly ?string $currentSectionId,
        public readonly ?string $admissionDate,
        public readonly ?string $graduationDate,
        public readonly array $address,
        public readonly array $emergencyContacts,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            userId: $data['user_id'],
            admissionNumber: $data['admission_number'],
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            dateOfBirth: $data['date_of_birth'],
            gender: $data['gender'],
            bloodGroup: $data['blood_group'],
            religion: $data['religion'],
            category: $data['category'],
            status: $data['status'],
            currentClassId: $data['current_class_id'] ?? null,
            currentSectionId: $data['current_section_id'] ?? null,
            admissionDate: $data['admission_date'] ?? null,
            graduationDate: $data['graduation_date'] ?? null,
            address: $data['address'] ?? [],
            emergencyContacts: $data['emergency_contacts'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Student $student): self
    {
        return new self(
            id: $student->id->value,
            tenantId: $student->tenant_id,
            userId: $student->user_id,
            admissionNumber: $student->admission_number,
            firstName: $student->first_name,
            lastName: $student->last_name,
            dateOfBirth: $student->date_of_birth,
            gender: $student->gender,
            bloodGroup: $student->blood_group,
            religion: $student->religion,
            category: $student->category,
            status: $student->status->value,
            currentClassId: $student->current_class_id,
            currentSectionId: $student->current_section_id,
            admissionDate: $student->admission_date?->toISOString(),
            graduationDate: $student->graduation_date?->toISOString(),
            address: $student->address,
            emergencyContacts: $student->emergency_contacts,
            createdAt: $student->created_at?->toISOString(),
            updatedAt: $student->updated_at?->toISOString(),
        );
    }

    public function getFullName(): string
    {
        return "{$this->firstName} {$this->lastName}";
    }
}
