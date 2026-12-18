<?php

namespace App\Http\Requests\Transport;

use App\Models\School;
use App\Support\TransportWorkspace;
use Illuminate\Foundation\Http\FormRequest;

abstract class TransportFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && app(TransportWorkspace::class)->canAccess($user, $this->school());
    }

    public function school(): School
    {
        return app(TransportWorkspace::class)->schoolFor($this);
    }

    protected function schoolId(): int
    {
        return (int) $this->school()->getKey();
    }

    protected function routeId(string $parameter): int|string|null
    {
        $value = $this->route($parameter) ?? $this->route('id');

        return is_object($value) && method_exists($value, 'getKey') ? $value->getKey() : $value;
    }

    protected function requiredOnCreate(): string
    {
        return $this->isMethod('PATCH') || $this->isMethod('PUT') ? 'sometimes' : 'required';
    }

    protected function prepareForValidation(): void
    {
        $nullableIds = ['vehicle_id', 'driver_id', 'route_stop_id', 'user_id'];
        $normalized = [];

        foreach ($nullableIds as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $normalized[$key] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
