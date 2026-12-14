<?php

declare(strict_types=1);

namespace App\Application\Finance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateFeeInvoiceCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $studentId,
        public string $invoiceNumber,
        public int $totalAmount,
        public string $issueDate,
        public string $dueDate,
        public array $items = [],
        public ?string $notes = null,
    ) {}
}
