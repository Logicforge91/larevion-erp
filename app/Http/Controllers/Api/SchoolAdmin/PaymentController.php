<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\InitiatePaymentRequest;
use App\Http\Requests\Api\SchoolAdmin\OfflinePaymentRequest;
use App\Http\Requests\Api\SchoolAdmin\PaymentFilterRequest;
use App\Http\Requests\Api\SchoolAdmin\PaymentGatewayAccountRequest;
use App\Http\Requests\Api\SchoolAdmin\PaymentReconciliationMatchRequest;
use App\Http\Requests\Api\SchoolAdmin\PaymentReconciliationRequest;
use App\Http\Requests\Api\SchoolAdmin\RefundRequestRequest;
use App\Http\Requests\Api\SchoolAdmin\VerifyPaymentRequest;
use App\Http\Resources\PaymentReceiptResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\RefundRequestResource;
use App\Http\Resources\RefundResource;
use App\Models\FeeInvoice;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\PaymentReconciliation;
use App\Models\RefundRequest;
use App\Models\School;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\GuardianService;
use App\Services\NotificationCenterService;
use App\Services\PaymentManagementService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends ApiController
{
    public function index(PaymentFilterRequest $request, School $school, GuardianService $guardians): AnonymousResourceCollection
    {
        $query = $school->payments()->with(['student:id,admission_number,first_name,last_name', 'invoice:id,invoice_number,total,amount_paid,status', 'receipt']);
        if ($request->user()?->role === 'parent') {
            $query->whereIn('student_id', $guardians->accessibleStudents($school, $request->user())->select('students.id'));
        }

        $validated = $request->validated();
        foreach (['status', 'payment_method', 'student_id', 'fee_invoice_id'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }

        if ($search = data_get($validated, 'search')) {
            $query->where(function ($paymentQuery) use ($search): void {
                $paymentQuery->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('provider_payment_id', 'like', "%{$search}%");
            });
        }

        return PaymentResource::collection($query->latest('id')->paginate($this->perPage($request)));
    }

    public function show(Request $request, School $school, int $payment, PaymentManagementService $payments, GuardianService $guardians): PaymentResource
    {
        $record = $payments->find($school, $payment);
        $this->authorizeParentPayment($request, $school, $record, $guardians);

        return new PaymentResource($record);
    }

    public function initiate(InitiatePaymentRequest $request, School $school, PaymentManagementService $payments, AuditService $audit, GuardianService $guardians, PermissionService $permissions): JsonResponse
    {
        $data = $request->validated();
        $this->authorizeOnlinePayment($request, $school, $data, $guardians, $permissions);
        $payment = $payments->initiate($school, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.initiated', Payment::class, $payment->getKey(), ['payment_number' => $payment->payment_number]);

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function storeOffline(OfflinePaymentRequest $request, School $school, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $payment = $payments->recordOffline($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.offline_recorded', Payment::class, $payment->getKey(), ['payment_number' => $payment->payment_number]);

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function verify(VerifyPaymentRequest $request, School $school, PaymentManagementService $payments, AuditService $audit, GuardianService $guardians, PermissionService $permissions): PaymentResource
    {
        $data = $request->validated();
        $paymentRecord = $school->payments()->findOrFail($data['payment_id']);
        $this->authorizeOnlinePayment($request, $school, ['student_id' => $paymentRecord->student_id], $guardians, $permissions);
        $payment = $payments->verify($school, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.verified', Payment::class, $payment->getKey(), ['payment_number' => $payment->payment_number]);

        return new PaymentResource($payment);
    }

    public function retry(School $school, int $payment, PaymentManagementService $payments, AuditService $audit, Request $request): PaymentResource
    {
        $record = $payments->retry($school, $payment, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.retry_initiated', Payment::class, $record->getKey(), ['payment_number' => $record->payment_number]);

        return new PaymentResource($record);
    }

    public function webhook(Request $request, string $provider, PaymentManagementService $payments): JsonResponse
    {
        $event = $payments->processWebhook($provider, $request->json()->all(), $request->getContent(), $request->header('X-Payment-Signature', $request->header('X-Signature')));

        return response()->json(['data' => ['event_id' => $event->event_id, 'status' => $event->status]]);
    }

    public function receipt(Request $request, School $school, int $payment, PaymentManagementService $payments, GuardianService $guardians): PaymentReceiptResource
    {
        $record = $payments->find($school, $payment);
        $this->authorizeParentPayment($request, $school, $record, $guardians);

        return new PaymentReceiptResource($payments->receipt($school, $payment));
    }

    private function authorizeParentPayment(Request $request, School $school, Payment $payment, GuardianService $guardians): void
    {
        if ($request->user()?->role !== 'parent') {
            return;
        }

        $student = $school->students()->findOrFail($payment->student_id);
        abort_unless($guardians->canAccess($request->user(), $student), 404, 'Payment not found.');
    }

    /**
     * Authorize the online payment initiation and verification boundary for both
     * school finance staff and parents paying an invoice for a verified child.
     *
     * @param  array<string, mixed>  $data
     */
    private function authorizeOnlinePayment(Request $request, School $school, array $data, GuardianService $guardians, PermissionService $permissions): void
    {
        $studentId = $data['student_id'] ?? null;
        if (! $studentId && ! empty($data['fee_invoice_id'])) {
            $studentId = $school->feeInvoices()->findOrFail($data['fee_invoice_id'])->student_id;
        }
        abort_unless($studentId, 422, 'A student or fee invoice is required for a payment.');

        $student = $school->students()->findOrFail((int) $studentId);
        if ($request->user()?->role === 'parent') {
            abort_unless($guardians->canAccess($request->user(), $student), 404, 'Fee payment was not found.');

            return;
        }

        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::authorizeOnlinePayment / fees collect', $student, 'branch'), 403, 'Permission denied for this student scope.');
    }

    public function requestRefund(RefundRequestRequest $request, School $school, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $refundRequest = $payments->requestRefund($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'refund.requested', RefundRequest::class, $refundRequest->getKey(), ['payment_id' => $refundRequest->payment_id]);

        return (new RefundRequestResource($refundRequest))->response()->setStatusCode(201);
    }

    public function refunds(Request $request, School $school): AnonymousResourceCollection
    {
        abort_unless($request->user()?->role !== 'parent', 403, 'School refund records are not available to parent accounts.');

        $refunds = $school->refundRequests()->with('payment:id,payment_number,status,amount_minor,currency')->latest('id')->paginate($this->perPage($request));

        return RefundRequestResource::collection($refunds);
    }

    public function approveRefund(School $school, int $refundRequest, PaymentManagementService $payments, AuditService $audit, Request $request): RefundResource
    {
        $refund = $payments->approveRefund($school, $refundRequest, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'refund.approved', $refund::class, $refund->getKey(), ['payment_id' => $refund->payment_id]);

        return new RefundResource($refund);
    }

    public function refund(Request $request, School $school, int $refund, PaymentManagementService $payments): RefundResource
    {
        abort_unless($request->user()?->role !== 'parent', 403, 'School refund records are not available to parent accounts.');

        return new RefundResource($payments->refund($school, $refund));
    }

    public function processRefund(School $school, int $refund, PaymentManagementService $payments, AuditService $audit, Request $request): RefundResource
    {
        $record = $payments->processRefund($school, $refund, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'refund.processed', $record::class, $record->getKey(), ['payment_id' => $record->payment_id]);

        return new RefundResource($record);
    }

    public function reconciliation(Request $request, School $school, PaymentManagementService $payments): JsonResponse
    {
        $records = $payments->reconciliation($school, $request->only(['provider', 'status', 'currency', 'date_from', 'date_to', 'per_page']));

        return response()->json(['data' => $records->through(fn ($record): array => [
            'id' => $record->id,
            'payment_id' => $record->payment_id,
            'provider' => $record->provider,
            'external_reference' => $record->external_reference,
            'statement_date' => $record->statement_date?->toDateString(),
            'amount_minor' => (int) $record->amount_minor,
            'amount' => Money::fromMinor((int) $record->amount_minor),
            'currency' => $record->currency,
            'status' => $record->status,
            'matched_at' => $record->matched_at?->toISOString(),
        ])]);
    }

    public function storeReconciliation(PaymentReconciliationRequest $request, School $school, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $record = $payments->createReconciliation($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.reconciliation_created', PaymentReconciliation::class, $record->getKey(), ['external_reference' => $record->external_reference]);

        return response()->json(['data' => $record], 201);
    }

    public function matchReconciliation(PaymentReconciliationMatchRequest $request, School $school, int $reconciliation, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $record = $payments->matchReconciliation($school, $reconciliation, $request->integer('payment_id'), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.reconciliation_matched', PaymentReconciliation::class, $record->getKey(), ['payment_id' => $record->payment_id]);

        return response()->json(['data' => $record]);
    }

    public function autoMatchReconciliation(Request $request, School $school, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $matched = $payments->autoMatchReconciliations($school, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'payment.reconciliation_auto_matched', PaymentReconciliation::class, null, ['matched' => $matched]);

        return response()->json(['data' => ['matched' => $matched]]);
    }

    public function sendOutstandingReminders(Request $request, School $school, NotificationCenterService $notifications, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'invoice_ids' => ['nullable', 'array'],
            'invoice_ids.*' => ['integer'],
        ]);
        $invoices = FeeInvoice::query()
            ->where('school_id', $school->getKey())
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereColumn('total', '>', 'amount_paid')
            ->when($data['invoice_ids'] ?? null, fn ($query, array $ids) => $query->whereIn('id', $ids))
            ->get();
        $guardianIds = StudentGuardian::query()
            ->whereIn('student_id', $invoices->pluck('student_id')->filter()->all())
            ->where('school_id', $school->getKey())
            ->where('authorized_for_portal', true)
            ->where('receives_financial_notices', true)
            ->pluck('guardian_id');
        $userIds = Guardian::query()->whereIn('id', $guardianIds)->whereNotNull('user_id')->pluck('user_id');
        $deliveries = 0;
        $recipientCount = 0;
        foreach ($userIds->unique() as $userId) {
            $recipient = User::query()->whereKey($userId)->first();
            if (! $recipient instanceof User) {
                continue;
            }

            $recipientCount++;
            $deliveries += $notifications->send($recipient, 'billing', [
                'title' => 'Outstanding fee reminder',
                'message' => 'Please review and settle your outstanding school fee balance.',
                'action_url' => '/finance/outstanding',
                'action_label' => 'Review balance',
            ], ['in_app', 'email'], $school)->count();
        }
        $audit->record($school, 'finance.outstanding_reminders_sent', FeeInvoice::class, null, ['invoices' => $invoices->count(), 'recipients' => $recipientCount, 'deliveries' => $deliveries]);

        return response()->json(['data' => ['invoices' => $invoices->count(), 'recipients' => $recipientCount, 'deliveries' => $deliveries]]);
    }

    public function gatewayAccounts(School $school, PaymentManagementService $payments): JsonResponse
    {
        return response()->json(['data' => $payments->gatewayAccounts($school)]);
    }

    public function storeGatewayAccount(PaymentGatewayAccountRequest $request, School $school, PaymentManagementService $payments, AuditService $audit): JsonResponse
    {
        $account = $payments->createGatewayAccount($school, $request->validated());
        $audit->record($school, 'payment.gateway_account_updated', $account::class, $account->getKey(), ['provider' => $account->provider, 'account_key' => $account->account_key]);

        return response()->json(['data' => $account], 201);
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}
