<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\MarkPayslipPaidCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\PayslipId;

final class MarkPayslipPaidHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly PayslipRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof MarkPayslipPaidCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $payslip = $this->repository->findByIdOrFail(new PayslipId($command->payslipId));

        if ($command->tenantId !== $payslip->tenant_id) {
            throw new \InvalidArgumentException('Payslip does not belong to this tenant');
        }

        $payslip->markPaid();

        $this->repository->save($payslip);
    }
}
