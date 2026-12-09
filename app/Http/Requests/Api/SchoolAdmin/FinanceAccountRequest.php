<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));

        return [
            'account_group_id' => ['required', 'integer', Rule::exists('account_groups', 'id')->where('school_id', $schoolId)],
            'parent_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $schoolId)],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('chart_of_accounts', 'code')->where('school_id', $schoolId)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
