<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\FeeInvoiceRequest;
use App\Http\Requests\Api\SchoolAdmin\FeePaymentRequest;
use App\Http\Resources\FeeInvoiceResource;
use App\Models\FeeInvoice;
use App\Models\School;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        $discount = (float) ($data['discount'] ?? 0);
        abort_if($discount > (float) $data['subtotal'], 422, 'Discount cannot exceed subtotal.');
        $data['discount'] = $discount;
        $data['total'] = round((float) $data['subtotal'] - $discount, 2);
        $data['amount_paid'] = 0;
        $data['status'] = $data['status'] ?? 'pending';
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
        $discount = (float) ($data['discount'] ?? $record->discount);
        abort_if($discount > (float) ($data['subtotal'] ?? $record->subtotal), 422, 'Discount cannot exceed subtotal.');
        if (array_key_exists('subtotal', $data) || array_key_exists('discount', $data)) {
            $data['total'] = round((float) ($data['subtotal'] ?? $record->subtotal) - $discount, 2);
        }
        $record->update($data);
        $audit->record($school, 'fee_invoice.updated', FeeInvoice::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new FeeInvoiceResource($record->refresh()->load('student:id,admission_number,first_name,last_name'));
    }

    public function payment(FeePaymentRequest $request, School $school, int $invoice, AuditService $audit): FeeInvoiceResource
    {
        $record = $this->invoice($school, $invoice);
        $amount = (float) $request->validated('amount');
        $outstanding = round((float) $record->total - (float) $record->amount_paid, 2);
        abort_if($amount > $outstanding, 422, 'Payment exceeds the outstanding balance.');
        $data = $request->validated();

        DB::transaction(function () use ($record, $school, $data, $amount, $outstanding): void {
            $record->transactions()->create([
                'school_id' => $school->getKey(),
                'receipt_number' => $data['receipt_number'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'received_by' => request()->user()?->getAuthIdentifier(),
            ]);
            $newPaid = round((float) $record->amount_paid + $amount, 2);
            $record->update(['amount_paid' => $newPaid, 'status' => $newPaid >= (float) $record->total ? 'paid' : ($outstanding > 0 ? 'partial' : 'pending')]);
        });
        $audit->record($school, 'fee_payment.recorded', FeeInvoice::class, $record->getKey(), ['amount' => $amount]);

        return new FeeInvoiceResource($record->refresh()->load('student:id,admission_number,first_name,last_name', 'transactions'));
    }

    private function invoice(School $school, int $invoice): FeeInvoice
    {
        return $school->feeInvoices()->findOrFail($invoice);
    }
}
