<?php

declare(strict_types=1);

namespace App\Application\Tenancy\Services;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Tenancy\Commands\ActivateTenantCommand;
use App\Application\Tenancy\Commands\CreateTenantCommand;
use App\Application\Tenancy\Commands\SuspendTenantCommand;
use App\Application\Tenancy\DTOs\TenantDTO;
use App\Application\Tenancy\Queries\FindTenantByDomainQuery;
use App\Application\Tenancy\Queries\GetTenantQuery;
use App\Domain\Tenancy\Repositories\TenantRepository;
use App\Domain\Tenancy\Tenant;
use App\Domain\Tenancy\ValueObjects\DomainName;
use App\Domain\Tenancy\ValueObjects\TenantId;

final class TenantService extends ApplicationService implements CommandHandler, QueryHandler
{
    public function __construct(
        private TenantRepository $tenantRepository,
    ) {}

    public function handle(mixed $commandOrQuery): mixed
    {
        return match (true) {
            $commandOrQuery instanceof CreateTenantCommand => $this->createTenant($commandOrQuery),
            $commandOrQuery instanceof ActivateTenantCommand => $this->activateTenant($commandOrQuery),
            $commandOrQuery instanceof SuspendTenantCommand => $this->suspendTenant($commandOrQuery),
            $commandOrQuery instanceof GetTenantQuery => $this->getTenant($commandOrQuery),
            $commandOrQuery instanceof FindTenantByDomainQuery => $this->findByDomain($commandOrQuery),
            default => throw new \InvalidArgumentException('Unsupported command or query'),
        };
    }

    private function createTenant(CreateTenantCommand $command): TenantDTO
    {
        return $this->transaction(function () use ($command) {
            $domain = new DomainName($command->domain);

            if ($this->tenantRepository->existsByDomain($domain)) {
                throw new \DomainException('Tenant with this domain already exists');
            }

            $tenant = Tenant::create($command->name, $domain);
            $this->tenantRepository->save($tenant);

            return TenantDTO::fromEntity($tenant);
        });
    }

    private function activateTenant(ActivateTenantCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $tenant = $this->tenantRepository->findByIdOrFail(new TenantId($command->tenantId));
            $tenant->activate();
            $this->tenantRepository->save($tenant);
        });
    }

    private function suspendTenant(SuspendTenantCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $tenant = $this->tenantRepository->findByIdOrFail(new TenantId($command->tenantId));
            $tenant->suspend($command->reason);
            $this->tenantRepository->save($tenant);
        });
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
