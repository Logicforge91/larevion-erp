<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Entities;

use App\Domain\Payroll\Events\PayrollRunCompleted;
use App\Domain\Payroll\Events\PayrollRunStarted;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayrollRunId;
use App\Domain\Payroll\ValueObjects\PayrollStatus;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Support\Carbon;

final class PayrollRun extends AggregateRoot
{
    public function __construct(
        public readonly PayrollRunId $id,
        public readonly string $tenant_id,
        public readonly string $name,
        public readonly string $period_start,
        public readonly string $period_end,
        public readonly PayrollStatus $status,
        public readonly array $employee_ids,
        public readonly ?string $processed_by,
        public readonly ?string $processed_at,
        public readonly Money $total_gross,
        public readonly Money $total_deductions,
        public readonly Money $total_net,
        public readonly int $employee_count,
    ) {}

    public static function create(array $data): self
    {
        $run = new self(
            id: $data['id'] ?? PayrollRunId::generate(),
            tenant_id: $data['tenant_id'],
            name: $data['name'],
            period_start: $data['period_start'],
            period_end: $data['period_end'],
            status: new PayrollStatus(PayrollStatus::DRAFT),
            employee_ids: $data['employee_ids'] ?? [],
            processed_by: null,
            processed_at: null,
            total_gross: Money::zero(),
            total_deductions: Money::zero(),
            total_net: Money::zero(),
            employee_count: 0,
        );

        $run->recordEvent(new PayrollRunStarted(
            payrollRunId: $run->id->value,
            tenantId: $run->tenant_id,
            name: $run->name,
            periodStart: $run->period_start,
            periodEnd: $run->period_end,
        ));

        return $run;
    }

    public function startProcessing(string $processedBy): void
    {
        if (! $this->status->isDraft()) {
            throw new \DomainException('Only draft payroll runs can be started');
        }

        $this->status = new PayrollStatus(PayrollStatus::PROCESSING);
        $this->processed_by = $processedBy;
        $this->processed_at = Carbon::now()->toISOString();
    }

    public function complete(array $totals): void
    {
        if (! $this->status->isProcessing()) {
            throw new \DomainException('Only processing payroll runs can be completed');
        }

        $this->status = new PayrollStatus(PayrollStatus::COMPLETED);
        $this->total_gross = $totals['gross'] instanceof Money ? $totals['gross'] : Money::fromDecimal((string) $totals['gross']);
        $this->total_deductions = $totals['deductions'] instanceof Money ? $totals['deductions'] : Money::fromDecimal((string) $totals['deductions']);
        $this->total_net = $totals['net'] instanceof Money ? $totals['net'] : Money::fromDecimal((string) $totals['net']);
        $this->employee_count = $totals['employee_count'] ?? 0;

        $this->recordEvent(new PayrollRunCompleted(
            payrollRunId: $this->id->value,
            tenantId: $this->tenant_id,
            totalGross: $this->total_gross->amount,
            totalDeductions: $this->total_deductions->amount,
            totalNet: $this->total_net->amount,
            employeeCount: $this->employee_count,
        ));
    }

    public function cancel(string $reason): void
    {
        if ($this->status->isCompleted()) {
            throw new \DomainException('Completed payroll runs cannot be cancelled');
        }

        $this->status = new PayrollStatus(PayrollStatus::CANCELLED);
    }

    public function isDraft(): bool
    {
        return $this->status->isDraft();
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }
}
