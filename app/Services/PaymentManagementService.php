<?php

namespace App\Services;

use App\Jobs\SendFeePaymentNotifications;
use App\Models\FeeInvoice;
use App\Models\FeeTransaction;
use App\Models\Payment;
use App\Models\PaymentGatewayAccount;
use App\Models\PaymentReceipt;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookEvent;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\School;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PaymentManagementService
{
    public function initiate(School $school, array $data, ?int $actorId = null): Payment
    {
        return DB::transaction(function () use ($school, $data, $actorId): Payment {
            $existing = $this->idempotentPayment($school, $data['idempotency_key'] ?? null, $data);
            if ($existing) {
                return $existing;
            }

            $account = PaymentGatewayAccount::query()
                ->where('school_id', $school->getKey())
                ->whereKey($data['payment_gateway_account_id'])
                ->where('is_active', true)
                ->firstOrFail();
            $context = $this->paymentContext($school, $data);
            $payment = $this->createPendingPayment($school, $context, [
                'payment_gateway_account_id' => $account->getKey(),
                'idempotency_key' => $data['idempotency_key'],
                'provider' => $account->provider,
                'payment_method' => 'online',
                'metadata' => $data['metadata'] ?? null,
                'initiated_by' => $actorId,
            ]);
            $gatewayOrderId = 'order_'.Str::lower(Str::random(24));
            $payment->update(['provider_order_id' => $gatewayOrderId]);
            $payment->attempts()->create([
                'school_id' => $school->getKey(),
                'payment_gateway_account_id' => $account->getKey(),
                'attempt_number' => 1,
                'gateway_order_id' => $gatewayOrderId,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'status' => 'created',
                'request_payload' => ['order_id' => $gatewayOrderId, 'amount_minor' => $payment->amount_minor, 'currency' => $payment->currency],
                'started_at' => now(),
            ]);

            return $payment->refresh()->load(['student', 'invoice', 'gatewayAccount', 'attempts']);
        });
    }

    public function verify(School $school, array $data, ?int $actorId = null): Payment
    {
        return DB::transaction(function () use ($school, $data, $actorId): Payment {
            $payment = $school->payments()->with('gatewayAccount')->lockForUpdate()->findOrFail($data['payment_id']);
            if ($payment->status === 'succeeded') {
                return $payment->load(['student', 'invoice', 'receipt', 'allocations', 'transactions']);
            }
            abort_unless($payment->provider_order_id === $data['provider_order_id'], 422, 'Gateway order does not match the payment request.');
            abort_unless($payment->currency === strtoupper($data['currency']), 422, 'Payment currency does not match the payment request.');
            abort_unless((int) $payment->amount_minor === Money::toMinor($data['amount']), 422, 'Payment amount does not match the payment request.');
            $account = $payment->gatewayAccount;
            abort_unless($account && $account->is_active && $account->webhook_secret, 422, 'The payment gateway account is not configured for signature verification.');
            abort_unless($this->signatureMatches($account->webhook_secret, $this->signaturePayload($payment, $data['provider_payment_id'], $payment->amount_minor, $payment->currency), $data['signature']), 422, 'Payment signature verification failed.');

            return $this->confirmPayment($payment, [
                'provider_payment_id' => $data['provider_payment_id'],
                'provider_transaction_id' => $data['provider_payment_id'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'payload' => $data['payload'] ?? null,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'confirmed_by' => $actorId,
            ]);
        });
    }

    public function retry(School $school, int $paymentId, ?int $actorId = null): Payment
    {
        return DB::transaction(function () use ($school, $paymentId, $actorId): Payment {
            $payment = $school->payments()->with('gatewayAccount')->lockForUpdate()->findOrFail($paymentId);
            abort_unless(in_array($payment->status, ['failed', 'cancelled'], true), 409, 'Only failed payments can be retried.');
            $account = $payment->gatewayAccount;
            abort_unless($account && $account->is_active, 422, 'The payment gateway account is no longer active.');
            $attemptNumber = ((int) $payment->attempts()->max('attempt_number')) + 1;
            $gatewayOrderId = 'order_'.Str::lower(Str::random(24));
            $payment->update(['status' => 'pending', 'provider_order_id' => $gatewayOrderId, 'provider_payment_id' => null, 'failure_code' => null, 'failure_message' => null, 'failed_at' => null, 'initiated_by' => $actorId, 'initiated_at' => now()]);
            $payment->attempts()->create([
                'school_id' => $school->getKey(),
                'payment_gateway_account_id' => $account->getKey(),
                'attempt_number' => $attemptNumber,
                'gateway_order_id' => $gatewayOrderId,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'status' => 'created',
                'request_payload' => ['order_id' => $gatewayOrderId, 'amount_minor' => $payment->amount_minor, 'currency' => $payment->currency],
                'started_at' => now(),
            ]);

            return $payment->refresh()->load(['student', 'invoice', 'gatewayAccount', 'attempts']);
        });
    }

    public function recordOffline(School $school, array $data, ?int $actorId = null): Payment
    {
        return DB::transaction(function () use ($school, $data, $actorId): Payment {
            $existing = $this->idempotentPayment($school, $data['idempotency_key'] ?? null, $data);
            if ($existing) {
                return $existing;
            }

            $context = $this->paymentContext($school, $data);
            $payment = $this->createPendingPayment($school, $context, [
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'provider' => 'offline',
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'initiated_by' => $actorId,
            ]);

            return $this->confirmPayment($payment, [
                'provider_payment_id' => null,
                'provider_transaction_id' => 'offline_'.Str::lower(Str::random(24)),
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'receipt_number' => $data['receipt_number'] ?? null,
                'payload' => $data['metadata'] ?? null,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'paid_at' => $data['paid_at'] ?? now(),
                'confirmed_by' => $actorId,
            ]);
        });
    }

    public function processWebhook(string $provider, array $payload, string $rawPayload, ?string $signature): PaymentWebhookEvent
    {
        $eventId = (string) (data_get($payload, 'id') ?? data_get($payload, 'event_id'));
        abort_if($eventId === '', 422, 'Webhook event id is required.');
        $schoolId = data_get($payload, 'school_id') ?? data_get($payload, 'data.school_id');
        $accountKey = data_get($payload, 'account_key') ?? data_get($payload, 'data.account_key');
        abort_if(! $schoolId && ! $accountKey, 422, 'Webhook school id or account key is required.');
        $accountQuery = PaymentGatewayAccount::withoutGlobalScopes()->where('provider', $provider)->where('is_active', true);
        if ($accountKey) {
            $accountQuery->where('account_key', $accountKey);
        }
        if ($schoolId) {
            $accountQuery->where('school_id', $schoolId);
        }
        $accounts = $accountQuery->get();
        abort_unless($accounts->count() === 1, 422, $accounts->isEmpty() ? 'No active payment gateway account matches this webhook.' : 'Webhook account key must identify one school.');
        $account = $accounts->first();
        abort_unless($account->webhook_secret, 422, 'Webhook signature verification is not configured.');
        abort_unless($this->signatureMatches($account->webhook_secret, $rawPayload, $signature), 422, 'Webhook signature verification failed.');

        try {
            $event = PaymentWebhookEvent::withoutGlobalScopes()->firstOrCreate(
                ['provider' => $provider, 'event_id' => $eventId],
                [
                    'school_id' => $account->school_id,
                    'payment_gateway_account_id' => $account->getKey(),
                    'event_type' => data_get($payload, 'type') ?? data_get($payload, 'event_type'),
                    'signature' => $signature,
                    'payload' => $payload,
                    'status' => 'received',
                    'received_at' => now(),
                ],
            );
        } catch (Throwable) {
            $event = PaymentWebhookEvent::withoutGlobalScopes()->where('provider', $provider)->where('event_id', $eventId)->firstOrFail();
        }
        abort_unless((int) $event->payment_gateway_account_id === (int) $account->getKey(), 409, 'Webhook event belongs to a different gateway account.');

        if ($event->status === 'processed') {
            return $event->load('school');
        }

        try {
            DB::transaction(function () use ($event, $account, $payload): void {
                $event = PaymentWebhookEvent::withoutGlobalScopes()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();
                if ($event->status === 'processed') {
                    return;
                }
                $event->increment('attempts');
                $event->refresh();
                $eventType = (string) (data_get($payload, 'type') ?? data_get($payload, 'event_type') ?? '');
                $paymentData = (array) (data_get($payload, 'data') ?? data_get($payload, 'payment') ?? []);
                $providerOrderId = (string) (data_get($paymentData, 'provider_order_id') ?? data_get($paymentData, 'order_id') ?? '');
                $providerPaymentId = (string) (data_get($paymentData, 'provider_payment_id') ?? data_get($paymentData, 'payment_id') ?? '');
                abort_if($providerOrderId === '' && $providerPaymentId === '', 422, 'Webhook payment reference is required.');
                $paymentQuery = Payment::withoutGlobalScopes()->where('school_id', $account->school_id);
                if ($providerOrderId !== '') {
                    $paymentQuery->where('provider_order_id', $providerOrderId);
                } else {
                    $paymentQuery->where('provider_payment_id', $providerPaymentId);
                }
                $payment = $paymentQuery->lockForUpdate()->firstOrFail();
                if ($providerPaymentId !== '') {
                    $duplicatePayment = Payment::withoutGlobalScopes()
                        ->where('school_id', $account->school_id)
                        ->where('provider_payment_id', $providerPaymentId)
                        ->whereKeyNot($payment->getKey())
                        ->exists();
                    abort_if($duplicatePayment, 409, 'The provider payment is already assigned to another payment.');
                    abort_if($payment->provider_payment_id && $payment->provider_payment_id !== $providerPaymentId, 409, 'Webhook payment identity does not match the payment order.');
                }

                if (in_array($eventType, ['payment.failed', 'payment.failure'], true)) {
                    if (! in_array($payment->status, ['succeeded', 'partially_refunded', 'refunded'], true)) {
                        $payment->update(['status' => 'failed', 'failure_code' => data_get($paymentData, 'failure_code'), 'failure_message' => data_get($paymentData, 'failure_message'), 'failed_at' => now()]);
                        $payment->attempts()->latest('attempt_number')->first()?->update(['status' => 'failed', 'failure_code' => data_get($paymentData, 'failure_code'), 'failure_message' => data_get($paymentData, 'failure_message'), 'completed_at' => now(), 'response_payload' => $payload]);
                    }
                    $event->update(['status' => 'processed', 'event_type' => $eventType, 'processed_at' => now(), 'error_message' => null]);

                    return;
                }

                abort_unless(in_array($eventType, ['payment.succeeded', 'payment.success', 'charge.succeeded'], true), 422, 'Unsupported payment webhook event.');
                $amountMinor = data_get($paymentData, 'amount_minor') !== null
                    ? (int) data_get($paymentData, 'amount_minor')
                    : Money::toMinor((string) data_get($paymentData, 'amount'));
                $currency = strtoupper((string) (data_get($paymentData, 'currency') ?? $payment->currency));
                abort_unless($amountMinor === (int) $payment->amount_minor, 422, 'Webhook amount does not match the payment request.');
                abort_unless($currency === $payment->currency, 422, 'Webhook currency does not match the payment request.');
                $this->confirmPayment($payment, [
                    'provider_payment_id' => $providerPaymentId !== '' ? $providerPaymentId : null,
                    'provider_transaction_id' => $providerPaymentId !== '' ? $providerPaymentId : 'webhook_'.Str::lower(Str::random(24)),
                    'transaction_reference' => data_get($paymentData, 'transaction_reference'),
                    'payload' => $payload,
                    'amount_minor' => $amountMinor,
                    'currency' => $currency,
                    'confirmed_by' => null,
                ]);
                $event->update(['status' => 'processed', 'event_type' => $eventType, 'processed_at' => now(), 'error_message' => null]);
            });
        } catch (Throwable $exception) {
            $event->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
            throw $exception;
        }

        return $event->refresh()->load('school');
    }

    public function find(School $school, int $paymentId): Payment
    {
        return $school->payments()->with(['student', 'invoice', 'gatewayAccount', 'attempts', 'transactions', 'allocations', 'receipt', 'refunds'])->findOrFail($paymentId);
    }

    public function receipt(School $school, int $paymentId): PaymentReceipt
    {
        $payment = $this->find($school, $paymentId);

        return $payment->receipt ?? abort(404, 'Payment receipt is not available.');
    }

    public function requestRefund(School $school, array $data, ?int $actorId = null): RefundRequest
    {
        return DB::transaction(function () use ($school, $data, $actorId): RefundRequest {
            $payment = $school->payments()->lockForUpdate()->findOrFail($data['payment_id']);
            $amountMinor = Money::toMinor($data['amount']);
            $this->assertRefundable($payment, $amountMinor, $payment->currency);
            $request = $payment->refundRequests()->create([
                'school_id' => $school->getKey(),
                'amount_minor' => $amountMinor,
                'currency' => $payment->currency,
                'reason' => $data['reason'],
                'status' => 'pending',
                'requested_by' => $actorId,
                'metadata' => $data['metadata'] ?? null,
            ]);

            return $request->load('payment');
        });
    }

    public function approveRefund(School $school, int $requestId, ?int $actorId = null): Refund
    {
        return DB::transaction(function () use ($school, $requestId, $actorId): Refund {
            $request = $school->refundRequests()->with('payment')->lockForUpdate()->findOrFail($requestId);
            abort_unless($request->status === 'pending', 409, 'Only pending refund requests can be approved.');
            $payment = Payment::query()->where('school_id', $school->getKey())->lockForUpdate()->findOrFail($request->payment_id);
            $this->assertRefundable($payment, (int) $request->amount_minor, $request->currency, $request->getKey());
            $request->update(['status' => 'approved', 'approved_by' => $actorId, 'approved_at' => now()]);
            $refund = $payment->refunds()->create([
                'school_id' => $school->getKey(),
                'refund_request_id' => $request->getKey(),
                'refund_number' => $this->nextNumber($school, 'RFD'),
                'amount_minor' => $request->amount_minor,
                'currency' => $request->currency,
                'provider' => $payment->provider,
                'status' => $payment->provider === 'offline' ? 'succeeded' : 'pending',
                'processed_by' => $actorId,
                'processed_at' => $payment->provider === 'offline' ? now() : null,
            ]);
            if ($refund->status === 'succeeded') {
                $this->completeRefund($refund, $payment, $actorId);
            }

            return $refund->refresh()->load(['payment', 'request']);
        });
    }

    public function processRefund(School $school, int $refundId, ?int $actorId = null): Refund
    {
        return DB::transaction(function () use ($school, $refundId, $actorId): Refund {
            $refund = $school->refunds()->lockForUpdate()->findOrFail($refundId);
            abort_unless($refund->status === 'pending', 409, 'Only pending refunds can be processed.');
            $payment = $school->payments()->lockForUpdate()->findOrFail($refund->payment_id);
            $this->assertRefundable($payment, (int) $refund->amount_minor, $refund->currency, $refund->refund_request_id, $refund->getKey());
            $refund->update(['status' => 'succeeded', 'processed_by' => $actorId, 'processed_at' => now()]);
            $this->completeRefund($refund, $payment, $actorId);

            return $refund->refresh()->load(['payment', 'request']);
        });
    }

    public function refund(School $school, int $refundId): Refund
    {
        return $school->refunds()->with(['payment', 'request'])->findOrFail($refundId);
    }

    public function reconciliation(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->paymentReconciliations()->with('payment')->latest('statement_date')->latest('id');
        foreach (['provider', 'status', 'currency'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('statement_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('statement_date', '<=', $filters['date_to']);
        }

        return $query->paginate(min(max((int) ($filters['per_page'] ?? 25), 10), 100));
    }

    public function createReconciliation(School $school, array $data, ?int $actorId = null): PaymentReconciliation
    {
        $amountMinor = Money::toMinor($data['amount']);
        $currency = strtoupper($data['currency']);
        $payment = ! empty($data['payment_id']) ? $school->payments()->findOrFail($data['payment_id']) : null;
        if ($payment) {
            abort_unless((int) $payment->amount_minor === $amountMinor, 422, 'Statement amount does not match the payment amount.');
            abort_unless($payment->currency === $currency, 422, 'Statement currency does not match the payment currency.');
        }

        return $school->paymentReconciliations()->create([
            'payment_id' => $payment?->getKey(),
            'provider' => $data['provider'],
            'external_reference' => $data['external_reference'],
            'statement_date' => $data['statement_date'],
            'amount_minor' => $amountMinor,
            'currency' => $currency,
            'status' => $payment ? 'matched' : ($data['status'] ?? 'unmatched'),
            'matched_by' => $payment ? $actorId : null,
            'matched_at' => $payment ? now() : null,
            'notes' => $data['notes'] ?? null,
            'raw_payload' => $data['raw_payload'] ?? null,
        ]);
    }

    public function matchReconciliation(School $school, int $reconciliationId, int $paymentId, ?int $actorId = null): PaymentReconciliation
    {
        return DB::transaction(function () use ($school, $reconciliationId, $paymentId, $actorId): PaymentReconciliation {
            $reconciliation = $school->paymentReconciliations()->lockForUpdate()->findOrFail($reconciliationId);
            $payment = $school->payments()->findOrFail($paymentId);
            abort_unless((int) $payment->amount_minor === (int) $reconciliation->amount_minor, 422, 'Payment amount does not match the statement amount.');
            abort_unless($payment->currency === $reconciliation->currency, 422, 'Payment currency does not match the statement currency.');
            $reconciliation->update(['payment_id' => $payment->getKey(), 'status' => 'matched', 'matched_by' => $actorId, 'matched_at' => now()]);

            return $reconciliation->refresh()->load('payment');
        });
    }

    public function autoMatchReconciliations(School $school, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($school, $actorId): int {
            $recordIds = PaymentReconciliation::query()
                ->where('school_id', $school->getKey())
                ->where('status', 'unmatched')
                ->lockForUpdate()
                ->pluck('id');
            $records = PaymentReconciliation::query()->whereKey($recordIds)->get();
            $matched = 0;

            foreach ($records as $record) {
                $candidates = Payment::query()
                    ->where('school_id', $school->getKey())
                    ->where('amount_minor', $record->getAttribute('amount_minor'))
                    ->where('currency', $record->getAttribute('currency'))
                    ->where('status', 'succeeded')
                    ->whereDoesntHave('reconciliations', fn ($query) => $query->where('status', 'matched'))
                    ->get();
                $reference = trim((string) $record->getAttribute('external_reference'));
                $statementDate = $record->getAttribute('statement_date');
                $referenceMatches = $candidates->filter(fn (mixed $payment): bool => $reference !== '' && in_array($reference, array_filter([
                    data_get($payment, 'payment_number'),
                    data_get($payment, 'transaction_reference'),
                    data_get($payment, 'provider_payment_id'),
                ]), true));
                $dateMatches = $candidates->filter(fn (mixed $payment): bool => collect([
                    data_get($payment, 'confirmed_at'),
                    data_get($payment, 'initiated_at'),
                ])
                    ->filter()
                    ->contains(fn (mixed $date): bool => $date instanceof \DateTimeInterface && $statementDate instanceof \DateTimeInterface && $date->format('Y-m-d') === $statementDate->format('Y-m-d')));
                $candidate = $referenceMatches->count() === 1
                    ? $referenceMatches->first()
                    : ($dateMatches->count() === 1 ? $dateMatches->first() : null);

                if (! $candidate) {
                    continue;
                }

                $record->update([
                    'payment_id' => data_get($candidate, 'id'),
                    'status' => 'matched',
                    'matched_by' => $actorId,
                    'matched_at' => now(),
                ]);
                $matched++;
            }

            return $matched;
        });
    }

    public function createGatewayAccount(School $school, array $data): PaymentGatewayAccount
    {
        $attributes = [
            'branch_id' => $data['branch_id'] ?? null,
            'provider' => $data['provider'],
            'display_name' => $data['display_name'],
            'mode' => $data['mode'] ?? 'test',
            'merchant_id' => $data['merchant_id'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];
        if (array_key_exists('credentials', $data) && $data['credentials'] !== []) {
            $attributes['credentials'] = $data['credentials'];
        }
        if (array_key_exists('webhook_secret', $data) && filled($data['webhook_secret'])) {
            $attributes['webhook_secret'] = $data['webhook_secret'];
        }
        if (array_key_exists('settings', $data)) {
            $attributes['settings'] = $data['settings'];
        }

        return $school->paymentGatewayAccounts()->updateOrCreate(
            ['account_key' => $data['account_key']],
            $attributes,
        );
    }

    /** @return Collection<int, PaymentGatewayAccount> */
    public function gatewayAccounts(School $school): Collection
    {
        return $school->paymentGatewayAccounts()->orderBy('provider')->orderBy('display_name')->get();
    }

    private function paymentContext(School $school, array $data): array
    {
        $invoice = ! empty($data['fee_invoice_id'])
            ? $school->feeInvoices()->lockForUpdate()->findOrFail($data['fee_invoice_id'])
            : null;
        $studentId = $data['student_id'] ?? $invoice?->student_id;
        abort_if(! $studentId, 422, 'A student or fee invoice is required for a payment.');
        $student = $school->students()->findOrFail($studentId);
        if (! empty($data['branch_id'])) {
            $school->branches()->whereKey($data['branch_id'])->firstOrFail();
        }
        if ($invoice) {
            abort_if((int) $invoice->student_id !== (int) $studentId, 422, 'The invoice must belong to the selected student.');
            abort_if($invoice->status === 'cancelled', 422, 'Cancelled invoices cannot receive payments.');
            abort_if($invoice->branch_id && $student->branch_id && (int) $invoice->branch_id !== (int) $student->branch_id, 422, 'The invoice branch must match the student branch.');
        }
        $amountMinor = Money::toMinor($data['amount']);
        $currency = strtoupper((string) $data['currency']);
        if ($invoice) {
            $outstandingMinor = max(0, Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid));
            abort_if($outstandingMinor === 0, 422, 'The invoice has no outstanding balance.');
            abort_if($amountMinor > $outstandingMinor, 422, 'Payment exceeds the outstanding balance.');
            abort_if($invoice->currency && strtoupper($invoice->currency) !== $currency, 422, 'Payment currency does not match the invoice currency.');
        }

        return [
            'branch_id' => $data['branch_id'] ?? $invoice?->branch_id ?? $student->branch_id,
            'student_id' => $studentId,
            'fee_invoice_id' => $invoice?->getKey(),
            'amount_minor' => $amountMinor,
            'currency' => $currency,
        ];
    }

    private function createPendingPayment(School $school, array $context, array $attributes): Payment
    {
        School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
        $payment = $school->payments()->create(array_merge($context, $attributes, [
            'payment_number' => $this->nextNumber($school, 'PAY'),
            'amount_minor' => $context['amount_minor'],
            'currency' => $context['currency'],
            'status' => 'pending',
            'initiated_at' => now(),
        ]));

        return $payment;
    }

    private function confirmPayment(Payment $payment, array $data): Payment
    {
        if ($payment->status === 'succeeded') {
            return $payment->refresh()->load(['student', 'invoice', 'receipt', 'allocations', 'transactions']);
        }
        abort_unless((int) $payment->amount_minor === (int) $data['amount_minor'], 422, 'Payment amount does not match the stored payment.');
        abort_unless($payment->currency === strtoupper($data['currency']), 422, 'Payment currency does not match the stored payment.');
        if ($data['provider_transaction_id']) {
            $duplicate = PaymentTransaction::withoutGlobalScopes()->where('school_id', $payment->school_id)->where('provider', $payment->provider)->where('provider_transaction_id', $data['provider_transaction_id'])->first();
            if ($duplicate) {
                abort_unless((int) $duplicate->payment_id === (int) $payment->getKey(), 409, 'This provider transaction is already assigned to another payment.');

                return $payment->refresh()->load(['student', 'invoice', 'receipt', 'allocations', 'transactions']);
            }
        }

        $payment->attempts()->latest('attempt_number')->first()?->update(['status' => 'succeeded', 'completed_at' => now(), 'response_payload' => $data['payload'] ?? null]);

        $payment->transactions()->create([
            'school_id' => $payment->school_id,
            'transaction_type' => 'charge',
            'provider' => $payment->provider,
            'provider_transaction_id' => $data['provider_transaction_id'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'amount_minor' => $data['amount_minor'],
            'currency' => $data['currency'],
            'status' => 'succeeded',
            'raw_payload' => $data['payload'] ?? null,
            'processed_at' => $data['paid_at'] ?? now(),
        ]);
        $payment->allocations()->create([
            'school_id' => $payment->school_id,
            'fee_invoice_id' => $payment->fee_invoice_id,
            'amount_minor' => $data['amount_minor'],
            'allocation_type' => $payment->fee_invoice_id ? 'invoice' : 'advance',
            'allocated_by' => $data['confirmed_by'] ?? null,
            'allocated_at' => now(),
        ]);
        $receiptNumber = $data['receipt_number'] ?? $this->nextNumber($payment->school, 'RCT');
        $payment->receipt()->create([
            'school_id' => $payment->school_id,
            'fee_invoice_id' => $payment->fee_invoice_id,
            'receipt_number' => $receiptNumber,
            'amount_minor' => $data['amount_minor'],
            'currency' => $payment->currency,
            'issued_at' => now(),
            'issued_by' => $data['confirmed_by'] ?? null,
        ]);
        if ($payment->fee_invoice_id) {
            FeeTransaction::query()->create([
                'school_id' => $payment->school_id,
                'fee_invoice_id' => $payment->fee_invoice_id,
                'receipt_number' => $receiptNumber,
                'amount' => Money::fromMinor($data['amount_minor']),
                'payment_method' => $payment->payment_method,
                'reference' => $data['transaction_reference'] ?? $payment->getAttribute('provider_payment_id'),
                'paid_at' => $data['paid_at'] ?? now(),
                'received_by' => $data['confirmed_by'] ?? $payment->initiated_by,
            ]);
            $invoice = FeeInvoice::query()->where('school_id', $payment->school_id)->lockForUpdate()->findOrFail($payment->fee_invoice_id);
            $newPaidMinor = Money::toMinor($invoice->amount_paid) + (int) $data['amount_minor'];
            $invoice->update(['amount_paid' => Money::fromMinor($newPaidMinor), 'status' => $this->invoiceStatus($invoice, $newPaidMinor)]);
        }
        $payment->update([
            'status' => 'succeeded',
            'provider_payment_id' => $data['provider_payment_id'] ?? null,
            'transaction_reference' => $data['transaction_reference'] ?? $payment->getAttribute('transaction_reference'),
            'confirmed_by' => $data['confirmed_by'] ?? $payment->getAttribute('confirmed_by'),
            'confirmed_at' => now(),
        ]);
        $tenantId = School::withoutGlobalScopes()->whereKey($payment->school_id)->value('tenant_id');
        SendFeePaymentNotifications::dispatch($payment->getKey(), $tenantId ? (int) $tenantId : null)->afterCommit();

        return $payment->refresh()->load(['student', 'invoice', 'receipt', 'allocations', 'transactions']);
    }

    private function assertRefundable(Payment $payment, int $amountMinor, string $currency, ?int $excludeRequestId = null, ?int $excludeRefundId = null): void
    {
        abort_unless(in_array($payment->status, ['succeeded', 'partially_refunded'], true), 422, 'Only successful payments can be refunded.');
        abort_unless($payment->currency === strtoupper($currency), 422, 'Refund currency does not match the payment currency.');
        abort_if($amountMinor <= 0, 422, 'Refund amount must be greater than zero.');
        $refundedMinor = (int) $payment->refunds()->whereIn('status', ['pending', 'processing', 'succeeded'])->when($excludeRefundId, fn ($query) => $query->where('id', '<>', $excludeRefundId))->sum('amount_minor');
        $requestedMinor = (int) $payment->refundRequests()->whereIn('status', ['pending', 'approved'])->when($excludeRequestId, fn ($query) => $query->where('id', '<>', $excludeRequestId))->sum('amount_minor');
        abort_if($amountMinor + $refundedMinor + $requestedMinor > (int) $payment->amount_minor, 422, 'Refund exceeds the refundable payment amount.');
    }

    private function completeRefund(Refund $refund, Payment $payment, ?int $actorId): void
    {
        $providerRefundId = $refund->provider_refund_id ?: 'refund_'.Str::lower(Str::random(24));
        $refund->update(['provider_refund_id' => $providerRefundId, 'status' => 'succeeded', 'processed_by' => $actorId, 'processed_at' => now()]);
        $payment->transactions()->create([
            'school_id' => $payment->school_id,
            'transaction_type' => 'refund',
            'provider' => $payment->provider,
            'provider_transaction_id' => $providerRefundId,
            'transaction_reference' => $refund->refund_number,
            'amount_minor' => $refund->amount_minor,
            'currency' => $refund->currency,
            'status' => 'succeeded',
            'raw_payload' => ['refund_id' => $refund->getKey()],
            'processed_at' => now(),
        ]);
        if ($payment->fee_invoice_id) {
            $invoice = FeeInvoice::query()->where('school_id', $payment->school_id)->lockForUpdate()->findOrFail($payment->fee_invoice_id);
            $newPaidMinor = max(0, Money::toMinor($invoice->amount_paid) - (int) $refund->amount_minor);
            $invoice->update(['amount_paid' => Money::fromMinor($newPaidMinor), 'status' => $this->invoiceStatus($invoice, $newPaidMinor)]);
        }
        $refundedMinor = (int) $payment->refunds()->where('status', 'succeeded')->sum('amount_minor');
        $payment->update(['status' => $refundedMinor >= (int) $payment->amount_minor ? 'refunded' : 'partially_refunded']);
    }

    private function invoiceStatus(FeeInvoice $invoice, int $paidMinor): string
    {
        $totalMinor = Money::toMinor($invoice->total);
        if ($paidMinor >= $totalMinor) {
            return 'paid';
        }
        if ($invoice->due_date?->isBefore(today()) === true) {
            return 'overdue';
        }

        return $paidMinor > 0 ? 'partially_paid' : 'issued';
    }

    private function idempotentPayment(School $school, ?string $idempotencyKey, array $data): ?Payment
    {
        if (! $idempotencyKey) {
            return null;
        }
        $existing = $school->payments()->where('idempotency_key', $idempotencyKey)->first();
        if (! $existing) {
            return null;
        }
        abort_unless((int) $existing->amount_minor === Money::toMinor($data['amount']), 409, 'The idempotency key was already used with a different amount.');
        abort_unless($existing->currency === strtoupper((string) $data['currency']), 409, 'The idempotency key was already used with a different currency.');

        return $existing->load(['student', 'invoice', 'gatewayAccount', 'attempts', 'transactions', 'allocations', 'receipt']);
    }

    private function nextNumber(School $school, string $prefix): string
    {
        School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
        $lastNumber = match ($prefix) {
            'PAY' => Payment::withoutGlobalScopes()->where('school_id', $school->getKey())->latest('id')->value('payment_number'),
            'RCT' => PaymentReceipt::withoutGlobalScopes()->where('school_id', $school->getKey())->latest('id')->value('receipt_number'),
            'RFD' => Refund::withoutGlobalScopes()->where('school_id', $school->getKey())->latest('id')->value('refund_number'),
            default => null,
        };
        $lastSequence = $lastNumber && preg_match('/(\d+)$/', $lastNumber, $matches) ? (int) $matches[1] : 0;

        return $prefix.'-'.now()->format('Ym').'-'.str_pad((string) ($lastSequence + 1), 6, '0', STR_PAD_LEFT);
    }

    private function signaturePayload(Payment $payment, string $providerPaymentId, int $amountMinor, string $currency): string
    {
        return $payment->provider_order_id.'|'.$providerPaymentId.'|'.$amountMinor.'|'.$currency;
    }

    private function signatureMatches(string $secret, string $payload, ?string $signature): bool
    {
        $signature = (string) $signature;
        if (str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }

        return $signature !== '' && hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }
}
