<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionEnquiryFilterRequest extends FormRequest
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
            'class_name' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['new', 'contacted', 'qualified', 'converted', 'lost'])],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
