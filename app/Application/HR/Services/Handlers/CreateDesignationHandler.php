<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\CreateDesignationCommand;
use App\Application\HR\DTOs\DesignationDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Designation;
use App\Domain\HR\Repositories\DesignationRepository;

final class CreateDesignationHandler implements CommandHandler
{
    public function __construct(
        private readonly DesignationRepository $designationRepository,
    ) {}

    public function handle(CreateDesignationCommand $command): DesignationDTO
    {
        $designation = Designation::create([
            'tenant_id' => $command->tenantId,
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'grade' => $command->grade,
            'min_salary' => $command->minSalary,
            'max_salary' => $command->maxSalary,
            'is_active' => true,
        ]);

        $this->designationRepository->save($designation);

        return DesignationDTO::fromEntity($designation);
    }
}
