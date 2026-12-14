<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\TerminateEmployeeCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Events\EmployeeTerminated;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\Shared\Kernel\DomainEventBus;
use Illuminate\Support\Carbon;

final class TerminateEmployeeHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof TerminateEmployeeCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $employee = $this->employeeRepository->findByIdOrFail(new EmployeeId($command->employeeId));

        if ($command->tenantId !== $employee->tenant_id) {
            throw new \InvalidArgumentException('Employee does not belong to this tenant');
        }

        $employee->terminate($command->reason, Carbon::parse($command->terminationDate));

        $this->employeeRepository->save($employee);

        $this->eventBus->dispatch(new EmployeeTerminated(
            employeeId: $employee->id->value,
            tenantId: $employee->tenant_id,
            employeeNumber: $employee->employee_number,
            reason: $command->reason,
        ));
    }
}
