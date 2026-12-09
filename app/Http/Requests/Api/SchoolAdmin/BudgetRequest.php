<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'financial_year_id' => ['required', 'integer', Rule::exists('financial_years', 'id')->where('school_id', $schoolId)],
            'accounting_period_id' => ['nullable', 'integer', Rule::exists('accounting_periods', 'id')->where('school_id', $schoolId)],
            'chart_of_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'allocated_amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', Rule::in(['draft', 'approved', 'active', 'closed'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
