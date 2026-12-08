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
            'applicant' => trim($this->first_name.' '.($this->last_name ?? '')),
            'class' => $this->class_name,
            'guardian' => ['name' => $this->guardian_name, 'phone' => $this->guardian_phone, 'email' => $this->guardian_email],
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'documents' => $this->documents ?? [],
        ];
    }
}
