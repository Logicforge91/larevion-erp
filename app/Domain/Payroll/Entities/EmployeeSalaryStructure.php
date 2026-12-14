<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Entities;

use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayFrequency;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Str;

final class EmployeeSalaryStructure extends Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenant_id,
        public readonly string $employee_id,
        public readonly PayFrequency $pay_frequency,
        public readonly Money $basic_salary,
        public readonly array $components,
        public readonly string $effective_from,
        public readonly ?string $effective_to,
        public readonly bool $is_active,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? Str::uuid()->toString(),
            tenant_id: $data['tenant_id'],
            employee_id: $data['employee_id'],
            pay_frequency: $data['pay_frequency'] instanceof PayFrequency ? $data['pay_frequency'] : new PayFrequency($data['pay_frequency']),
            basic_salary: $data['basic_salary'] instanceof Money ? $data['basic_salary'] : Money::fromDecimal((string) $data['basic_salary']),
            components: $data['components'] ?? [],
            effective_from: $data['effective_from'],
            effective_to: $data['effective_to'] ?? null,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function update(array $data): void
    {
        if (isset($data['pay_frequency'])) {
            $this->pay_frequency = $data['pay_frequency'] instanceof PayFrequency ? $data['pay_frequency'] : new PayFrequency($data['pay_frequency']);
        }
        if (isset($data['basic_salary'])) {
            $this->basic_salary = $data['basic_salary'] instanceof Money ? $data['basic_salary'] : Money::fromDecimal((string) $data['basic_salary']);
        }
        if (isset($data['components'])) {
            $this->components = $data['components'];
        }
        if (isset($data['effective_to'])) {
            $this->effective_to = $data['effective_to'];
        }
        if (isset($data['is_active'])) {
            $this->is_active = $data['is_active'];
        }
    }

    public function getGrossSalary(): Money
    {
        $total = $this->basic_salary;
        foreach ($this->components as $component) {
            if ($component['type'] === 'earning') {
                $total = $total->add(Money::fromDecimal((string) $component['amount']));
            }
        }

        return $total;
    }

    public function getTotalDeductions(): Money
    {
        $total = Money::zero();
        foreach ($this->components as $component) {
            if ($component['type'] === 'deduction') {
                $total = $total->add(Money::fromDecimal((string) $component['amount']));
            }
        }

        return $total;
    }

    public function getNetSalary(): Money
    {
        return $this->getGrossSalary()->subtract($this->getTotalDeductions());
    }

    public function isEffectiveOn(\DateTimeInterface $date): bool
    {
        $effectiveFrom = new \DateTime($this->effective_from);
        if ($date < $effectiveFrom) {
            return false;
        }
        if ($this->effective_to) {
            $effectiveTo = new \DateTime($this->effective_to);
            if ($date > $effectiveTo) {
                return false;
            }
        }

        return true;
    }
}
