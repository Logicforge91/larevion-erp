<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        return [
            'school' => ['sometimes', 'array'],
            'school.name' => ['sometimes', 'string', 'max:180'],
            'school.address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'school.phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'school.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'school.timezone' => ['sometimes', 'timezone'],
            'school.currency' => ['sometimes', 'string', 'size:3'],
            'academic' => ['sometimes', 'array'],
            'academic.current_year_id' => ['sometimes', 'integer'],
            'academic.curriculum' => ['sometimes', 'string', Rule::in(['CBSE', 'State Board', 'ICSE'])],
            'academic.grading' => ['sometimes', 'string', Rule::in(['marks', 'grades', 'percentage', 'letter', 'gpa'])],
            'academic.grading_system_id' => ['sometimes', 'integer'],
            'academic.promotion' => ['sometimes', 'string', 'max:50'],
            'academic.working_days' => ['sometimes', 'array', 'min:1', 'distinct'],
            'academic.working_days.*' => ['integer', 'between:1,7'],
            'academic.school_start_time' => ['sometimes', 'date_format:H:i'],
            'academic.school_end_time' => ['sometimes', 'date_format:H:i', Rule::when($this->filled('academic.school_start_time'), ['after:academic.school_start_time'])],
        ];
    }
}
