<?php

declare(strict_types=1);

namespace App\Domain\Transport\Entities;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Transport\ValueObjects\RouteId;
use App\Domain\Transport\ValueObjects\RouteStatus;

final class Route extends Entity
{
    public function __construct(
        public readonly RouteId $id,
        public readonly string $tenant_id,
        public readonly string $route_number,
        public readonly string $route_name,
        public readonly string $description,
        public readonly string $start_location,
        public readonly string $end_location,
        public readonly float $distance_km,
        public readonly int $estimated_time_minutes,
        public readonly string $vehicle_id,
        public readonly ?string $driver_id,
        public readonly RouteStatus $status,
        public readonly string $morning_start_time,
        public readonly string $evening_start_time,
        public readonly array $stops,
        public readonly int $total_students,
        public readonly int $monthly_charge,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? RouteId::generate(),
            tenant_id: $data['tenant_id'],
            route_number: $data['route_number'],
            route_name: $data['route_name'],
            description: $data['description'] ?? '',
            start_location: $data['start_location'],
            end_location: $data['end_location'],
            distance_km: $data['distance_km'] ?? 0,
            estimated_time_minutes: $data['estimated_time_minutes'] ?? 60,
            vehicle_id: $data['vehicle_id'],
            driver_id: $data['driver_id'] ?? null,
            status: new RouteStatus(RouteStatus::ACTIVE),
            morning_start_time: $data['morning_start_time'] ?? '07:00',
            evening_start_time: $data['evening_start_time'] ?? '14:00',
            stops: $data['stops'] ?? [],
            total_students: 0,
            monthly_charge: $data['monthly_charge'] ?? 0,
        );
    }

    public function update(array $data): void
    {
        if (isset($data['route_name'])) {
            $this->route_name = $data['route_name'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
        if (isset($data['start_location'])) {
            $this->start_location = $data['start_location'];
        }
        if (isset($data['end_location'])) {
            $this->end_location = $data['end_location'];
        }
        if (isset($data['distance_km'])) {
            $this->distance_km = $data['distance_km'];
        }
        if (isset($data['estimated_time_minutes'])) {
            $this->estimated_time_minutes = $data['estimated_time_minutes'];
        }
        if (isset($data['vehicle_id'])) {
            $this->vehicle_id = $data['vehicle_id'];
        }
        if (isset($data['driver_id'])) {
            $this->driver_id = $data['driver_id'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'] instanceof RouteStatus ? $data['status'] : new RouteStatus($data['status']);
        }
        if (isset($data['morning_start_time'])) {
            $this->morning_start_time = $data['morning_start_time'];
        }
        if (isset($data['evening_start_time'])) {
            $this->evening_start_time = $data['evening_start_time'];
        }
        if (isset($data['stops'])) {
            $this->stops = $data['stops'];
        }
        if (isset($data['monthly_charge'])) {
            $this->monthly_charge = $data['monthly_charge'];
        }
    }

    public function addStop(array $stop): void
    {
        $this->stops[] = $stop;
        usort($this->stops, fn ($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
    }

    public function removeStop(int $index): void
    {
        if (isset($this->stops[$index])) {
            array_splice($this->stops, $index, 1);
        }
    }

    public function assignVehicle(string $vehicleId): void
    {
        $this->vehicle_id = $vehicleId;
    }

    public function assignDriver(string $driverId): void
    {
        $this->driver_id = $driverId;
    }

    public function suspend(): void
    {
        $this->status = new RouteStatus(RouteStatus::SUSPENDED);
    }

    public function activate(): void
    {
        $this->status = new RouteStatus(RouteStatus::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function getStopPoints(): array
    {
        return array_column($this->stops, 'name');
    }
}
