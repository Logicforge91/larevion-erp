<?php

namespace App\Support;

class AdmissionFormConfiguration
{
    public function sections(): array
    {
        return [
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
    }

    public function visibleFields(string $section): array
    {
        foreach ($this->sections() as $item) {
            if ($item['key'] === $section) {
                return array_values(array_filter($item['fields'], fn (array $field): bool => $field['visible']));
            }
        }

        return [];
    }
}
