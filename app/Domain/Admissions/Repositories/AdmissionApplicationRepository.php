<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Repositories;

use App\Domain\Admissions\AdmissionApplication;
use App\Domain\Admissions\ValueObjects\ApplicationId;
use App\Domain\Admissions\ValueObjects\ApplicationStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AdmissionApplication>
 */
interface AdmissionApplicationRepository extends Repository
{
    public function findById(ApplicationId $id): ?AdmissionApplication;

    public function findByIdOrFail(ApplicationId $id): AdmissionApplication;

    /**
     * @return AdmissionApplication[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return AdmissionApplication[]
     */
    public function findByStatus(string $tenantId, ApplicationStatus $status): array;

    /**
     * @return AdmissionApplication[]
     */
    public function findByEmail(string $tenantId, string $email): array;

    /**
     * @return AdmissionApplication[]
     */
    public function findPendingByTenant(string $tenantId): array;
}
