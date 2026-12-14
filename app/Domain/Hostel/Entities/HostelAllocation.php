<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Entities;

use App\Domain\Hostel\ValueObjects\AllocationStatus;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class HostelAllocation extends Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenant_id,
        public readonly string $student_id,
        public readonly string $student_name,
        public readonly string $hostel_id,
        public readonly string $hostel_name,
        public readonly string $room_id,
        public readonly string $room_number,
        public readonly string $bed_number,
        public readonly AllocationStatus $status,
        public readonly string $allocation_start_date,
        public readonly ?string $allocation_end_date,
        public readonly int $monthly_charge,
        public readonly int $security_deposit,
        public readonly int $total_paid,
        public readonly array $guardian_contacts,
        public readonly ?string $medical_notes,
        public readonly array $documents,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? Str::uuid()->toString(),
            tenant_id: $data['tenant_id'],
            student_id: $data['student_id'],
            student_name: $data['student_name'],
            hostel_id: $data['hostel_id'],
            hostel_name: $data['hostel_name'],
            room_id: $data['room_id'],
            room_number: $data['room_number'],
            bed_number: $data['bed_number'],
            status: new AllocationStatus(AllocationStatus::ACTIVE),
            allocation_start_date: $data['allocation_start_date'] ?? Carbon::today()->toDateString(),
            allocation_end_date: $data['allocation_end_date'] ?? null,
            monthly_charge: $data['monthly_charge'] ?? 0,
            security_deposit: $data['security_deposit'] ?? 0,
            total_paid: 0,
            guardian_contacts: $data['guardian_contacts'] ?? [],
            medical_notes: $data['medical_notes'] ?? null,
            documents: $data['documents'] ?? [],
        );
    }

    public function update(array $data): void
    {
        if (isset($data['bed_number'])) {
            $this->bed_number = $data['bed_number'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'] instanceof AllocationStatus ? $data['status'] : new AllocationStatus($data['status']);
        }
        if (isset($data['allocation_end_date'])) {
            $this->allocation_end_date = $data['allocation_end_date'];
        }
        if (isset($data['monthly_charge'])) {
            $this->monthly_charge = $data['monthly_charge'];
        }
        if (isset($data['guardian_contacts'])) {
            $this->guardian_contacts = $data['guardian_contacts'];
        }
        if (isset($data['medical_notes'])) {
            $this->medical_notes = $data['medical_notes'];
        }
        if (isset($data['documents'])) {
            $this->documents = $data['documents'];
        }
    }

    public function payFee(int $amount): void
    {
        $this->total_paid += $amount;
    }

    public function vacate(string $endDate): void
    {
        $this->allocation_end_date = $endDate;
        $this->status = new AllocationStatus(AllocationStatus::COMPLETED);
    }

    public function suspend(): void
    {
        $this->status = new AllocationStatus(AllocationStatus::SUSPENDED);
    }

    public function activate(): void
    {
        $this->status = new AllocationStatus(AllocationStatus::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function getOutstandingAmount(): int
    {
        // Calculate months from start to end date (or today if active)
        $start = Carbon::parse($this->allocation_start_date);
        $end = $this->allocation_end_date ? Carbon::parse($this->allocation_end_date) : Carbon::today();
        $months = $start->diffInMonths($end);
        if ($months === 0) {
            $months = 1;
        }

        $totalExpected = $this->monthly_charge * $months + $this->security_deposit;

        return max(0, $totalExpected - $this->total_paid);
    }

    public function getFullLocation(): string
    {
        return "{$this->hostel_name} - Room {$this->room_number}, Bed {$this->bed_number}";
    }
}
