<?php

declare(strict_types=1);

namespace App\Application\Finance\Services;

use App\Application\Finance\Commands\ApplyFeePaymentCommand;
use App\Application\Finance\Commands\CreateChartOfAccountCommand;
use App\Application\Finance\Commands\CreateFeeInvoiceCommand;
use App\Application\Finance\Commands\CreateFeeStructureCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Finance\ChartOfAccount;
use App\Domain\Finance\FeeInvoice;
use App\Domain\Finance\FeeStructure;
use App\Domain\Finance\Repositories\ChartOfAccountRepository;
use App\Domain\Finance\Repositories\FeeInvoiceRepository;
use App\Domain\Finance\Repositories\FeePaymentRepository;
use App\Domain\Finance\Repositories\FeeStructureRepository;
use App\Domain\Finance\ValueObjects\InvoiceId;
use App\Domain\Finance\ValueObjects\Money;

final class FinanceCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private FeeInvoiceRepository $invoiceRepository,
        private FeePaymentRepository $paymentRepository,
        private FeeStructureRepository $structureRepository,
        private ChartOfAccountRepository $accountRepository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof CreateFeeInvoiceCommand => $this->createFeeInvoice($command),
            $command instanceof ApplyFeePaymentCommand => $this->applyPayment($command),
            $command instanceof CreateFeeStructureCommand => $this->createFeeStructure($command),
            $command instanceof CreateChartOfAccountCommand => $this->createChartOfAccount($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function createFeeInvoice(CreateFeeInvoiceCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $invoice = FeeInvoice::create(
                $command->tenantId,
                $command->studentId,
                $command->invoiceNumber,
                new Money($command->totalAmount),
                new \DateTime($command->issueDate),
                new \DateTime($command->dueDate),
                $command->items,
                $command->notes
            );

            $this->invoiceRepository->save($invoice);
        });
    }

    private function applyPayment(ApplyFeePaymentCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $invoice = $this->invoiceRepository->findByIdOrFail(new InvoiceId($command->invoiceId));
            $invoice->applyPayment(new Money($command->amount));
            $this->invoiceRepository->save($invoice);
        });
    }

    private function createFeeStructure(CreateFeeStructureCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $structure = FeeStructure::create(
                $command->tenantId,
                $command->name,
                $command->code,
                new Money($command->amount),
                $command->frequency,
                $command->applicableFor,
                $command->description
            );

            $this->structureRepository->save($structure);
        });
    }

    private function createChartOfAccount(CreateChartOfAccountCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $account = ChartOfAccount::create(
                $command->tenantId,
                $command->code,
                $command->name,
                $command->type,
                $command->subType,
                $command->parentId,
                $command->description
            );

            $this->accountRepository->save($account);
        });
    }
}
