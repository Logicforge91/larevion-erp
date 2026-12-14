<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\CreateEmployeeSalaryStructureCommand;
use App\Application\Payroll\DTOs\EmployeeSalaryStructureDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Entities\EmployeeSalaryStructure;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;

final class CreateEmployeeSalaryStructureHandler implements CommandHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    public function handle(CreateEmployeeSalaryStructureCommand $command): EmployeeSalaryStructureDTO
    {
        // Deactivate existing active structure for this employee
        $existing = $this->repository->findByEmployee($command->employeeId);
        if ($existing && $existing->is_active) {
            $existing->update(['is_active' => false]);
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

        return EmployeeSalaryStructureDTO::fromEntity($structure);
    }
}
