<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\School;
use App\Models\Student;
use App\Models\SubjectAllocation;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeacherScopeService
{
    public function canTeachContext(School $school, User $teacher, int $classId, ?int $subjectId = null, ?int $sectionId = null): bool
    {
        if (in_array($teacher->role, ['super_admin', 'school_admin', 'principal'], true)) {
            return true;
        }

        if ($teacher->role !== 'teacher') {
            return false;
        }

        $classExists = AcademicClass::query()
            ->where('school_id', $school->getKey())
            ->whereKey($classId)
            ->exists();
        if (! $classExists) {
            return false;
        }

        if ($sectionId !== null && ! AcademicSection::query()
            ->where('school_id', $school->getKey())
            ->whereKey($sectionId)
            ->where('academic_class_id', $classId)
            ->exists()) {
            return false;
        }

        $subjectAllocation = SubjectAllocation::query()
            ->where('school_id', $school->getKey())
            ->where('academic_class_id', $classId)
            ->where('teacher_id', $teacher->getKey())
            ->when($subjectId !== null, fn (Builder $query): Builder => $query->where('subject_id', $subjectId))
            ->exists();

        $timetableAssignment = TimetableEntry::query()
            ->where('school_id', $school->getKey())
            ->where('teacher_id', $teacher->getKey())
            ->where('academic_class_id', $classId)
            ->when($subjectId !== null, fn (Builder $query): Builder => $query->where('subject_id', $subjectId))
            ->when($sectionId !== null, fn (Builder $query): Builder => $query->where(function (Builder $sectionQuery) use ($sectionId): void {
                $sectionQuery->whereNull('section_id')->orWhere('section_id', $sectionId);
            }))
            ->exists();

        if ($subjectId !== null) {
            return $subjectAllocation || $timetableAssignment;
        }

        $classTeacher = AcademicSection::query()
            ->where('school_id', $school->getKey())
            ->where('academic_class_id', $classId)
            ->where('class_teacher_id', $teacher->getKey())
            ->when($sectionId !== null, fn (Builder $query): Builder => $query->whereKey($sectionId))
            ->exists();

        return $subjectAllocation || $timetableAssignment || $classTeacher;
    }

    public function assertCanTeachContext(School $school, User $teacher, int $classId, ?int $subjectId = null, ?int $sectionId = null): void
    {
        abort_unless($this->canTeachContext($school, $teacher, $classId, $subjectId, $sectionId), 403, 'You are not assigned to this class or subject.');
    }

    public function assertStudentBelongsToContext(School $school, Student $student, int $classId, ?int $sectionId = null): void
    {
        $academicClass = AcademicClass::query()
            ->where('school_id', $school->getKey())
            ->whereKey($classId)
            ->first();
        abort_unless($academicClass, 404, 'The academic class is not configured for this school.');
        abort_unless($student->class_name === $academicClass->name, 403, 'The student is not in the selected class.');
        if ($student->academic_year_id !== null && $academicClass->academic_year_id !== null) {
            abort_unless((int) $student->academic_year_id === (int) $academicClass->academic_year_id, 403, 'The student is not in the selected academic year.');
        }

        if ($sectionId === null) {
            return;
        }

        $section = AcademicSection::query()
            ->where('school_id', $school->getKey())
            ->whereKey($sectionId)
            ->where('academic_class_id', $classId)
            ->first();
        abort_unless($section, 404, 'The academic section is not configured for this class.');
        abort_unless(($student->section ?? '') === $section->name, 403, 'The student is not in the selected section.');
    }
}
