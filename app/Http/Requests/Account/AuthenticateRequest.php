<?php

namespace App\Http\Requests\Account;

use App\Support\WorkspaceRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthenticateRequest extends FormRequest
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
        $moduleKeys = array_keys(WorkspaceRegistry::all());

        return [
            'login' => ['required_without:email', 'string', 'max:255'],
            'email' => ['required_without:login', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'school_slug' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', Rule::in(array_merge(['auto'], $moduleKeys))],
        ];
    }
}
