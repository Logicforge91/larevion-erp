<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfflinePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'fee_invoice_id' => ['nullable', 'integer', Rule::exists('fee_invoices', 'id')->where('school_id', $schoolId)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'payment_method' => ['required', Rule::in(['cash', 'card', 'bank_transfer', 'upi', 'cheque', 'other'])],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
            'paid_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
