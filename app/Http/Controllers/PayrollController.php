<?php

namespace App\Http\Controllers;

use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payroll,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeStructure(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->structureRules($school));
        $employee = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);
        $data['allowances'] = $this->componentLines($request, 'allowance');
        $data['deductions'] = $this->componentLines($request, 'deduction');
        $this->payroll->assignStructure($school, $employee, $data);

        return back()->with('status', 'Salary structure assigned.');
    }

    public function updateStructure(Request $request, int $structure): RedirectResponse
    {
        $school = $this->school();
        $model = SalaryStructure::query()->where('school_id', $school->getKey())->whereKey($structure)->firstOrFail();
        $data = $request->validate($this->structureRules($school, updating: true));
        unset($data['user_id']);
        $data['allowances'] = $this->componentLines($request, 'allowance');
        $data['deductions'] = $this->componentLines($request, 'deduction');
        $this->payroll->updateStructure($school, $model, $data);

        return back()->with('status', 'Salary structure updated.');
    }

    public function storeRun(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'period_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $this->payroll->createRun($school, (int) $data['period_year'], (int) $data['period_month'], $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Payroll run created.');
    }

    public function generateRun(int $run): RedirectResponse
    {
        $school = $this->school();
        $this->payroll->generatePayslips($school, $this->runForSchool($school, $run));

        return back()->with('status', 'Payslips generated.');
    }

    public function approveRun(int $run): RedirectResponse
    {
        $school = $this->school();
        $this->payroll->approveRun($school, $this->runForSchool($school, $run), request()->user());

        return back()->with('status', 'Payroll run approved.');
    }

    public function payRun(Request $request, int $run): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['payment_reference' => ['nullable', 'string', 'max:120']]);
        $this->payroll->markRunPaid($school, $this->runForSchool($school, $run), $data['payment_reference'] ?? null);

        return back()->with('status', 'Payroll marked paid.');
    }

    public function cancelRun(int $run): RedirectResponse
    {
        $school = $this->school();
        $this->payroll->cancelRun($school, $this->runForSchool($school, $run));

        return back()->with('status', 'Payroll run cancelled.');
    }

    /**
     * Build allowance/deduction lines from parallel form arrays.
     *
     * @return list<array{name: string, amount: float}>
     */
    private function componentLines(Request $request, string $prefix): array
    {
        $names = (array) $request->input($prefix.'_name', []);
        $amounts = (array) $request->input($prefix.'_amount', []);
        $lines = [];
        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            $amount = $amounts[$index] ?? null;
            if ($name === '' || $amount === null || $amount === '') {
                continue;
            }
            abort_unless(is_numeric($amount) && (float) $amount >= 0, 422, 'Component amounts must be zero or greater.');
            $lines[] = ['name' => $name, 'amount' => round((float) $amount, 2)];
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    private function structureRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'user_id' => [$required, 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'basic_salary' => [$required, 'numeric', 'min:0'],
            'effective_from' => [$required, 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using payroll.');

        return $school;
    }

    private function runForSchool(School $school, int $id): PayrollRun
    {
        return PayrollRun::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }
}
