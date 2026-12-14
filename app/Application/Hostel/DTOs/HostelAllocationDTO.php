<?php

declare(strict_types=1);

namespace App\Application\Hostel\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Hostel\Entities\HostelAllocation;

final class HostelAllocationDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $studentName,
        public readonly string $hostelId,
        public readonly string $hostelName,
        public readonly string $roomId,
        public readonly string $roomNumber,
        public readonly string $bedNumber,
        public readonly string $status,
        public readonly string $allocationStartDate,
        public readonly ?string $allocationEndDate,
        public readonly int $monthlyCharge,
        public readonly int $securityDeposit,
        public readonly int $totalPaid,
        public readonly array $guardianContacts,
        public readonly ?string $medicalNotes,
        public readonly array $documents,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            studentId: $data['student_id'],
            studentName: $data['student_name'],
            hostelId: $data['hostel_id'],
            hostelName: $data['hostel_name'],
            roomId: $data['room_id'],
            roomNumber: $data['room_number'],
            bedNumber: $data['bed_number'],
            status: $data['status'],
            allocationStartDate: $data['allocation_start_date'],
            allocationEndDate: $data['allocation_end_date'] ?? null,
            monthlyCharge: $data['monthly_charge'],
            securityDeposit: $data['security_deposit'],
            totalPaid: $data['total_paid'],
            guardianContacts: $data['guardian_contacts'] ?? [],
            medicalNotes: $data['medical_notes'] ?? null,
            documents: $data['documents'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(HostelAllocation $allocation): self
    {
        return new self(
            id: $allocation->id,
            tenantId: $allocation->tenant_id,
            studentId: $allocation->student_id,
            studentName: $allocation->student_name,
            hostelId: $allocation->hostel_id,
            hostelName: $allocation->hostel_name,
            roomId: $allocation->room_id,
            roomNumber: $allocation->room_number,
            bedNumber: $allocation->bed_number,
            status: $allocation->status->value,
            allocationStartDate: $allocation->allocation_start_date,
            allocationEndDate: $allocation->allocation_end_date,
            monthlyCharge: $allocation->monthly_charge,
            securityDeposit: $allocation->security_deposit,
            totalPaid: $allocation->total_paid,
            guardianContacts: $allocation->guardian_contacts,
            medicalNotes: $allocation->medical_notes,
            documents: $allocation->documents,
            createdAt: $allocation->created_at?->toISOString(),
            updatedAt: $allocation->updated_at?->toISOString(),
        );
    }

    public function getFullLocation(): string
    {
        return "{$this->hostelName} - Room {$this->roomNumber}, Bed {$this->bedNumber}";
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
