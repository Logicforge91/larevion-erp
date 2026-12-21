<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentFilterRequest extends FormRequest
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
            'status' => ['nullable', 'string', 'max:30'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'fee_invoice_id' => ['nullable', 'integer', Rule::exists('fee_invoices', 'id')->where('school_id', $schoolId)],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
