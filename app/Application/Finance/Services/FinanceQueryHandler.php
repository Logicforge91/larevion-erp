<?php

declare(strict_types=1);

namespace App\Application\Finance\Services;

use App\Application\Finance\DTOs\ChartOfAccountDTO;
use App\Application\Finance\DTOs\FeeInvoiceDTO;
use App\Application\Finance\DTOs\FeePaymentDTO;
use App\Application\Finance\DTOs\FeeStructureDTO;
use App\Application\Finance\Queries\GetFeeInvoiceQuery;
use App\Application\Finance\Queries\ListChartOfAccountsQuery;
use App\Application\Finance\Queries\ListFeeInvoicesQuery;
use App\Application\Finance\Queries\ListFeePaymentsQuery;
use App\Application\Finance\Queries\ListFeeStructuresQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Finance\Repositories\ChartOfAccountRepository;
use App\Domain\Finance\Repositories\FeeInvoiceRepository;
use App\Domain\Finance\Repositories\FeePaymentRepository;
use App\Domain\Finance\Repositories\FeeStructureRepository;
use App\Domain\Finance\ValueObjects\InvoiceId;
use App\Domain\Finance\ValueObjects\InvoiceStatus;
use App\Domain\Finance\ValueObjects\PaymentStatus;

final class FinanceQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private FeeInvoiceRepository $invoiceRepository,
        private FeePaymentRepository $paymentRepository,
        private FeeStructureRepository $structureRepository,
        private ChartOfAccountRepository $accountRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetFeeInvoiceQuery => $this->getInvoice($query),
            $query instanceof ListFeeInvoicesQuery => $this->listInvoices($query),
            $query instanceof ListFeePaymentsQuery => $this->listPayments($query),
            $query instanceof ListFeeStructuresQuery => $this->listStructures($query),
            $query instanceof ListChartOfAccountsQuery => $this->listAccounts($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getInvoice(GetFeeInvoiceQuery $query): FeeInvoiceDTO
    {
        $invoice = $this->invoiceRepository->findByIdOrFail(new InvoiceId($query->invoiceId));

        return FeeInvoiceDTO::fromEntity($invoice);
    }

    /**
     * @return FeeInvoiceDTO[]
     */
    private function listInvoices(ListFeeInvoicesQuery $query): array
    {
        if ($query->studentId) {
            $invoices = $this->invoiceRepository->findByStudent($query->studentId);
        } elseif ($query->status) {
            $invoices = $this->invoiceRepository->findByStatus(
                $query->tenantId,
                new InvoiceStatus($query->status)
            );
        } elseif ($query->startDate && $query->endDate) {
            $invoices = $this->invoiceRepository->findByDateRange(
                $query->tenantId,
                new \DateTime($query->startDate),
                new \DateTime($query->endDate)
            );
        } else {
            $invoices = $this->invoiceRepository->findByTenant($query->tenantId);
        }

        return array_map(
            FeeInvoiceDTO::fromEntity(...),
            $invoices
        );
    }

    /**
     * @return FeePaymentDTO[]
     */
    private function listPayments(ListFeePaymentsQuery $query): array
    {
        if ($query->studentId) {
            $payments = $this->paymentRepository->findByStudent($query->studentId);
        } elseif ($query->invoiceId) {
            $payments = $this->paymentRepository->findByInvoice($query->invoiceId);
        } elseif ($query->status) {
            $payments = $this->paymentRepository->findByStatus(
                $query->tenantId,
                new PaymentStatus($query->status)
            );
        } elseif ($query->startDate && $query->endDate) {
            $payments = $this->paymentRepository->findByDateRange(
                $query->tenantId,
                new \DateTime($query->startDate),
                new \DateTime($query->endDate)
            );
        } else {
            $payments = $this->paymentRepository->findByStudent(''); // Will return empty
        }

        return array_map(
            FeePaymentDTO::fromEntity(...),
            $payments
        );
    }

    /**
     * @return FeeStructureDTO[]
     */
    private function listStructures(ListFeeStructuresQuery $query): array
    {
        $structures = $this->structureRepository->findActiveByTenant($query->tenantId);

        return array_map(
            FeeStructureDTO::fromEntity(...),
            $structures
        );
    }

    /**
     * @return ChartOfAccountDTO[]
     */
    private function listAccounts(ListChartOfAccountsQuery $query): array
    {
        if ($query->type) {
            $accounts = $this->accountRepository->findByType($query->tenantId, $query->type);
        } else {
            $accounts = $this->accountRepository->findByTenant($query->tenantId);
        }

        return array_map(
            ChartOfAccountDTO::fromEntity(...),
            $accounts
        );
    }
}
