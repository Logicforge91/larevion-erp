<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Support\Facades\DB;

class AcademicManagementService
{
    public function createYear(School $school, array $data): AcademicYear
    {
        return DB::transaction(function () use ($school, $data): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            if ($data['is_current'] ?? false) {
                $school->academicYears()->update(['is_current' => false]);
            }

            return $school->academicYears()->create($data + ['status' => 'open']);
        });
    }

    public function activateYear(School $school, AcademicYear $year): AcademicYear
    {
        return DB::transaction(function () use ($school, $year): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $year = $school->academicYears()->lockForUpdate()->findOrFail($year->getKey());
            abort_unless($year->status !== 'closed', 409, 'A closed academic year cannot be activated.');
            $school->academicYears()->whereKeyNot($year->getKey())->update(['is_current' => false]);
            $year->forceFill(['is_current' => true])->save();

            return $year->refresh();
        });
    }

    public function closeYear(School $school, AcademicYear $year): AcademicYear
    {
        return DB::transaction(function () use ($school, $year): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $year = $school->academicYears()->lockForUpdate()->findOrFail($year->getKey());
            if ($year->status !== 'closed') {
                $hasFutureTerms = $year->terms()->whereDate('ends_on', '>=', today())->exists();
                abort_if($hasFutureTerms, 409, 'An academic year with current or future terms cannot be closed.');
                $year->forceFill(['status' => 'closed', 'is_current' => false, 'closed_at' => now()])->save();
            }

            return $year->refresh();
        });
    }

    /**
     * Prepare the next academic year from a completed year's class structure.
     *
     * @param  array{name: string, starts_on: string, ends_on: string, is_current?: bool, clone_structure?: bool}  $data
     */
    public function prepareNextYear(School $school, AcademicYear $year, array $data): AcademicYear
    {
        return DB::transaction(function () use ($school, $year, $data): AcademicYear {
            $school->newQuery()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $year = $school->academicYears()->lockForUpdate()->findOrFail($year->getKey());
            abort_unless($year->status === 'closed', 409, 'Close the completed academic year before preparing the next one.');
            abort_if($school->academicYears()->where('name', $data['name'])->exists(), 422, 'An academic year with this name already exists.');
            abort_if($school->academicYears()->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists(), 422, 'Academic year dates cannot overlap another year for this school.');

            if ($data['is_current'] ?? true) {
                $school->academicYears()->update(['is_current' => false]);
            }

            $nextYear = $school->academicYears()->create([
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_current' => $data['is_current'] ?? true,
                'status' => 'open',
            ]);

            foreach ($year->terms()->orderBy('starts_on')->get() as $term) {
                $nextYear->terms()->create([
                    'school_id' => $school->id,
                    'name' => $term->name,
                    'starts_on' => $nextYear->starts_on->copy()->addDays($year->starts_on->diffInDays($term->starts_on)),
                    'ends_on' => $nextYear->starts_on->copy()->addDays($year->starts_on->diffInDays($term->ends_on)),
                    'status' => 'planned',
                ]);
            }

            if ($data['clone_structure'] ?? true) {
                $classes = $school->academicClasses()->where('academic_year_id', $year->id)->with(['sections', 'subjectAllocations'])->get();
                foreach ($classes as $class) {
                    $nextClass = $school->academicClasses()->create([
                        'academic_year_id' => $nextYear->id,
                        'name' => $class->name,
                        'code' => $class->code,
                        'capacity' => $class->capacity,
                        'is_active' => $class->is_active,
                    ]);
                    foreach ($class->sections as $section) {
                        $nextClass->sections()->create([
                            'school_id' => $school->id,
                            'name' => $section->name,
                            'room' => $section->room,
                            'class_teacher_id' => $section->class_teacher_id,
                            'capacity' => $section->capacity,
                        ]);
                    }
                    foreach ($class->subjectAllocations as $allocation) {
                        $nextClass->subjectAllocations()->create([
                            'school_id' => $school->id,
                            'subject_id' => $allocation->subject_id,
                            'teacher_id' => $allocation->teacher_id,
                            'periods_per_week' => $allocation->periods_per_week,
                        ]);
                    }
                }
            }

            return $nextYear->refresh()->load('terms');
        });
    }

    public function assertYearOpen(School $school, ?int $yearId): void
    {
        if (! $yearId) {
            return;
        }
        $year = $school->academicYears()->findOrFail($yearId);
        abort_unless($year->status !== 'closed', 409, 'The academic year is closed.');
    }
}
