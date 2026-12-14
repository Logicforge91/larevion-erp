<?php

declare(strict_types=1);

namespace App\Application\Admissions\Services;

use App\Application\Admissions\DTOs\AdmissionApplicationDTO;
use App\Application\Admissions\Queries\GetAdmissionApplicationQuery;
use App\Application\Admissions\Queries\ListAdmissionApplicationsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Admissions\Repositories\AdmissionApplicationRepository;
use App\Domain\Admissions\ValueObjects\ApplicationId;
use App\Domain\Admissions\ValueObjects\ApplicationStatus;

final class AdmissionApplicationQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private AdmissionApplicationRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetAdmissionApplicationQuery => $this->getApplication($query),
            $query instanceof ListAdmissionApplicationsQuery => $this->listApplications($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getApplication(GetAdmissionApplicationQuery $query): AdmissionApplicationDTO
    {
        $application = $this->repository->findByIdOrFail(new ApplicationId($query->applicationId));

        return AdmissionApplicationDTO::fromEntity($application);
    }

    /**
     * @return AdmissionApplicationDTO[]
     */
    private function listApplications(ListAdmissionApplicationsQuery $query): array
    {
        if ($query->status) {
            $applications = $this->repository->findByStatus(
                $query->tenantId,
                new ApplicationStatus($query->status)
            );
        } else {
            $applications = $this->repository->findByTenant($query->tenantId);
        }

        return array_map(
            AdmissionApplicationDTO::fromEntity(...),
            $applications
        );
    }
}
