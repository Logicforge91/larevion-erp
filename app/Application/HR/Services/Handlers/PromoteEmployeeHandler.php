<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\PromoteEmployeeCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Events\EmployeePromoted;
use App\Domain\HR\Repositories\DesignationRepository;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\DesignationId;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\Shared\Kernel\DomainEventBus;

final class PromoteEmployeeHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly DesignationRepository $designationRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof PromoteEmployeeCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $employee = $this->employeeRepository->findByIdOrFail(new EmployeeId($command->employeeId));

        if ($command->tenantId !== $employee->tenant_id) {
            throw new \InvalidArgumentException('Employee does not belong to this tenant');
        }

        $newDesignation = $this->designationRepository->findByIdOrFail(new DesignationId($command->newDesignationId));

        if ($newDesignation->tenant_id !== $command->tenantId) {
            throw new \InvalidArgumentException('Designation does not belong to this tenant');
        }

        $oldDesignationId = $employee->designation_id;
        $oldSalary = $employee->basic_salary;

        $employee->promote($command->newDesignationId, $command->newSalary);

        $this->employeeRepository->save($employee);

        $this->eventBus->dispatch(new EmployeePromoted(
            employeeId: $employee->id->value,
            tenantId: $employee->tenant_id,
            oldDesignationId: $oldDesignationId,
            newDesignationId: $command->newDesignationId,
            oldSalary: $oldSalary,
            newSalary: $command->newSalary,
        ));
    }
}
