<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\Commands\ProcessPayrollRunCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\Payroll\Entities\EmployeeSalaryStructure;
use App\Domain\Payroll\Entities\Payslip;
use App\Domain\Payroll\Events\PayslipGenerated;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayrollRunId;
use App\Domain\Shared\Kernel\DomainEventBus;
use Illuminate\Support\Carbon;

final class ProcessPayrollRunHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly PayrollRunRepository $payrollRunRepository,
        private readonly EmployeeRepository $employeeRepository,
        private readonly EmployeeSalaryStructureRepository $salaryStructureRepository,
        private readonly PayslipRepository $payslipRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ProcessPayrollRunCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $payrollRun = $this->payrollRunRepository->findByIdOrFail(new PayrollRunId($command->payrollRunId));

        if ($command->tenantId !== $payrollRun->tenant_id) {
            throw new \InvalidArgumentException('Payroll run does not belong to this tenant');
        }

        $payrollRun->startProcessing($command->processedBy);
        $this->payrollRunRepository->save($payrollRun);

        $totalGross = Money::zero();
        $totalDeductions = Money::zero();
        $totalNet = Money::zero();
        $employeeCount = 0;

        foreach ($payrollRun->employee_ids as $employeeId) {
            $employee = $this->employeeRepository->findById(
                EmployeeId::fromString($employeeId)
            );

            if (! $employee || $employee->tenant_id !== $command->tenantId) {
                continue;
            }

            $salaryStructure = $this->salaryStructureRepository->findActiveByEmployee(
                $employeeId,
                $payrollRun->period_end
            );

            if (! $salaryStructure) {
                continue;
            }

            // Calculate payslip
            $grossEarnings = $salaryStructure->getGrossSalary();
            $totalDeductionsEmp = $salaryStructure->getTotalDeductions();
            $netPay = $salaryStructure->getNetSalary();

            // Get department and designation names (simplified)
            $department = 'N/A';
            $designation = 'N/A';

            $payslip = Payslip::create([
                'tenant_id' => $command->tenantId,
                'payroll_run_id' => $payrollRun->id->value,
                'employee_id' => $employeeId,
                'employee_name' => $employee->first_name.' '.$employee->last_name,
                'employee_number' => $employee->employee_number,
                'department' => $department,
                'designation' => $designation,
                'pan_number' => $employee->pan_number,
                'bank_account' => $employee->bank_account_number,
                'pay_period_start' => $payrollRun->period_start,
                'pay_period_end' => $payrollRun->period_end,
                'working_days' => $this->calculateWorkingDays($payrollRun->period_start, $payrollRun->period_end),
                'paid_days' => $this->calculateWorkingDays($payrollRun->period_start, $payrollRun->period_end),
                'lop_days' => 0,
                'basic_salary' => $salaryStructure->basic_salary,
                'earnings' => $this->formatEarnings($salaryStructure),
                'deductions' => $this->formatDeductions($salaryStructure),
                'gross_earnings' => $grossEarnings,
                'total_deductions' => $totalDeductionsEmp,
                'net_pay' => $netPay,
            ]);

            $this->payslipRepository->save($payslip);

            $this->eventBus->dispatch(new PayslipGenerated(
                payslipId: $payslip->id->value,
                tenantId: $command->tenantId,
                payrollRunId: $payrollRun->id->value,
                employeeId: $employeeId,
                grossEarnings: $grossEarnings->amount,
                totalDeductions: $totalDeductionsEmp->amount,
                netPay: $netPay->amount,
            ));

            $totalGross = $totalGross->add($grossEarnings);
            $totalDeductions = $totalDeductions->add($totalDeductionsEmp);
            $totalNet = $totalNet->add($netPay);
            $employeeCount++;
        }

        $payrollRun->complete([
            'gross' => $totalGross,
            'deductions' => $totalDeductions,
            'net' => $totalNet,
            'employee_count' => $employeeCount,
        ]);

        $this->payrollRunRepository->save($payrollRun);
    }

    private function calculateWorkingDays(string $start, string $end): int
    {
        $startDate = Carbon::parse($start);
        $endDate = Carbon::parse($end);

        return $startDate->diffInDaysFiltered(function ($date) {
            return ! $date->isWeekend();
        }, $endDate) + 1;
    }

    private function formatEarnings(EmployeeSalaryStructure $structure): array
    {
        $earnings = [];
        foreach ($structure->components as $component) {
            if ($component['type'] === 'earning') {
                $earnings[] = [
                    'code' => $component['code'],
                    'name' => $component['name'],
                    'amount' => $component['amount'],
                ];
            }
        }

        return $earnings;
    }

    private function formatDeductions(EmployeeSalaryStructure $structure): array
    {
        $deductions = [];
        foreach ($structure->components as $component) {
            if ($component['type'] === 'deduction') {
                $deductions[] = [
                    'code' => $component['code'],
                    'name' => $component['name'],
                    'amount' => $component['amount'],
                ];
            }
        }

        return $deductions;
    }
}
