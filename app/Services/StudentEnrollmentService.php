<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentEnrollmentService
{
    public function start(School $school, Student $student, User $actor, ?string $startsOn = null): StudentEnrollment
    {
        return DB::transaction(function () use ($school, $student, $actor, $startsOn): StudentEnrollment {
            $class = $this->lockClass($school, $student->academic_year_id, $student->class_name);
            $this->assertSectionAvailable($class, $student->section);
            $this->assertCapacity($school, $class, $student);
            $rollNumber = $this->nextRollNumber($school, $class, $student->section);
            $student->forceFill(['roll_number' => $rollNumber])->save();

            return $student->enrollments()->create([
                'school_id' => $school->id,
                'branch_id' => $student->branch_id,
                'academic_year_id' => $student->academic_year_id,
                'class_name' => $student->class_name,
                'section' => $student->section,
                'roll_number' => $rollNumber,
                'starts_on' => $startsOn ?? $student->admission_date?->toDateString() ?? today()->toDateString(),
                'status' => 'active',
                'created_by' => $actor->id,
            ]);
        });
    }

    public function changePlacement(School $school, Student $student, array $placement, User $actor): StudentEnrollment
    {
        return DB::transaction(function () use ($school, $student, $placement, $actor): StudentEnrollment {
            $student = $school->students()->lockForUpdate()->findOrFail($student->id);
            abort_unless($student->status === 'active', 409, 'Only active students can be enrolled.');
            $yearId = array_key_exists('academic_year_id', $placement) ? $placement['academic_year_id'] : $student->academic_year_id;
            $className = array_key_exists('class_name', $placement) ? $placement['class_name'] : $student->class_name;
            $section = array_key_exists('section', $placement) ? $placement['section'] : $student->section;
            $branchId = array_key_exists('branch_id', $placement) ? $placement['branch_id'] : $student->branch_id;
            abort_unless($className, 422, 'An active enrollment must have a class.');
            $class = $this->lockClass($school, $yearId, $className);
            $this->assertSectionAvailable($class, $section);
            $this->assertCapacity($school, $class, $student, $section);
            $student->enrollments()->where('status', 'active')->lockForUpdate()->get()->each(fn (StudentEnrollment $enrollment) => $enrollment->update(['status' => 'completed', 'ends_on' => today()]));
            $rollNumber = $this->nextRollNumber($school, $class, $section);
            $student->forceFill(['branch_id' => $branchId, 'academic_year_id' => $yearId, 'class_name' => $className, 'section' => $section, 'roll_number' => $rollNumber])->save();

            return $student->enrollments()->create([
                'school_id' => $school->id,
                'branch_id' => $branchId,
                'academic_year_id' => $yearId,
                'class_name' => $className,
                'section' => $section,
                'roll_number' => $rollNumber,
                'starts_on' => today(),
                'status' => 'active',
                'created_by' => $actor->id,
            ]);
        });
    }

    public function history(School $school, Student $student): mixed
    {
        return $school->students()->findOrFail($student->id)->enrollments;
    }

    private function lockClass(School $school, ?int $academicYearId, ?string $className): AcademicClass
    {
        $query = $school->academicClasses()->where('name', $className);
        $academicYearId ? $query->where('academic_year_id', $academicYearId) : $query->whereNull('academic_year_id');
        $class = $query->lockForUpdate()->first();
        abort_unless($class && $class->is_active, 422, 'The selected class is not active for this academic year.');

        return $class;
    }

    private function assertCapacity(School $school, AcademicClass $class, ?Student $except = null, ?string $section = null): void
    {
        abort_unless(! $this->isFull($school, $class, $section ?? $except?->section, $except), 409, 'The selected class or section has reached capacity.');
    }

    public function isFull(School $school, AcademicClass $class, ?string $section = null, ?Student $except = null): bool
    {
        $students = $school->students()
            ->where('academic_year_id', $class->academic_year_id)
            ->where('class_name', $class->name)
            ->where('status', 'active')
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id));
        $classFull = $class->capacity > 0 && $students->count() >= $class->capacity;
        if ($classFull) {
            return true;
        }

        if ($section === null) {
            return false;
        }

        $sectionRecord = $class->sections()->where('name', $section)->first();
        if (! $sectionRecord || $sectionRecord->capacity === 0) {
            return false;
        }

        return $students->where('section', $section)->count() >= $sectionRecord->capacity;
    }

    public function assertSectionAvailable(AcademicClass $class, ?string $section): void
    {
        if (! $class->sections()->exists()) {
            return;
        }

        abort_unless($section !== null && $class->sections()->where('name', $section)->exists(), 422, 'The selected section is not available for this class.');
    }

    private function nextRollNumber(School $school, AcademicClass $class, ?string $section): int
    {
        return (int) $school->students()->where('academic_year_id', $class->academic_year_id)->where('class_name', $class->name)->where('section', $section)->where('status', 'active')->max('roll_number') + 1;
    }
}
