<?php

declare(strict_types=1);

namespace App\Domain\Students\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Students\Student;
use App\Domain\Students\ValueObjects\StudentId;
use App\Domain\Students\ValueObjects\StudentStatus;

/**
 * @extends Repository<Student>
 */
interface StudentRepository extends Repository
{
    public function findById(StudentId $id): ?Student;

    public function findByIdOrFail(StudentId $id): Student;

    public function findByAdmissionNumber(string $tenantId, string $admissionNumber): ?Student;

    public function findByAdmissionNumberOrFail(string $tenantId, string $admissionNumber): Student;

    public function findByUserId(string $userId): ?Student;

    /**
     * @return Student[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Student[]
     */
    public function findByStatus(string $tenantId, StudentStatus $status): array;

    /**
     * @return Student[]
     */
    public function findByClass(string $tenantId, string $classId): array;

    /**
     * @return Student[]
     */
    public function findBySection(string $tenantId, string $sectionId): array;

    public function existsByAdmissionNumber(string $tenantId, string $admissionNumber): bool;
}
