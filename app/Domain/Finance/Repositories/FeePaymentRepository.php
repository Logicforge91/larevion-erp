<?php

declare(strict_types=1);

namespace App\Domain\Finance\Repositories;

use App\Domain\Finance\FeePayment;
use App\Domain\Finance\ValueObjects\PaymentId;
use App\Domain\Finance\ValueObjects\PaymentStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<FeePayment>
 */
interface FeePaymentRepository extends Repository
{
    public function findById(PaymentId $id): ?FeePayment;

    public function findByIdOrFail(PaymentId $id): FeePayment;

    public function findByPaymentNumber(string $tenantId, string $paymentNumber): ?FeePayment;

    /**
     * @return FeePayment[]
     */
    public function findByInvoice(string $invoiceId): array;

    /**
     * @return FeePayment[]
     */
    public function findByStudent(string $studentId): array;

    /**
     * @return FeePayment[]
     */
    public function findByStatus(string $tenantId, PaymentStatus $status): array;

    /**
     * @return FeePayment[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array;
}
