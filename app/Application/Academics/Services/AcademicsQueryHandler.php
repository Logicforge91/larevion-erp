<?php

declare(strict_types=1);

namespace App\Application\Academics\Services;

use App\Application\Academics\DTOs\AcademicClassDTO;
use App\Application\Academics\DTOs\AcademicTermDTO;
use App\Application\Academics\DTOs\AcademicYearDTO;
use App\Application\Academics\DTOs\SubjectDTO;
use App\Application\Academics\Queries\GetAcademicYearQuery;
use App\Application\Academics\Queries\ListAcademicClassesQuery;
use App\Application\Academics\Queries\ListAcademicTermsQuery;
use App\Application\Academics\Queries\ListAcademicYearsQuery;
use App\Application\Academics\Queries\ListSubjectsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Academics\Repositories\AcademicClassRepository;
use App\Domain\Academics\Repositories\AcademicTermRepository;
use App\Domain\Academics\Repositories\AcademicYearRepository;
use App\Domain\Academics\Repositories\SubjectRepository;
use App\Domain\Academics\ValueObjects\AcademicYearId;

final class AcademicsQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private AcademicYearRepository $yearRepository,
        private AcademicTermRepository $termRepository,
        private AcademicClassRepository $classRepository,
        private SubjectRepository $subjectRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetAcademicYearQuery => $this->getAcademicYear($query),
            $query instanceof ListAcademicYearsQuery => $this->listAcademicYears($query),
            $query instanceof ListAcademicTermsQuery => $this->listAcademicTerms($query),
            $query instanceof ListAcademicClassesQuery => $this->listAcademicClasses($query),
            $query instanceof ListSubjectsQuery => $this->listSubjects($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getAcademicYear(GetAcademicYearQuery $query): AcademicYearDTO
    {
        $year = $this->yearRepository->findByIdOrFail(new AcademicYearId($query->academicYearId));

        return AcademicYearDTO::fromEntity($year);
    }

    /**
     * @return AcademicYearDTO[]
     */
    private function listAcademicYears(ListAcademicYearsQuery $query): array
    {
        $years = $this->yearRepository->findByTenant($query->tenantId);

        return array_map(AcademicYearDTO::fromEntity(...), $years);
    }

    /**
     * @return AcademicTermDTO[]
     */
    private function listAcademicTerms(ListAcademicTermsQuery $query): array
    {
        $terms = $this->termRepository->findByAcademicYear($query->academicYearId);

        return array_map(AcademicTermDTO::fromEntity(...), $terms);
    }

    /**
     * @return AcademicClassDTO[]
     */
    private function listAcademicClasses(ListAcademicClassesQuery $query): array
    {
        $classes = $this->classRepository->findByAcademicTerm($query->academicTermId);

        return array_map(AcademicClassDTO::fromEntity(...), $classes);
    }

    /**
     * @return SubjectDTO[]
     */
    private function listSubjects(ListSubjectsQuery $query): array
    {
        $subjects = $this->subjectRepository->findActiveByTenant($query->tenantId);

        return array_map(SubjectDTO::fromEntity(...), $subjects);
    }
}
