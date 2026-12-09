<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundRequestResource extends JsonResource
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
            'amount_minor' => (int) $this->amount_minor,
            'amount' => Money::fromMinor((int) $this->amount_minor),
            'currency' => $this->currency,
            'reason' => $this->reason,
            'status' => $this->status,
            'requested_by' => $this->requested_by,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toISOString(),
            'rejected_at' => $this->rejected_at?->toISOString(),
            'decision_reason' => $this->decision_reason,
            'payment' => $this->whenLoaded('payment', fn (): ?array => $this->payment?->only(['id', 'payment_number', 'status'])),
            'refund' => $this->whenLoaded('refund', fn (): ?array => $this->refund?->only(['id', 'refund_number', 'status'])),
        ];
    }
}
