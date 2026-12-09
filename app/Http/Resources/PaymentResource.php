<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_number' => $this->payment_number,
            'provider' => $this->provider,
            'payment_method' => $this->payment_method,
            'currency' => $this->currency,
            'amount' => Money::fromMinor((int) $this->amount_minor),
            'amount_minor' => (int) $this->amount_minor,
            'status' => $this->status,
            'transaction_reference' => $this->transaction_reference,
            'provider_payment_id' => $this->provider_payment_id,
            'provider_order_id' => $this->provider_order_id,
            'failure_code' => $this->failure_code,
            'failure_message' => $this->failure_message,
            'initiated_at' => $this->initiated_at?->toISOString(),
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'student_id' => $this->student_id,
            'fee_invoice_id' => $this->fee_invoice_id,
            'student' => $this->whenLoaded('student', fn (): ?array => $this->student?->only(['id', 'admission_number', 'first_name', 'last_name'])),
            'invoice' => $this->whenLoaded('invoice', fn (): ?array => $this->invoice?->only(['id', 'invoice_number', 'total', 'amount_paid', 'status'])),
            'gateway_account' => $this->whenLoaded('gatewayAccount', fn (): ?array => $this->gatewayAccount?->only(['id', 'provider', 'display_name', 'mode'])),
            'attempts' => $this->whenLoaded('attempts', fn (): array => $this->attempts->map(fn ($attempt): array => ['id' => $attempt->id, 'attempt_number' => $attempt->attempt_number, 'gateway_order_id' => $attempt->gateway_order_id, 'status' => $attempt->status, 'started_at' => $attempt->started_at?->toISOString(), 'completed_at' => $attempt->completed_at?->toISOString()])->all()),
            'transactions' => $this->whenLoaded('transactions', fn (): array => $this->transactions->map(fn ($transaction): array => ['id' => $transaction->id, 'type' => $transaction->transaction_type, 'provider_transaction_id' => $transaction->provider_transaction_id, 'amount' => Money::fromMinor((int) $transaction->amount_minor), 'currency' => $transaction->currency, 'status' => $transaction->status, 'processed_at' => $transaction->processed_at?->toISOString()])->all()),
            'allocations' => $this->whenLoaded('allocations', fn (): array => $this->allocations->map(fn ($allocation): array => ['id' => $allocation->id, 'fee_invoice_id' => $allocation->fee_invoice_id, 'type' => $allocation->allocation_type, 'amount' => Money::fromMinor((int) $allocation->amount_minor)])->all()),
            'receipt' => $this->whenLoaded('receipt', fn (): ?array => $this->receipt ? ['id' => $this->receipt->id, 'receipt_number' => $this->receipt->receipt_number, 'amount' => Money::fromMinor((int) $this->receipt->amount_minor), 'issued_at' => $this->receipt->issued_at?->toISOString()] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
