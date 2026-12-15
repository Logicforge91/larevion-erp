<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AcceptInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invitation_token' => ['required', 'string'],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ];
    }
}
