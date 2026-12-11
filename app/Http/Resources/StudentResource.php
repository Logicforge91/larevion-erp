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
            'guardian' => $request->user()?->role === 'parent'
                ? $this->whenLoaded('guardians', fn () => $this->guardians->first(fn ($link): bool => $link->authorized_for_portal && $link->guardian?->user_id === $request->user()->id)?->guardian?->only(['name', 'email', 'phone']))
                : ['name' => $this->guardian_name, 'phone' => $this->guardian_phone, 'email' => $this->guardian_email],
            'branch_id' => $this->branch_id,
            'academic_year_id' => $this->academic_year_id,
            'created_at' => $this->created_at?->toISOString(),
            'profile' => $this->whenLoaded('profile', fn () => $this->profile?->only(['national_id', 'preferred_name', 'religion', 'nationality', 'metadata'])),
            'guardians' => $this->whenLoaded('guardians', fn () => $this->guardians
                ->when($request->user()?->role === 'parent', fn ($links) => $links->filter(fn ($link): bool => $link->authorized_for_portal && $link->guardian?->user_id === $request->user()?->id))
                ->map(fn ($link): array => [
                    'id' => $link->guardian_id,
                    'name' => $link->guardian?->name,
                    'email' => $link->guardian?->email,
                    'phone' => $link->guardian?->phone,
                    'relationship' => $link->relationship,
                    'is_primary' => $link->is_primary,
                    'authorized_for_portal' => $link->authorized_for_portal,
                ])),
            'enrollments' => $this->whenLoaded('enrollments', fn () => $this->enrollments->map(fn ($enrollment): array => $enrollment->only(['id', 'branch_id', 'academic_year_id', 'class_name', 'section', 'roll_number', 'starts_on', 'ends_on', 'status']))),
            'promotions' => $this->whenLoaded('promotions', fn () => $this->promotions->map(fn ($promotion): array => $promotion->only(['id', 'from_academic_year_id', 'to_academic_year_id', 'from_class_name', 'to_class_name', 'from_section', 'to_section', 'decision', 'promoted_at']))),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(fn ($address): array => $address->only(['id', 'type', 'line_1', 'line_2', 'city', 'region', 'postal_code', 'country', 'is_primary']))),
        ];
    }
}
