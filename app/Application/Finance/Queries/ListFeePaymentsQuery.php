<?php

declare(strict_types=1);

namespace App\Application\Finance\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListFeePaymentsQuery implements Query
{
    public function __construct(
        public string $tenantId,
        public ?string $studentId = null,
        public ?string $invoiceId = null,
        public ?string $status = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
    ) {}
}
