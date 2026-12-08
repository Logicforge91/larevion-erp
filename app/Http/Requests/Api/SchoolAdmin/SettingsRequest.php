<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_.-]+$/'],
            'settings.*.value' => ['present'],
            'settings.*.is_sensitive' => ['sometimes', 'boolean'],
        ];
    }
}
