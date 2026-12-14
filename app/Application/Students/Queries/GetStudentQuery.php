<?php

declare(strict_types=1);

namespace App\Application\Students\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class GetStudentQuery implements Query
{
    public function __construct(
        public string $studentId,
    ) {}
}
