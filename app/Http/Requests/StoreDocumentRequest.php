<?php

namespace App\Http\Requests;

use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && app(PermissionService::class)->allowsForAction($this->user(), __CLASS__.'::authorize / documents upload');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;
        if (! $schoolId) {
            $tenant = app(TenantContext::class)->get();
            if ($tenant && $tenant->schools()->count() === 1) {
                $schoolId = $tenant->schools()->value('id');
            }
        }
        $maxSize = (int) config('documents.max_size_kb', 10240);

        return [
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)],
            'document_type_id' => ['nullable', 'integer', Rule::exists('document_types', 'id')->where('is_active', true)],
            'type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'title' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:'.$maxSize],
            'expires_on' => ['nullable', 'date'],
        ];
    }
}
