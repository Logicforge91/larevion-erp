<?php

namespace App\Services;

use App\Models\CustomFieldDefinition;
use App\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

class CustomFieldService
{
    /** @return Collection<int, CustomFieldDefinition> */
    public function definitions(School $school, string $entity = 'student'): Collection
    {
        return CustomFieldDefinition::query()
            ->where('school_id', $school->getKey())
            ->where('entity', $entity)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    /** @return array<string, array<int, mixed>> */
    /** @param Collection<int, CustomFieldDefinition> $definitions */
    public function validationRules(Collection $definitions): array
    {
        $rules = [];
        foreach ($definitions as $definition) {
            $rules['custom_fields.'.$definition->key] = [
                $definition->is_required ? 'required' : 'nullable',
                match ($definition->field_type) {
                    'number' => 'numeric',
                    'date' => 'date',
                    'boolean' => 'boolean',
                    'select' => Rule::in(array_keys($definition->options ?? [])),
                    default => 'string',
                },
            ];
            if (in_array($definition->field_type, ['text', 'select'], true)) {
                $rules['custom_fields.'.$definition->key][] = 'max:500';
            }
        }

        return $rules;
    }

    public function inputValue(CustomFieldDefinition $definition, mixed $value): mixed
    {
        return match ($definition->field_type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'number' => is_numeric($value) ? $value + 0 : null,
            default => is_string($value) ? trim($value) : $value,
        };
    }
}
