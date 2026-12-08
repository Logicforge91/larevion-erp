<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $application = $this->route('application');
        $applicationId = is_object($application) ? $application->getKey() : $application;
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'application_number' => ['required', 'string', 'max:50', Rule::unique('admission_applications')->where('school_id', $schoolId)->ignore($applicationId)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:40'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
            'status' => ['nullable', Rule::in(['draft', 'submitted', 'under_review', 'approved', 'rejected'])],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'refunded'])],
            'submitted_at' => ['nullable', 'date'],
            'documents' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
