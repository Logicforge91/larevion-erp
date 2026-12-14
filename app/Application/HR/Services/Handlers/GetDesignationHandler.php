<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\DesignationDTO;
use App\Application\HR\Queries\GetDesignationQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Designation;
use App\Domain\HR\Repositories\DesignationRepository;
use App\Domain\HR\ValueObjects\DesignationId;
use App\Domain\Shared\Kernel\EntityNotFoundException;

final class GetDesignationHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly DesignationRepository $designationRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetDesignationQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $designation = $this->designationRepository->findByIdOrFail(new DesignationId($query->designationId));

        if ($query->tenantId !== $designation->tenant_id) {
            throw new EntityNotFoundException(Designation::class, $query->designationId);
        }

        return DesignationDTO::fromEntity($designation);
    }
}
