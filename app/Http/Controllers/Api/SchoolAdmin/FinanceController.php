<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\FeeInvoiceRequest;
use App\Http\Requests\Api\SchoolAdmin\FeePaymentRequest;
use App\Http\Resources\FeeInvoiceResource;
use App\Models\FeeInvoice;
use App\Models\School;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceController extends ApiController
{
    public function index(Request $request, School $school)
    {
        $query = $school->feeInvoices()->with('student:id,admission_number,first_name,last_name');
        foreach (['branch_id', 'academic_year_id', 'student_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->input('date_to'));
        }
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($invoiceQuery) use ($search): void {
                $invoiceQuery->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($studentQuery) => $studentQuery->where('admission_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        return FeeInvoiceResource::collection($query->latest('due_date')->paginate(min(max($request->integer('per_page', 25), 10), 100)));
    }

    public function store(FeeInvoiceRequest $request, School $school, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validated();
        $student = $school->students()->findOrFail($data['student_id']);
        abort_if(isset($data['branch_id']) && $student->branch_id && (int) $data['branch_id'] !== (int) $student->branch_id, 422, 'Invoice branch must match the student branch.');
        abort_unless($permissions->allowsResource($request->user(), 'fees.collect', $student, 'branch'), 403, 'Permission denied for this student scope.');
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

        $invoice = DB::transaction(fn (): FeeInvoice => $school->feeInvoices()->create($data));
        $audit->record($school, 'fee_invoice.created', FeeInvoice::class, $invoice->getKey(), ['invoice_number' => $invoice->invoice_number]);

        return (new FeeInvoiceResource($invoice->load('student:id,admission_number,first_name,last_name')))->response()->setStatusCode(201);
    }

    public function show(School $school, int $invoice): FeeInvoiceResource
    {
        return new FeeInvoiceResource($this->invoice($school, $invoice)->load('student:id,admission_number,first_name,last_name', 'transactions'));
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

    public function payment(FeePaymentRequest $request, School $school, int $invoice, AuditService $audit): FeeInvoiceResource
    {
        $data = $request->validated();
        $userId = $request->user()?->getAuthIdentifier();

        $record = DB::transaction(function () use ($school, $invoice, $data, $userId): FeeInvoice {
            $record = $school->feeInvoices()->lockForUpdate()->findOrFail($invoice);
            $amountMinor = Money::toMinor($data['amount']);
            $outstandingMinor = max(0, Money::toMinor($record->total) - Money::toMinor($record->amount_paid));
            abort_if($amountMinor > $outstandingMinor, 422, 'Payment exceeds the outstanding balance.');

            $record->transactions()->create([
                'school_id' => $school->getKey(),
                'receipt_number' => $data['receipt_number'],
                'amount' => Money::fromMinor($amountMinor),
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'received_by' => $userId,
            ]);
            $newPaidMinor = Money::toMinor($record->amount_paid) + $amountMinor;
            $isPastDue = $record->due_date?->isBefore(today()) === true;
            $record->update([
                'amount_paid' => Money::fromMinor($newPaidMinor),
                'status' => $newPaidMinor >= Money::toMinor($record->total) ? 'paid' : ($isPastDue ? 'overdue' : ($newPaidMinor > 0 ? 'partially_paid' : 'issued')),
            ]);

            return $record;
        });
        $audit->record($school, 'fee_payment.recorded', FeeInvoice::class, $record->getKey(), ['amount' => $data['amount']]);

        return new FeeInvoiceResource($record->refresh()->load('student:id,admission_number,first_name,last_name', 'transactions'));
    }

    private function invoice(School $school, int $invoice): FeeInvoice
    {
        return $school->feeInvoices()->findOrFail($invoice);
    }

    private function normalizeStatus(string $status): string
    {
        return match ($status) {
            'pending' => 'issued',
            'partial' => 'partially_paid',
            default => $status,
        };
    }
}
