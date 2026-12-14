<?php

declare(strict_types=1);

namespace App\Domain\Transport\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Transport\Entities\Vehicle;
use App\Domain\Transport\ValueObjects\VehicleId;
use App\Domain\Transport\ValueObjects\VehicleStatus;
use App\Domain\Transport\ValueObjects\VehicleType;

/**
 * @extends Repository<Vehicle>
 */
interface VehicleRepository extends Repository
{
    public function findById(VehicleId $id): ?Vehicle;

    public function findByIdOrFail(VehicleId $id): Vehicle;

    public function findByRegistrationNumber(string $tenantId, string $registrationNumber): ?Vehicle;

    /**
     * @return Vehicle[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Vehicle[]
     */
    public function findByStatus(string $tenantId, VehicleStatus $status): array;

    /**
     * @return Vehicle[]
     */
    public function findByType(string $tenantId, VehicleType $type): array;

    /**
     * @return Vehicle[]
     */
    public function findActiveVehicles(string $tenantId): array;
}
