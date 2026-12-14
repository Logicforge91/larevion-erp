<?php

declare(strict_types=1);

namespace App\Application\Students\Services;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Students\DTOs\StudentDTO;
use App\Application\Students\Queries\GetStudentQuery;
use App\Application\Students\Queries\ListStudentsQuery;
use App\Domain\Students\Repositories\StudentRepository;
use App\Domain\Students\ValueObjects\StudentId;
use App\Domain\Students\ValueObjects\StudentStatus;

final class StudentQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private StudentRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetStudentQuery => $this->getStudent($query),
            $query instanceof ListStudentsQuery => $this->listStudents($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getStudent(GetStudentQuery $query): StudentDTO
    {
        $student = $this->repository->findByIdOrFail(new StudentId($query->studentId));

        return StudentDTO::fromEntity($student);
    }

    /**
     * @return StudentDTO[]
     */
    private function listStudents(ListStudentsQuery $query): array
    {
        if ($query->status) {
            $students = $this->repository->findByStatus(
                $query->tenantId,
                new StudentStatus($query->status)
            );
        } elseif ($query->classId) {
            $students = $this->repository->findByClass($query->tenantId, $query->classId);
        } elseif ($query->sectionId) {
            $students = $this->repository->findBySection($query->tenantId, $query->sectionId);
        } else {
            $students = $this->repository->findByTenant($query->tenantId);
        }

        return array_map(
            StudentDTO::fromEntity(...),
            $students
        );
    }
}
