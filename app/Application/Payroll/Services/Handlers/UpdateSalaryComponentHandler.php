<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\UpdateSalaryComponentCommand;
use App\Application\Payroll\DTOs\SalaryComponentDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;
use App\Domain\Payroll\ValueObjects\SalaryComponentType;

final class UpdateSalaryComponentHandler implements CommandHandler
{
    public function __construct(
        private readonly SalaryComponentRepository $repository,
    ) {}

    public function handle(UpdateSalaryComponentCommand $command): SalaryComponentDTO
    {
        $component = $this->repository->findByIdOrFail($command->componentId);

        if ($command->tenantId !== $component->tenant_id) {
            throw new \InvalidArgumentException('Salary component does not belong to this tenant');
        }

        $component->update([
            'name' => $command->name,
            'description' => $command->description,
            'type' => $command->type ? new SalaryComponentType($command->type) : null,
            'is_taxable' => $command->isTaxable,
            'is_statutory' => $command->isStatutory,
            'display_order' => $command->displayOrder,
            'is_active' => $command->isActive,
        ]);

        $this->repository->save($component);

        return SalaryComponentDTO::fromEntity($component);
    }
}
