<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly PayrollService $payroll) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->payroll->dashboardStats($school)]);
    }

    public function structures(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = SalaryStructure::query()->where('school_id', $school->getKey())->with('user')->orderByDesc('effective_from');
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeStructure(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->structureRules($school));
        $employee = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);

        return response()->json(['data' => $this->payroll->assignStructure($school, $employee, $data)->load('user')], 201);
    }

    public function updateStructure(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $structure = SalaryStructure::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->structureRules($school, updating: true));
        unset($data['user_id']);

        return response()->json(['data' => $this->payroll->updateStructure($school, $structure, $data)->load('user')]);
    }

    public function employees(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->payroll->employees($school)
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'has_active_structure' => $this->payroll->activeStructureFor($school, $user) !== null,
            ])->values()]);
    }

    public function runs(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = PayrollRun::query()->where('school_id', $school->getKey())->orderByDesc('period_year')->orderByDesc('period_month');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeRun(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'period_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $run = $this->payroll->createRun($school, (int) $data['period_year'], (int) $data['period_month'], $request->user(), $data['notes'] ?? null);

        return response()->json(['data' => $run], 201);
    }

    public function generateRun(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $run = $this->payroll->generatePayslips($school, $this->runForSchool($school, $id));

        return response()->json(['data' => $run->load('payslips')]);
    }

    public function approveRun(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $run = $this->payroll->approveRun($school, $this->runForSchool($school, $id), $request->user());

        return response()->json(['data' => $run->load('payslips')]);
    }

    public function payRun(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['payment_reference' => ['nullable', 'string', 'max:120']]);
        $run = $this->payroll->markRunPaid($school, $this->runForSchool($school, $id), $data['payment_reference'] ?? null);

        return response()->json(['data' => $run->load('payslips')]);
    }

    public function cancelRun(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->payroll->cancelRun($school, $this->runForSchool($school, $id))]);
    }

    public function payslips(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Payslip::query()->where('school_id', $school->getKey())->with('payrollRun')->orderByDesc('created_at');
        if ($request->filled('payroll_run_id')) {
            $query->where('payroll_run_id', $request->integer('payroll_run_id'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showPayslip(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $payslip = Payslip::query()->where('school_id', $school->getKey())->whereKey($id)->with(['payrollRun', 'user'])->firstOrFail();

        return response()->json(['data' => $payslip]);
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
            'allowances' => ['sometimes', 'array'],
            'allowances.*.name' => ['required_with:allowances', 'string', 'max:120'],
            'allowances.*.amount' => ['required_with:allowances', 'numeric', 'min:0'],
            'deductions' => ['sometimes', 'array'],
            'deductions.*.name' => ['required_with:deductions', 'string', 'max:120'],
            'deductions.*.amount' => ['required_with:deductions', 'numeric', 'min:0'],
            'effective_from' => [$required, 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage payroll.');

        return $tenant->schools()->firstOrFail();
    }

    private function runForSchool(School $school, int $id): PayrollRun
    {
        return PayrollRun::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}
