<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\CreateDesignationCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Designation;
use App\Domain\HR\Repositories\DesignationRepository;

final class CreateDesignationHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly DesignationRepository $designationRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateDesignationCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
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
    }
}
