<?php

declare(strict_types=1);

namespace App\Domain\Finance\Repositories;

use App\Domain\Finance\FeeInvoice;
use App\Domain\Finance\ValueObjects\InvoiceId;
use App\Domain\Finance\ValueObjects\InvoiceStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<FeeInvoice>
 */
interface FeeInvoiceRepository extends Repository
{
    public function findById(InvoiceId $id): ?FeeInvoice;

    public function findByIdOrFail(InvoiceId $id): FeeInvoice;

    public function findByInvoiceNumber(string $tenantId, string $invoiceNumber): ?FeeInvoice;

    /**
     * @return FeeInvoice[]
     */
    public function findByStudent(string $studentId): array;

    /**
     * @return FeeInvoice[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return FeeInvoice[]
     */
    public function findByStatus(string $tenantId, InvoiceStatus $status): array;

    /**
     * @return FeeInvoice[]
     */
    public function findOverdueByTenant(string $tenantId): array;

    /**
     * @return FeeInvoice[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array;
}
