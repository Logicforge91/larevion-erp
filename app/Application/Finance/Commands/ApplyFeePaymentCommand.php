<?php

declare(strict_types=1);

namespace App\Application\Finance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class ApplyFeePaymentCommand implements Command
{
    public function __construct(
        public string $invoiceId,
        public int $amount,
    ) {}
}
