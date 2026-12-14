<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\UpdateDesignationCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\DesignationRepository;
use App\Domain\HR\ValueObjects\DesignationId;

final class UpdateDesignationHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly DesignationRepository $designationRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateDesignationCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $designation = $this->designationRepository->findByIdOrFail(new DesignationId($command->designationId));

        if ($command->tenantId !== $designation->tenant_id) {
            throw new \InvalidArgumentException('Designation does not belong to this tenant');
        }

        $designation->update([
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'grade' => $command->grade,
            'min_salary' => $command->minSalary,
            'max_salary' => $command->maxSalary,
            'is_active' => $command->isActive,
        ]);

        $this->designationRepository->save($designation);
    }
}
