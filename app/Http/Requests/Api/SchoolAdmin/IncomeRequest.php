<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncomeRequest extends FormRequest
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
            'income_category_id' => ['required', 'integer', Rule::exists('income_categories', 'id')->where('school_id', $schoolId)],
            'income_account_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'debit_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'financial_year_id' => ['required', 'integer', Rule::exists('financial_years', 'id')->where('school_id', $schoolId)],
            'accounting_period_id' => ['required', 'integer', Rule::exists('accounting_periods', 'id')->where('school_id', $schoolId)],
            'income_number' => ['required', 'string', 'max:50', Rule::unique('income_records', 'income_number')->where('school_id', $schoolId)],
            'source' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'income_date' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['draft', 'approved', 'posted'])],
        ];
    }
}
