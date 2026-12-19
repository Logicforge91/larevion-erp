<?php

namespace App\Http\Requests\Api\V1\Platform;

use App\Services\AuditActivityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'action' => ['sometimes', 'nullable', 'string', 'max:100'],
            'user_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
            'tenant_id' => ['sometimes', 'nullable', 'integer', Rule::exists('tenants', 'id')],
            'module' => ['sometimes', 'nullable', Rule::in(app(AuditActivityService::class)->modules())],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('action'))) {
            $this->merge(['action' => trim($this->input('action'))]);
        }
    }
}
