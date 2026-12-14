<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\CreateEmployeeSalaryStructureCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Entities\EmployeeSalaryStructure;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;

final class CreateEmployeeSalaryStructureHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateEmployeeSalaryStructureCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        // Deactivate existing active structure for this employee
        $existing = $this->repository->findByEmployee($command->employeeId);
        if ($existing && $existing->is_active) {
            $existing->updateDetails(['is_active' => false]);
            $this->repository->save($existing);
        }

        $structure = EmployeeSalaryStructure::create([
            'tenant_id' => $command->tenantId,
            'employee_id' => $command->employeeId,
            'pay_frequency' => $command->payFrequency,
            'basic_salary' => $command->basicSalary,
            'components' => $command->components,
            'effective_from' => $command->effectiveFrom,
            'effective_to' => $command->effectiveTo,
            'is_active' => true,
        ]);

        $this->repository->save($structure);
    }
}
