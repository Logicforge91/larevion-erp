<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentPromotionService
{
    public function __construct(private readonly StudentEnrollmentService $enrollments) {}

    public function preview(School $school, int $fromYearId, int $toYearId): array
    {
        abort_unless($school->academicYears()->whereKey($fromYearId)->exists() && $school->academicYears()->whereKey($toYearId)->exists(), 422, 'The academic years must belong to this school.');

        return $school->students()->where('academic_year_id', $fromYearId)->where('status', 'active')->orderBy('class_name')->orderBy('roll_number')->get()->map(fn (Student $student): array => [
            'student_id' => $student->id,
            'branch_id' => $student->branch_id,
            'admission_number' => $student->admission_number,
            'name' => $student->full_name,
            'from_class' => $student->class_name,
            'from_section' => $student->section,
            'suggested_decision' => 'promote',
            'to_class' => $student->class_name,
        ])->all();
    }

    public function execute(School $school, array $students, int $toYearId, User $actor): array
    {
        abort_unless($school->academicYears()->whereKey($toYearId)->exists(), 422, 'The target academic year must belong to this school.');

        return DB::transaction(function () use ($school, $students, $toYearId, $actor): array {
            $results = [];
            foreach ($students as $item) {
                $student = $school->students()->lockForUpdate()->findOrFail($item['student_id']);
                abort_unless($student->status === 'active', 409, 'Only active students can be promoted.');
                $decision = $item['decision'];
                abort_unless(in_array($decision, ['promote', 'detain', 'alumni'], true), 422, 'Invalid promotion decision.');
                abort_unless($student->academic_year_id !== $toYearId, 409, 'The student is already enrolled in the target academic year.');
                abort_unless($decision !== 'promote' || ! empty($item['to_class']), 422, 'A target class is required for promoted students.');
                $fromYear = $student->academic_year_id;
                $fromClass = $student->class_name;
                $fromSection = $student->section;
                if ($decision === 'promote') {
                    $this->enrollments->changePlacement($school, $student, ['academic_year_id' => $toYearId, 'class_name' => $item['to_class'], 'section' => $item['to_section'] ?? null], $actor);
                } elseif ($decision === 'detain') {
                    $this->enrollments->changePlacement($school, $student, ['academic_year_id' => $toYearId, 'class_name' => $fromClass, 'section' => $item['to_section'] ?? $fromSection], $actor);
                } else {
                    $student->update(['status' => 'alumni']);
                    $student->enrollments()->where('status', 'active')->update(['status' => 'completed', 'ends_on' => today()]);
                }
                $student->promotions()->create([
                    'school_id' => $school->id,
                    'from_academic_year_id' => $fromYear,
                    'to_academic_year_id' => $toYearId,
                    'from_class_name' => $fromClass,
                    'to_class_name' => $decision === 'alumni' ? $fromClass : ($item['to_class'] ?? $fromClass),
                    'from_section' => $fromSection,
                    'to_section' => $item['to_section'] ?? $fromSection,
                    'decision' => $decision,
                    'promoted_by' => $actor->id,
                    'promoted_at' => now(),
                ]);
                if ($decision === 'alumni') {
                    $student->statusHistory()->create(['school_id' => $school->id, 'changed_by' => $actor->id, 'from_status' => 'active', 'to_status' => 'alumni', 'reason' => 'Converted to alumni.']);
                }
                $results[] = $student->refresh();
            }

            return $results;
        });
    }
}
