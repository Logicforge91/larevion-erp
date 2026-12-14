<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Tenancy\Tenant;
use App\Domain\Tenancy\ValueObjects\DomainName;
use App\Domain\Tenancy\ValueObjects\TenantId;

interface TenantRepository extends Repository
{
    public function findByDomain(DomainName $domain): ?Tenant;

    public function findByDomainOrFail(DomainName $domain): Tenant;

    public function existsByDomain(DomainName $domain): bool;

    public function findById(TenantId $id): ?Tenant;

    public function findByIdOrFail(TenantId $id): Tenant;

    /**
     * @return Tenant[]
     */
    public function findActive(): array;

    /**
     * @return Tenant[]
     */
    public function findByStatus(string $status): array;
}
