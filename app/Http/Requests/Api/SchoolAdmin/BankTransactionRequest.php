<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankTransactionRequest extends FormRequest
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
            'bank_reconciliation_id' => ['nullable', 'integer', Rule::exists('bank_reconciliations', 'id')->where('school_id', $schoolId)],
            'journal_entry_line_id' => ['nullable', 'integer', Rule::exists('journal_entry_lines', 'id')->where('school_id', $schoolId)],
            'transaction_date' => ['required', 'date'],
            'external_id' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'direction' => ['required', Rule::in(['inflow', 'outflow'])],
            'source' => ['nullable', 'string', 'max:30'],
            'raw_payload' => ['nullable', 'array'],
        ];
    }
}
