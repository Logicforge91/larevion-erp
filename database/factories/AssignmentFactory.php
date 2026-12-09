<?php

namespace Database\Factories;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'instructions' => fake()->optional()->paragraph(),
            'assignment_type' => 'homework',
            'status' => 'draft',
            'due_at' => now()->addDays(7),
            'allow_late_submissions' => false,
            'max_marks' => 10,
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (): array => ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey()]);
    }

    public function forAcademicContext(AcademicYear $year, AcademicClass $academicClass, Subject $subject, ?AcademicSection $section = null): static
    {
        return $this->state(fn (): array => [
            'academic_year_id' => $year->getKey(),
            'academic_class_id' => $academicClass->getKey(),
            'academic_section_id' => $section?->getKey(),
            'subject_id' => $subject->getKey(),
        ]);
    }

    public function createdBy(User $user): static
    {
        return $this->state(fn (): array => ['created_by' => $user->getKey()]);
    }
}
