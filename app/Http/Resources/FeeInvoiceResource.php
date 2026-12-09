<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $outstandingMinor = max(0, Money::toMinor($this->total) - Money::toMinor($this->amount_paid));
        $status = in_array($this->status, ['issued', 'partially_paid'], true)
            && $outstandingMinor > 0
            && $this->due_date?->isBefore(today()) === true
            ? 'overdue'
            : $this->status;

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'student_id' => $this->student_id,
            'fee_structure_id' => $this->fee_structure_id,
            'student_fee_assignment_id' => $this->student_fee_assignment_id,
            'academic_year_id' => $this->academic_year_id,
            'academic_term_id' => $this->academic_term_id,
            'student' => $this->whenLoaded('student', fn (): array => ['name' => $this->student->full_name, 'admission_number' => $this->student->admission_number]),
            'due_date' => $this->due_date?->toDateString(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'late_fee_amount' => $this->late_fee_amount,
            'advance_adjustment_amount' => $this->advance_adjustment_amount,
            'currency' => $this->currency,
            'issued_at' => $this->issued_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'outstanding' => Money::fromMinor($outstandingMinor),
            'status' => $status,
            'status_label' => strtoupper(str_replace('_', ' ', $status)),
            'items' => $this->items ?? [],
            'line_items' => $this->whenLoaded('lineItems', fn (): array => $this->lineItems->map(fn ($item): array => [
                'id' => $item->id,
                'description' => $item->description,
                'amount' => $item->amount,
                'discount_amount' => $item->discount_amount,
                'net_amount' => $item->net_amount,
            ])->all()),
            'transactions' => $this->whenLoaded('transactions', fn (): array => $this->transactions->map(fn ($transaction): array => [
                'id' => $transaction->id,
                'receipt_number' => $transaction->receipt_number,
                'amount' => $transaction->amount,
                'payment_method' => $transaction->payment_method,
                'reference' => $transaction->reference,
                'paid_at' => $transaction->paid_at?->toISOString(),
            ])->all()),
        ];
    }
}
