<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentReceiptResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'fee_invoice_id' => $this->fee_invoice_id,
            'receipt_number' => $this->receipt_number,
            'amount_minor' => (int) $this->amount_minor,
            'amount' => Money::fromMinor((int) $this->amount_minor),
            'currency' => $this->currency,
            'issued_at' => $this->issued_at?->toISOString(),
            'payment' => $this->whenLoaded('payment', fn (): ?array => $this->payment?->only(['id', 'payment_number', 'status'])),
        ];
    }
}
