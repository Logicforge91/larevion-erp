<?php

namespace App\Support;

use App\Models\School;
use App\Models\SchoolSetting;

class AdmissionFormConfiguration
{
    public function sections(?School $school = null): array
    {
        $defaults = [
            [
                'key' => 'personal',
                'label' => 'Personal',
                'description' => 'Basic information about the student applicant.',
                'fields' => [
                    ['name' => 'first_name', 'label' => 'First name', 'type' => 'text', 'placeholder' => 'Enter first name', 'required' => true, 'visible' => true],
                    ['name' => 'last_name', 'label' => 'Last name', 'type' => 'text', 'placeholder' => 'Enter last name', 'required' => true, 'visible' => true],
                    ['name' => 'date_of_birth', 'label' => 'Date of birth', 'type' => 'date', 'required' => true, 'visible' => true],
                    ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'placeholder' => 'Select gender', 'options' => ['Female', 'Male', 'Non-binary', 'Prefer not to say'], 'required' => false, 'visible' => true],
                    ['name' => 'blood_group', 'label' => 'Blood group', 'type' => 'select', 'placeholder' => 'Select blood group', 'options' => ['A+', 'A−', 'B+', 'B−', 'AB+', 'AB−', 'O+', 'O−'], 'required' => false, 'visible' => true, 'optional' => true],
                    ['name' => 'admission_date', 'label' => 'Admission date', 'type' => 'date', 'required' => true, 'visible' => true],
                    ['name' => 'class', 'label' => 'Class', 'type' => 'select', 'placeholder' => 'Select class', 'options' => ['Early Years', 'Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5', 'Year 6', 'Year 7', 'Year 8'], 'required' => true, 'visible' => true],
                    ['name' => 'section', 'label' => 'Section', 'type' => 'select', 'placeholder' => 'Select section', 'options' => ['A', 'B', 'C'], 'required' => false, 'visible' => true],
                ],
            ],
            [
                'key' => 'guardian',
                'label' => 'Guardian',
                'description' => 'Contact and household details for the primary guardian.',
                'fields' => [
                    ['name' => 'guardian_name', 'label' => 'Guardian full name', 'type' => 'text', 'placeholder' => 'Enter guardian name', 'required' => true, 'visible' => true],
                    ['name' => 'relationship', 'label' => 'Relationship', 'type' => 'select', 'placeholder' => 'Select relationship', 'options' => ['Mother', 'Father', 'Guardian', 'Grandparent', 'Other'], 'required' => true, 'visible' => true],
                    ['name' => 'guardian_phone', 'label' => 'Phone number', 'type' => 'tel', 'placeholder' => '+94 77 123 4567', 'required' => true, 'visible' => true],
                    ['name' => 'guardian_email', 'label' => 'Email address', 'type' => 'email', 'placeholder' => 'guardian@example.com', 'required' => false, 'visible' => true],
                    ['name' => 'address', 'label' => 'Home address', 'type' => 'textarea', 'placeholder' => 'Enter residential address', 'required' => true, 'visible' => true, 'wide' => true],
                ],
            ],
            [
                'key' => 'academic',
                'label' => 'Academic',
                'description' => 'Previous education and placement preferences.',
                'fields' => [
                    ['name' => 'previous_school', 'label' => 'Previous school', 'type' => 'text', 'placeholder' => 'Enter previous school', 'required' => false, 'visible' => true],
                    ['name' => 'previous_grade', 'label' => 'Last grade completed', 'type' => 'select', 'placeholder' => 'Select grade', 'options' => ['Early Years', 'Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5', 'Year 6', 'Year 7'], 'required' => false, 'visible' => true],
                    ['name' => 'curriculum', 'label' => 'Curriculum', 'type' => 'select', 'placeholder' => 'Select curriculum', 'options' => ['National curriculum', 'Cambridge', 'Edexcel', 'International Baccalaureate'], 'required' => true, 'visible' => true],
                    ['name' => 'learning_support', 'label' => 'Learning support required', 'type' => 'select', 'placeholder' => 'Select an option', 'options' => ['No', 'Yes — details to follow'], 'required' => true, 'visible' => true],
                    ['name' => 'academic_notes', 'label' => 'Academic notes', 'type' => 'textarea', 'placeholder' => 'Add any context for the admissions team', 'required' => false, 'visible' => true, 'wide' => true],
                ],
            ],
            [
                'key' => 'documents',
                'label' => 'Documents',
                'description' => 'Upload the documents required by this school.',
                'fields' => [
                    ['name' => 'student_photo', 'label' => 'Student photo', 'type' => 'file', 'accept' => 'JPG or PNG', 'required' => true, 'visible' => true],
                    ['name' => 'birth_certificate', 'label' => 'Birth certificate', 'type' => 'file', 'accept' => 'PDF or image', 'required' => true, 'visible' => true],
                    ['name' => 'transfer_certificate', 'label' => 'Transfer certificate', 'type' => 'file', 'accept' => 'PDF or image', 'required' => false, 'visible' => true, 'optional' => true],
                    ['name' => 'previous_report', 'label' => 'Previous report card', 'type' => 'file', 'accept' => 'PDF or image', 'required' => false, 'visible' => true, 'optional' => true],
                ],
            ],
            [
                'key' => 'review',
                'label' => 'Review',
                'description' => 'Check the application before saving or submitting it.',
                'fields' => [],
            ],
        ];
        if (! $school?->exists) {
            return $defaults;
        }

