<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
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
            'theme' => ['nullable', Rule::in(['light', 'dark'])],
            'locale' => ['nullable', Rule::in(['en', 'hi'])],
            'notification_preferences' => ['sometimes', 'array'],
            'notification_preferences.*' => ['array'],
            'notification_preferences.*.*' => ['boolean'],
        ];
    }
}
