<?php

namespace App\Http\Requests\SchoolAdmin;

use App\Models\CommunicationMessage;
use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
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

        return [
            'message_template_id' => ['nullable', 'integer', Rule::exists('message_templates', 'id')->where('school_id', $schoolId)],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'channel' => ['sometimes', Rule::in(CommunicationMessage::CHANNELS)],
            'audience' => ['sometimes', Rule::in(CommunicationMessage::AUDIENCES)],
            'intent' => ['sometimes', Rule::in(['draft', 'send', 'schedule'])],
            'scheduled_at' => ['nullable', 'date'],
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

class ScheduleMessageRequest extends FormRequest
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
        return [
            'scheduled_at' => ['required', 'date'],
        ];
    }
}
