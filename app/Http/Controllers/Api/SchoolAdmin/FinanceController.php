<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\FeeInvoiceRequest;
use App\Http\Requests\Api\SchoolAdmin\FeePaymentRequest;
use App\Http\Requests\Api\SchoolAdmin\FinanceFilterRequest;
use App\Http\Resources\FeeInvoiceResource;
use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\School;
use App\Services\GuardianService;
use App\Services\PaymentManagementService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceController extends ApiController
{
    public function index(FinanceFilterRequest $request, School $school, GuardianService $guardians)
    {
        $query = $school->feeInvoices()->with('student:id,admission_number,first_name,last_name');
        if ($request->user()?->role === 'parent') {
            $query->whereIn('student_id', $guardians->accessibleStudents($school, $request->user())->select('students.id'));
        }
        $validated = $request->validated();
        foreach (['branch_id', 'academic_year_id', 'student_id', 'status'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }
        if (data_get($validated, 'date_from') !== null) {
            $query->whereDate('due_date', '>=', data_get($validated, 'date_from'));
        }
        if (data_get($validated, 'date_to') !== null) {
            $query->whereDate('due_date', '<=', data_get($validated, 'date_to'));
        }
        if ($search = data_get($validated, 'search')) {
            $query->where(function ($invoiceQuery) use ($search): void {
                $invoiceQuery->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($studentQuery) => $studentQuery->where('admission_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        return FeeInvoiceResource::collection($query->latest('due_date')->paginate($this->perPage($request)));
    }

    public function store(FeeInvoiceRequest $request, School $school, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validated();
        $student = $school->students()->findOrFail($data['student_id']);
        abort_if(isset($data['branch_id']) && $student->branch_id && (int) $data['branch_id'] !== (int) $student->branch_id, 422, 'Invoice branch must match the student branch.');
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::store / fees collect', $student, 'branch'), 403, 'Permission denied for this student scope.');
        $subtotalMinor = Money::toMinor($data['subtotal']);
        $discountMinor = Money::toMinor($data['discount'] ?? 0);
        abort_if($discountMinor > $subtotalMinor, 422, 'Discount cannot exceed subtotal.');
        $data['discount'] = Money::fromMinor($discountMinor);
        $data['total'] = Money::fromMinor($subtotalMinor - $discountMinor);
        $data['amount_paid'] = '0.00';
        $data['status'] = $this->normalizeStatus($data['status'] ?? 'issued');
        if ($data['status'] !== 'draft' && Carbon::parse($data['due_date'])->isBefore(today()) && Money::toMinor($data['total']) > 0) {
            $data['status'] = 'overdue';
        }
        $data['issued_at'] = $data['status'] === 'draft' ? null : now();
        $data['branch_id'] ??= $student->branch_id;

        $invoice = DB::transaction(function () use ($school, $data): FeeInvoice {
            School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();

            if (! empty($data['idempotency_key'])) {
                $existing = $school->feeInvoices()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    abort_unless((int) $existing->student_id === (int) $data['student_id'], 409, 'The invoice idempotency key was already used for another student.');
                    abort_unless(Money::toMinor($existing->total) === Money::toMinor($data['total']), 409, 'The invoice idempotency key was already used with a different amount.');

                    return $existing;
                }
            }

            return $school->feeInvoices()->create($data);
        });
        if ($invoice->wasRecentlyCreated) {
            $audit->record($school, 'fee_invoice.created', FeeInvoice::class, $invoice->getKey(), ['invoice_number' => $invoice->invoice_number]);
        }

        return (new FeeInvoiceResource($invoice->load('student:id,admission_number,first_name,last_name')))->response()->setStatusCode($invoice->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, School $school, int $invoice, GuardianService $guardians): FeeInvoiceResource
    {
        $record = $this->invoice($school, $invoice);
        $this->authorizeParentInvoice($request, $school, $record, $guardians);

        return new FeeInvoiceResource($record->load('student:id,admission_number,first_name,last_name', 'transactions'));
    }

    public function update(FeeInvoiceRequest $request, School $school, int $invoice, AuditService $audit): FeeInvoiceResource
    {
        $record = $this->invoice($school, $invoice);
        $data = $request->validated();
        $subtotalMinor = Money::toMinor($data['subtotal'] ?? $record->subtotal);
        $discountMinor = Money::toMinor($data['discount'] ?? $record->discount);
        abort_if($discountMinor > $subtotalMinor, 422, 'Discount cannot exceed subtotal.');
        if (array_key_exists('subtotal', $data) || array_key_exists('discount', $data)) {
            $data['subtotal'] = Money::fromMinor($subtotalMinor);
            $data['discount'] = Money::fromMinor($discountMinor);
            $data['total'] = Money::fromMinor($subtotalMinor - $discountMinor);
        }
        if (isset($data['status'])) {
            $data['status'] = $this->normalizeStatus($data['status']);
        }
        $record->update($data);
        $audit->record($school, 'fee_invoice.updated', FeeInvoice::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new FeeInvoiceResource($record->refresh()->load('student:id,admission_number,first_name,last_name'));
    }

    public function payment(FeePaymentRequest $request, School $school, int $invoice, PaymentManagementService $payments, AuditService $audit): FeeInvoiceResource
    {
        $data = $request->validated();
        $userId = $request->user()?->getAuthIdentifier();

        $record = $school->feeInvoices()->findOrFail($invoice);
        $payment = $payments->recordOffline($school, [
            'student_id' => $record->student_id,
            'fee_invoice_id' => $record->getKey(),
            'amount' => $data['amount'],
            'currency' => $record->currency ?: ($school->currency ?: 'INR'),
            'payment_method' => $data['payment_method'],
            'idempotency_key' => 'legacy-fee-payment-'.$record->getKey().'-'.$data['receipt_number'],
            'receipt_number' => $data['receipt_number'],
            'transaction_reference' => $data['reference'] ?? null,
            'paid_at' => $data['paid_at'] ?? now(),
        ], $userId);
        $audit->record($school, 'fee_payment.recorded', Payment::class, $payment->getKey(), ['amount' => $data['amount'], 'payment_number' => $payment->payment_number]);

        return new FeeInvoiceResource($payment->invoice->refresh()->load('student:id,admission_number,first_name,last_name', 'transactions'));
    }

    private function invoice(School $school, int $invoice): FeeInvoice
    {
        return $school->feeInvoices()->findOrFail($invoice);
    }

    private function authorizeParentInvoice(Request $request, School $school, FeeInvoice $invoice, GuardianService $guardians): void
    {
        if ($request->user()?->role !== 'parent') {
            return;
        }

        $student = $school->students()->findOrFail($invoice->student_id);
        abort_unless($guardians->canAccess($request->user(), $student), 404, 'Fee invoice not found.');
    }

    private function normalizeStatus(string $status): string
    {
        return match ($status) {
            'pending' => 'issued',
            'partial' => 'partially_paid',
            default => $status,
        };
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}
