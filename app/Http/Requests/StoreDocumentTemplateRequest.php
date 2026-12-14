<?php

namespace App\Http\Requests;

use App\Models\DocumentTemplate;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDocumentTemplateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && app(PermissionService::class)->allowsForAction($this->user(), __CLASS__.'::authorize / documents manage templates');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:80', 'alpha_dash'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['certificate', 'id-card', 'receipt', 'payslip'])],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'archived'])],
            'content' => ['required', 'array', 'max:30'],
            'content.title' => ['nullable', 'string', 'max:180'],
            'content.body' => ['nullable', 'string', 'max:10000'],
            'content.footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $tenantId = app(TenantContext::class)->id();
            if (! $tenantId || ! $this->user()?->school_id) {
                return;
            }
            $schoolId = $this->user()->school_id;
            if ($this->filled('code') && DocumentTemplate::query()->where('school_id', $schoolId)->where('code', $this->input('code'))->when($this->route('id'), fn ($query, $id) => $query->where('id', '!=', $id))->exists()) {
                $validator->errors()->add('code', 'This template code is already in use for this school.');
            }
        }];
    }
}
