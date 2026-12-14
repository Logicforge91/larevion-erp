<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\UpdateEmployeeSalaryStructureCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;
use App\Domain\Payroll\ValueObjects\PayFrequency;

final class UpdateEmployeeSalaryStructureHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateEmployeeSalaryStructureCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $structure = $this->repository->findByIdOrFail($command->structureId);

        if ($command->tenantId !== $structure->tenant_id) {
            throw new \InvalidArgumentException('Salary structure does not belong to this tenant');
        }

        $structure->updateDetails([
            'pay_frequency' => $command->payFrequency ? new PayFrequency($command->payFrequency) : null,
            'basic_salary' => $command->basicSalary,
            'components' => $command->components,
            'effective_to' => $command->effectiveTo,
            'is_active' => $command->isActive,
        ]);

        $this->repository->save($structure);
    }
}
