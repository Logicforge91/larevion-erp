<?php

declare(strict_types=1);

namespace App\Application\Tenancy\Services;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Tenancy\DTOs\TenantDTO;
use App\Application\Tenancy\Queries\FindTenantByDomainQuery;
use App\Application\Tenancy\Queries\GetTenantQuery;
use App\Domain\Tenancy\Repositories\TenantRepository;
use App\Domain\Tenancy\ValueObjects\DomainName;
use App\Domain\Tenancy\ValueObjects\TenantId;

final class TenantQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private TenantRepository $tenantRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetTenantQuery => $this->getTenant($query),
            $query instanceof FindTenantByDomainQuery => $this->findByDomain($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getTenant(GetTenantQuery $query): TenantDTO
    {
        $tenant = $this->tenantRepository->findByIdOrFail(new TenantId($query->tenantId));

        return TenantDTO::fromEntity($tenant);
    }

    private function findByDomain(FindTenantByDomainQuery $query): ?TenantDTO
    {
        $tenant = $this->tenantRepository->findByDomain(new DomainName($query->domain));

        return $tenant ? TenantDTO::fromEntity($tenant) : null;
    }
}
