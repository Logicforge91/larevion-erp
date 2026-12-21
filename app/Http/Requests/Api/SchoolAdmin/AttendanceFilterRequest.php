<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'status' => ['nullable', 'string', 'max:30'],
            'workflow_status' => ['nullable', Rule::in(['draft', 'submitted', 'approved', 'rejected'])],
            'period' => ['nullable', Rule::in(['full-day', 'morning', 'afternoon'])],
            'attendance_date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'section' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
