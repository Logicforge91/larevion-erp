<?php

declare(strict_types=1);

namespace App\Domain\Transport\Entities;

use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class TransportAllocation extends Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenant_id,
        public readonly string $student_id,
        public readonly string $student_name,
        public readonly string $route_id,
        public readonly string $route_name,
        public readonly string $pickup_point,
        public readonly string $pickup_time,
        public readonly string $drop_point,
        public readonly string $drop_time,
        public readonly string $allocation_start_date,
        public readonly ?string $allocation_end_date,
        public readonly int $monthly_charge,
        public readonly bool $is_active,
        public readonly array $guardian_contacts,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? Str::uuid()->toString(),
            tenant_id: $data['tenant_id'],
            student_id: $data['student_id'],
            student_name: $data['student_name'],
            route_id: $data['route_id'],
            route_name: $data['route_name'],
            pickup_point: $data['pickup_point'],
            pickup_time: $data['pickup_time'],
            drop_point: $data['drop_point'] ?? $data['pickup_point'],
            drop_time: $data['drop_time'] ?? $data['pickup_time'],
            allocation_start_date: $data['allocation_start_date'] ?? Carbon::today()->toDateString(),
            allocation_end_date: $data['allocation_end_date'] ?? null,
            monthly_charge: $data['monthly_charge'] ?? 0,
            is_active: true,
            guardian_contacts: $data['guardian_contacts'] ?? [],
        );
    }

    public function update(array $data): void
    {
        if (isset($data['pickup_point'])) {
            $this->pickup_point = $data['pickup_point'];
        }
        if (isset($data['pickup_time'])) {
            $this->pickup_time = $data['pickup_time'];
        }
        if (isset($data['drop_point'])) {
            $this->drop_point = $data['drop_point'];
        }
        if (isset($data['drop_time'])) {
            $this->drop_time = $data['drop_time'];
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
    }

    public function deallocate(string $endDate): void
    {
        $this->allocation_end_date = $endDate;
        $this->is_active = false;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function getPickupDetails(): array
    {
        return [
            'point' => $this->pickup_point,
            'time' => $this->pickup_time,
        ];
    }

    public function getDropDetails(): array
    {
        return [
            'point' => $this->drop_point,
            'time' => $this->drop_time,
        ];
    }
}
