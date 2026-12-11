<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdmissionApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_number' => $this->application_number,
            'student_id' => $this->student_id,
            'student_user_id' => $this->student_user_id,
            'applicant' => trim($this->first_name.' '.($this->last_name ?? '')),
            'class' => $this->class_name,
            'guardian' => ['name' => $this->guardian_name, 'phone' => $this->guardian_phone, 'email' => $this->guardian_email],
            'guardians' => $this->whenLoaded('guardians', fn () => $this->guardians->map(fn ($guardian): array => $guardian->only(['id', 'name', 'relationship', 'phone', 'email', 'address', 'is_primary']))),
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'admission_fee' => ['amount' => $this->admission_fee_amount, 'paid' => $this->admission_fee_paid, 'refunded' => $this->admission_fee_refunded],
            'payment_arrangement' => [
                'status' => $this->payment_arrangement_status,
                'amount' => $this->payment_arrangement_amount,
                'due_date' => $this->payment_arrangement_due_date?->toDateString(),
                'notes' => $this->payment_arrangement_notes,
                'approved_by' => $this->payment_arrangement_approved_by,
                'approved_at' => $this->payment_arrangement_approved_at?->toISOString(),
            ],
            'submitted_at' => $this->submitted_at?->toISOString(),
            'documents' => $this->whenLoaded('applicationDocuments', fn () => $this->applicationDocuments->map(fn ($document): array => $document->only(['id', 'document_type', 'original_name', 'mime_type', 'size', 'status', 'review_note', 'reviewed_at']))),
            'assessments' => $this->whenLoaded('assessments', fn () => $this->assessments->map(fn ($assessment): array => $assessment->only(['id', 'assessment_type', 'scheduled_at', 'score', 'status', 'notes', 'assessed_by']))),
            'approvals' => $this->whenLoaded('approvals', fn () => $this->approvals->map(fn ($approval): array => $approval->only(['id', 'decision', 'reason', 'reviewed_by', 'decided_at']))),
            'waiting_list' => $this->whenLoaded('waitingListEntry', fn () => $this->waitingListEntry?->only(['id', 'position', 'status', 'entered_at', 'resolved_at'])),
            'status_history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(fn ($history): array => $history->only(['id', 'from_status', 'to_status', 'note', 'changed_by', 'created_at']))),
            'fee_transactions' => $this->whenLoaded('feeTransactions', fn () => $this->feeTransactions->map(fn ($transaction): array => $transaction->only(['id', 'receipt_number', 'type', 'amount', 'payment_method', 'reference', 'note', 'processed_at']))),
            'form_data' => $this->form_data ?? [],
        ];
    }
}
