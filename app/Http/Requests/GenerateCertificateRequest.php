<?php

namespace App\Http\Requests;

use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateCertificateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && app(PermissionService::class)->allowsForAction($this->user(), __CLASS__.'::authorize / certificates generate');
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

        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'template_id' => ['nullable', 'integer', Rule::exists('document_templates', 'id')->where('school_id', $schoolId)->where('type', 'certificate')->where('status', 'active')],
            'certificate_type' => ['required', 'string', 'max:50', 'alpha_dash'],
            'idempotency_key' => ['required', 'string', 'max:100', 'alpha_dash'],
            'issued_on' => ['nullable', 'date'],
        ];
    }
}
