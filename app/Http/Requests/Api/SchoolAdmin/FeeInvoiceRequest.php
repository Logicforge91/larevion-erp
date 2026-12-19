<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));
        $invoice = $this->route('invoice');
        $invoiceId = is_object($invoice) ? $invoice->getKey() : $invoice;

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'invoice_number' => ['required', 'string', 'max:50', Rule::unique('fee_invoices')->where('school_id', $schoolId)->ignore($invoiceId)],
            'idempotency_key' => ['nullable', 'string', 'max:150', 'alpha_dash'],
            'due_date' => ['required', 'date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(['draft', 'issued', 'pending', 'partially_paid', 'partial', 'paid', 'overdue', 'cancelled'])],
            'items' => ['nullable', 'array'],
        ];
    }
}
