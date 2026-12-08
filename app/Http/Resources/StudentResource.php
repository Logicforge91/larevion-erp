<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admission_number' => $this->admission_number,
            'name' => $this->full_name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'class' => $this->class_name,
            'section' => $this->section,
            'roll_number' => $this->roll_number,
            'status' => $this->status,
            'guardian' => ['name' => $this->guardian_name, 'phone' => $this->guardian_phone, 'email' => $this->guardian_email],
            'branch_id' => $this->branch_id,
            'academic_year_id' => $this->academic_year_id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
