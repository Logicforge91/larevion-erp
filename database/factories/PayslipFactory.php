<?php

namespace Database\Factories;

use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payslip>
 */
class PayslipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $basic = fake()->numberBetween(20000, 80000);

        return [
            'school_id' => School::factory(),
            'payroll_run_id' => PayrollRun::factory(),
            'user_id' => User::factory(),
            'employee_name' => fake()->name(),
            'basic_salary' => $basic,
            'allowances_total' => 0,
            'gross_salary' => $basic,
            'deductions_total' => 0,
            'net_salary' => $basic,
            'status' => Payslip::STATUS_DRAFT,
        ];
    }
}
