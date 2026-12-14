<?php

declare(strict_types=1);

namespace App\Application\Transport\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Transport\Entities\TransportAllocation;

final class TransportAllocationDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $studentName,
        public readonly string $routeId,
        public readonly string $routeName,
        public readonly string $pickupPoint,
        public readonly string $pickupTime,
        public readonly string $dropPoint,
        public readonly string $dropTime,
        public readonly string $allocationStartDate,
        public readonly ?string $allocationEndDate,
        public readonly int $monthlyCharge,
        public readonly bool $isActive,
        public readonly array $guardianContacts,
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
            routeId: $data['route_id'],
            routeName: $data['route_name'],
            pickupPoint: $data['pickup_point'],
            pickupTime: $data['pickup_time'],
            dropPoint: $data['drop_point'],
            dropTime: $data['drop_time'],
            allocationStartDate: $data['allocation_start_date'],
            allocationEndDate: $data['allocation_end_date'] ?? null,
            monthlyCharge: $data['monthly_charge'],
            isActive: (bool) $data['is_active'],
            guardianContacts: $data['guardian_contacts'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(TransportAllocation $allocation): self
    {
        return new self(
            id: $allocation->id,
            tenantId: $allocation->tenant_id,
            studentId: $allocation->student_id,
            studentName: $allocation->student_name,
            routeId: $allocation->route_id,
            routeName: $allocation->route_name,
            pickupPoint: $allocation->pickup_point,
            pickupTime: $allocation->pickup_time,
            dropPoint: $allocation->drop_point,
            dropTime: $allocation->drop_time,
            allocationStartDate: $allocation->allocation_start_date,
            allocationEndDate: $allocation->allocation_end_date,
            monthlyCharge: $allocation->monthly_charge,
            isActive: $allocation->is_active,
            guardianContacts: $allocation->guardian_contacts,
            createdAt: $allocation->created_at?->toISOString(),
            updatedAt: $allocation->updated_at?->toISOString(),
        );
    }

    public function getPickupDetails(): array
    {
        return [
            'point' => $this->pickupPoint,
            'time' => $this->pickupTime,
        ];
    }
}
