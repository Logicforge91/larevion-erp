<?php

declare(strict_types=1);

namespace App\Application\Academics\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListAcademicClassesQuery implements Query
{
    public function __construct(
        public string $academicTermId,
    ) {}
}
