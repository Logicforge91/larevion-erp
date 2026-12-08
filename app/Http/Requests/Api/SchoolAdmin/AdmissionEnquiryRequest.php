<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionEnquiryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:80'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'follow_up_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['new', 'contacted', 'qualified', 'converted', 'lost'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