        $configured = $school->settings()->where('key', 'admissions.form')->first()?->value;
        if (! is_array($configured)) {
            return $defaults;
        }

        $configuredSections = collect($configured)->keyBy('key');

        return collect($defaults)->map(function (array $section) use ($configuredSections): array {
            $customSection = $configuredSections->get($section['key']);
            if (! is_array($customSection)) {
                return $section;
            }

            $customFields = collect($customSection['fields'] ?? [])->keyBy('name');
            $section['fields'] = collect($section['fields'])->map(function (array $field) use ($customFields): array {
                $customField = $customFields->get($field['name']);
                if (! is_array($customField)) {
                    return $field;
                }

                return array_merge($field, array_intersect_key($customField, array_flip(['label', 'required', 'visible', 'options', 'placeholder'])));
            })->all();
            $section['label'] = $customSection['label'] ?? $section['label'];
            $section['description'] = $customSection['description'] ?? $section['description'];

            return $section;
        })->all();
    }

    public function visibleFields(string $section, ?School $school = null): array
    {
        foreach ($this->sections($school) as $item) {
            if ($item['key'] === $section) {
                return array_values(array_filter($item['fields'], fn (array $field): bool => $field['visible']));
            }
        }

        return [];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function applicationRules(School $school): array
    {
        $builtInRules = [
            'first_name' => ['string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['date', 'before:today'],
            'admission_date' => ['date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'class_name' => ['string', 'max:80'],
            'guardian_name' => ['string', 'max:150'],
            'guardian_phone' => ['string', 'max:40'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
        ];
        $rules = [];
        foreach ($this->sections($school) as $section) {
            foreach ($section['fields'] as $field) {
                $name = $field['name'] === 'class' ? 'class_name' : $field['name'];
                if (isset($builtInRules[$name])) {
                    if ($name === 'admission_date') {
                        continue;
                    }
                    $rules[$name] = array_merge([$field['visible'] && $field['required'] ? 'required' : 'nullable'], array_values(array_filter($builtInRules[$name], fn (string $rule): bool => $rule !== 'nullable')));

                    continue;
                }
                if (! str_starts_with($field['type'], 'file') && preg_match('/^[a-z][a-z0-9_]{0,59}$/', $name) === 1) {
                    $typeRule = match ($field['type']) {
                        'number' => 'numeric',
                        'date' => 'date',
                        'email' => 'email',
                        default => 'string',
                    };
                    $rules['form_data.'.$name] = [$field['visible'] && $field['required'] ? 'required' : 'nullable', $typeRule, 'max:2000'];
                }
            }
        }

        $customFieldNames = collect(array_keys($rules))
            ->filter(fn (string $name): bool => str_starts_with($name, 'form_data.'))
            ->map(fn (string $name): string => substr($name, 10))
            ->all();
        $rules['form_data'] = $customFieldNames === [] ? ['nullable', 'array'] : ['nullable', 'array:'.implode(',', $customFieldNames)];

        $rules += [
            'first_name' => ['required', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:80'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
        ];

        return $rules;
    }

    public function save(School $school, array $sections): void
    {
        $defaults = collect($this->sections())->keyBy('key');
        $sections = collect($sections)->map(function (array $section) use ($defaults): array {
            $default = $defaults->get($section['key']);
            abort_unless($default, 422, 'The admission form contains an unsupported section.');
            $allowedFields = collect($default['fields'])->keyBy('name');
            foreach ($section['fields'] as $field) {
                abort_unless($allowedFields->has($field['name']), 422, 'The admission form contains an unsupported field.');
                abort_unless($allowedFields->get($field['name'])['type'] === $field['type'], 422, 'Admission field types cannot be changed.');
            }

            return $section;
        })->all();
        SchoolSetting::query()->updateOrCreate(
            ['school_id' => $school->getKey(), 'key' => 'admissions.form'],
            ['value' => $sections, 'is_sensitive' => false],
        );
    }

    public function feeAmount(School $school): float
    {
        $value = $school->settings()->where('key', 'admissions.fee_amount')->first()?->value;

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
