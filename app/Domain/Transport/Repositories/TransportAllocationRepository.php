<?php

declare(strict_types=1);

namespace App\Domain\Transport\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Transport\Entities\TransportAllocation;

/**
 * @extends Repository<TransportAllocation>
 */
interface TransportAllocationRepository extends Repository
{
    public function findById(string $id): ?TransportAllocation;

    public function findByIdOrFail(string $id): TransportAllocation;

    public function findByStudent(string $studentId): ?TransportAllocation;

    /**
     * @return TransportAllocation[]
     */
    public function findByRoute(string $routeId): array;

    /**
     * @return TransportAllocation[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return TransportAllocation[]
     */
    public function findActiveByTenant(string $tenantId): array;

    /**
     * @return TransportAllocation[]
     */
    public function findActiveByRoute(string $routeId): array;
}
