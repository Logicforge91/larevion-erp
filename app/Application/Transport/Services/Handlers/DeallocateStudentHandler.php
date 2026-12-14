<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\DeallocateStudentCommand;
use App\Domain\Transport\Repositories\TransportAllocationRepository;

final class DeallocateStudentHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly TransportAllocationRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof DeallocateStudentCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $allocation = $this->repository->findByIdOrFail($command->allocationId);

        if ($command->tenantId !== $allocation->tenant_id) {
            throw new \InvalidArgumentException('Allocation does not belong to this tenant');
        }

        if (! $allocation->is_active) {
            throw new \DomainException('Allocation is already deactivated');
        }

        $allocation->deallocate($command->endDate);

        $this->repository->save($allocation);
    }
}
