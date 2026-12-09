<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundResource extends JsonResource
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
            'refund_number' => $this->refund_number,
            'payment_id' => $this->payment_id,
            'refund_request_id' => $this->refund_request_id,
            'amount_minor' => (int) $this->amount_minor,
            'amount' => Money::fromMinor((int) $this->amount_minor),
            'currency' => $this->currency,
            'provider' => $this->provider,
            'provider_refund_id' => $this->provider_refund_id,
            'status' => $this->status,
            'processed_at' => $this->processed_at?->toISOString(),
            'failure_message' => $this->failure_message,
            'payment' => $this->whenLoaded('payment', fn (): ?array => $this->payment?->only(['id', 'payment_number', 'status'])),
            'request' => $this->whenLoaded('request', fn (): ?array => $this->request?->only(['id', 'status', 'reason'])),
        ];
    }
}
