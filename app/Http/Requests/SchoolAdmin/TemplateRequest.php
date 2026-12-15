<?php

namespace App\Http\Requests\SchoolAdmin;

use App\Models\MessageTemplate;
use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->schoolId();
        $unique = Rule::unique('message_templates', 'name')->where('school_id', $schoolId);

        return [
            'name' => ['required', 'string', 'max:120', $unique],
            'channel' => ['sometimes', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function schoolId(): ?int
    {
        $user = $this->user();
        if ($user && $user->school_id) {
            return $user->school_id;
        }

        $tenant = app(TenantContext::class)->get();
        if ($tenant && $tenant->schools()->count() === 1) {
            return $tenant->schools()->value('id');
        }

        return null;
    }
}

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->schoolId();
        $unique = Rule::unique('message_templates', 'name')->where('school_id', $schoolId);
        $templateId = $this->route('template');
        if ($templateId !== null) {
            $unique->ignore($templateId);
        }

        return [
            'name' => ['sometimes', 'string', 'max:120', $unique],
            'channel' => ['sometimes', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['sometimes', 'string', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function schoolId(): ?int
    {
        $user = $this->user();
        if ($user && $user->school_id) {
            return $user->school_id;
        }

        $tenant = app(TenantContext::class)->get();
        if ($tenant && $tenant->schools()->count() === 1) {
            return $tenant->schools()->value('id');
        }

        return null;
    }
}
