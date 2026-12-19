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
            'email_notifications' => ['sometimes', 'boolean'],
            'notification_preferences' => ['sometimes', 'array'],
            'notification_preferences.*' => ['array'],
            'notification_preferences.*.*' => ['boolean'],
            'navigation' => ['sometimes', 'array'],
            'navigation.workspace' => ['required_with:navigation', 'string', 'max:80'],
            'navigation.pinned' => ['sometimes', 'array', 'max:100'],
            'navigation.pinned.*' => ['string', 'max:180'],
            'navigation.hidden' => ['sometimes', 'array', 'max:100'],
            'navigation.hidden.*' => ['string', 'max:180'],
        ];
    }
}
