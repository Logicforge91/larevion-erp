<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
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
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where('school_id', $schoolId)],
            'expense_account_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'credit_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'financial_year_id' => ['required', 'integer', Rule::exists('financial_years', 'id')->where('school_id', $schoolId)],
            'accounting_period_id' => ['required', 'integer', Rule::exists('accounting_periods', 'id')->where('school_id', $schoolId)],
            'expense_number' => ['required', 'string', 'max:50', Rule::unique('expenses', 'expense_number')->where('school_id', $schoolId)],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'expense_date' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['draft', 'approved', 'posted'])],
            'attachments' => ['nullable', 'array'],
        ];
    }
}
