<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\CreatePayrollRunCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Entities\PayrollRun;
use App\Domain\Payroll\Repositories\PayrollRunRepository;

final class CreatePayrollRunHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly PayrollRunRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreatePayrollRunCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $run = PayrollRun::create([
            'tenant_id' => $command->tenantId,
            'name' => $command->name,
            'period_start' => $command->periodStart,
            'period_end' => $command->periodEnd,
            'employee_ids' => $command->employeeIds,
        ]);

        $this->repository->save($run);
    }
}
