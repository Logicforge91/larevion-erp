<?php

declare(strict_types=1);

namespace App\Application\Transport\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Transport\Entities\Route;

final class RouteDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $routeNumber,
        public readonly string $routeName,
        public readonly string $description,
        public readonly string $startLocation,
        public readonly string $endLocation,
        public readonly float $distanceKm,
        public readonly int $estimatedTimeMinutes,
        public readonly string $vehicleId,
        public readonly ?string $driverId,
        public readonly string $status,
        public readonly string $morningStartTime,
        public readonly string $eveningStartTime,
        public readonly array $stops,
        public readonly int $totalStudents,
        public readonly int $monthlyCharge,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            routeNumber: $data['route_number'],
            routeName: $data['route_name'],
            description: $data['description'],
            startLocation: $data['start_location'],
            endLocation: $data['end_location'],
            distanceKm: $data['distance_km'],
            estimatedTimeMinutes: $data['estimated_time_minutes'],
            vehicleId: $data['vehicle_id'],
            driverId: $data['driver_id'] ?? null,
            status: $data['status'],
            morningStartTime: $data['morning_start_time'],
            eveningStartTime: $data['evening_start_time'],
            stops: $data['stops'] ?? [],
            totalStudents: $data['total_students'],
            monthlyCharge: $data['monthly_charge'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Route $route): self
    {
        return new self(
            id: $route->id->value,
            tenantId: $route->tenant_id,
            routeNumber: $route->route_number,
            routeName: $route->route_name,
            description: $route->description,
            startLocation: $route->start_location,
            endLocation: $route->end_location,
            distanceKm: $route->distance_km,
            estimatedTimeMinutes: $route->estimated_time_minutes,
            vehicleId: $route->vehicle_id,
            driverId: $route->driver_id,
            status: $route->status->value,
            morningStartTime: $route->morning_start_time,
            eveningStartTime: $route->evening_start_time,
            stops: $route->stops,
            totalStudents: $route->total_students,
            monthlyCharge: $route->monthly_charge,
            createdAt: $route->created_at?->toISOString(),
            updatedAt: $route->updated_at?->toISOString(),
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getStopCount(): int
    {
        return count($this->stops);
    }
}
