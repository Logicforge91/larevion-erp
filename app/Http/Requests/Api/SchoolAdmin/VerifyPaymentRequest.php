<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends FormRequest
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
        return [
            'payment_id' => ['required', 'integer', Rule::exists('payments', 'id')->where('school_id', data_get($this->route('school'), 'id', $this->route('school')))],
            'provider_order_id' => ['required', 'string', 'max:150'],
            'provider_payment_id' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'signature' => ['required', 'string', 'max:255'],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
            'payload' => ['nullable', 'array'],
        ];
    }
}
