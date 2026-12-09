<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentReconciliationRequest extends FormRequest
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
            'payment_id' => ['nullable', 'integer', Rule::exists('payments', 'id')->where('school_id', $schoolId)],
            'provider' => ['required', 'string', 'max:40'],
            'external_reference' => ['required', 'string', 'max:180'],
            'statement_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['nullable', Rule::in(['unmatched', 'matched', 'disputed'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'raw_payload' => ['nullable', 'array'],
        ];
    }
}
