<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\CreateSalaryComponentCommand;
use App\Application\Payroll\DTOs\SalaryComponentDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Entities\SalaryComponent;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;

final class CreateSalaryComponentHandler implements CommandHandler
{
    public function __construct(
        private readonly SalaryComponentRepository $repository,
    ) {}

    public function handle(CreateSalaryComponentCommand $command): SalaryComponentDTO
    {
        $component = SalaryComponent::create([
            'tenant_id' => $command->tenantId,
            'code' => $command->code,
            'name' => $command->name,
            'description' => $command->description,
            'type' => $command->type,
            'is_taxable' => $command->isTaxable,
            'is_statutory' => $command->isStatutory,
            'display_order' => $command->displayOrder,
            'is_active' => true,
        ]);

        $this->repository->save($component);

        return SalaryComponentDTO::fromEntity($component);
    }
}
