<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Repositories;

use App\Domain\Hostel\Entities\Hostel;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\HostelType;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Hostel>
 */
interface HostelRepository extends Repository
{
    public function findById(HostelId $id): ?Hostel;

    public function findByIdOrFail(HostelId $id): Hostel;

    public function findByCode(string $tenantId, string $code): ?Hostel;

    /**
     * @return Hostel[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Hostel[]
     */
    public function findActiveHostels(string $tenantId): array;

    /**
     * @return Hostel[]
     */
    public function findByType(string $tenantId, HostelType $type): array;

    public function findByWarden(string $wardenId): ?Hostel;
}
