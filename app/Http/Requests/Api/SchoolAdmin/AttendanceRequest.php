<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'attendance_date' => ['required', 'date'],
            'period' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['present', 'absent', 'leave', 'late', 'excused'])],
            'workflow_status' => ['nullable', Rule::in(['draft', 'submitted', 'approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
