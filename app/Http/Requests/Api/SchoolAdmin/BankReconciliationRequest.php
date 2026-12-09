<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankReconciliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'bank_account_id' => ['required', 'integer', Rule::exists('bank_accounts', 'id')->where('school_id', $schoolId)],
            'statement_starts_on' => ['required', 'date'],
            'statement_ends_on' => ['required', 'date', 'after_or_equal:statement_starts_on'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'closing_balance' => ['required', 'numeric', 'min:0'],
        ];
    }
}
