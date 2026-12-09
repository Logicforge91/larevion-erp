<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\Subject;
use App\Models\TeacherAvailability;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableVersion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    public function validate(Timetable $timetable): array
    {
        $entries = $timetable->entries()->with(['period', 'teacher', 'classroom', 'academicClass', 'subject', 'section'])->get();
        $conflicts = [];
        foreach ($entries as $entry) {
            if (! $entry->period || ! $entry->academicClass || ! $entry->teacher || ! $entry->subject) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'invalid_reference', 'message' => 'Entry references a missing period, class, teacher, or subject.'];

                continue;
            }
            $slotEntries = $entries->where('day_of_week', $entry->day_of_week)->where('period_id', $entry->period_id)->where('id', '!=', $entry->id);
            if ($slotEntries->contains(fn (TimetableEntry $other): bool => $other->teacher_id === $entry->teacher_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'teacher_conflict', 'message' => 'Teacher is assigned to overlapping classes.'];
            }
            if ($entry->classroom_id && $slotEntries->contains(fn (TimetableEntry $other): bool => $other->classroom_id === $entry->classroom_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'classroom_conflict', 'message' => 'Classroom is occupied by another class.'];
            }
            if ($slotEntries->contains(fn (TimetableEntry $other): bool => $other->academic_class_id === $entry->academic_class_id && $other->section_id === $entry->section_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'class_conflict', 'message' => 'Class or section already has a lesson in this period.'];
            }
            if ($entry->classroom && $entry->classroom->capacity > 0) {
                $studentCount = DB::table('students')->where('school_id', $timetable->school_id)->where('academic_year_id', $timetable->academic_year_id)->where('class_name', $entry->academicClass->name)->where('status', 'active')->when($entry->section, fn ($query) => $query->where('section', $entry->section->name))->count();
                if ($studentCount > $entry->classroom->capacity) {
                    $conflicts[] = ['entry_id' => $entry->id, 'type' => 'room_capacity', 'message' => 'Enrolled students exceed the selected classroom capacity.'];
                }
            }
            $availability = TeacherAvailability::query()->where('school_id', $timetable->school_id)->where('teacher_id', $entry->teacher_id)->where('day_of_week', $entry->day_of_week)->get();
            if (! $this->isAvailable($availability, $entry->period)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'teacher_unavailable', 'message' => 'Teacher is unavailable for this day or period.'];
            }
        }
        $publishedEntries = TimetableEntry::query()
            ->where('school_id', $timetable->school_id)
            ->where('timetable_id', '!=', $timetable->id)
            ->whereHas('timetable', fn ($query) => $query->where('academic_year_id', $timetable->academic_year_id)->where('status', 'published'))
            ->get();
        foreach ($entries as $entry) {
            $overlaps = $publishedEntries->where('day_of_week', $entry->day_of_week)->where('period_id', $entry->period_id);
            if ($overlaps->contains(fn (TimetableEntry $other): bool => $other->teacher_id === $entry->teacher_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'published_teacher_conflict', 'message' => 'Teacher is already scheduled in another published timetable.'];
            }
            if ($entry->classroom_id && $overlaps->contains(fn (TimetableEntry $other): bool => $other->classroom_id === $entry->classroom_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'published_classroom_conflict', 'message' => 'Classroom is already occupied in another published timetable.'];
            }
            if ($overlaps->contains(fn (TimetableEntry $other): bool => $other->academic_class_id === $entry->academic_class_id && $other->section_id === $entry->section_id)) {
                $conflicts[] = ['entry_id' => $entry->id, 'type' => 'published_class_conflict', 'message' => 'Class or section is already scheduled in another published timetable.'];
            }
        }

        return $conflicts;
    }

    public function replaceEntries(Timetable $timetable, array $entries): Collection
    {
        return DB::transaction(function () use ($timetable, $entries): Collection {
            $locked = Timetable::query()->where('school_id', $timetable->school_id)->lockForUpdate()->findOrFail($timetable->id);
            abort_unless($locked->status === 'draft', 409, 'Only draft timetables can be edited.');
            foreach ($entries as $data) {
                $this->validateReferences($locked, $data);
            }
            $locked->entries()->delete();
            $locked->entries()->createMany($entries);
            $conflicts = $this->validate($locked);
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['conflicts' => $conflicts]);
            }

            return $locked->entries()->with(['period', 'academicClass', 'section', 'subject', 'teacher', 'classroom'])->get();
        });
    }

    public function generate(School $school, int $academicYearId, string $name, array $classIds): Timetable
    {
        return DB::transaction(function () use ($school, $academicYearId, $name, $classIds): Timetable {
            $year = $school->academicYears()->findOrFail($academicYearId);
            abort_unless($year->status !== 'closed', 409, 'Cannot create a timetable for a closed academic year.');
            $classes = $school->academicClasses()->where('academic_year_id', $year->id)->whereIn('id', $classIds)->with(['sections', 'subjectAllocations'])->orderBy('id')->get();
            abort_unless($classes->count() === count(array_unique($classIds)), 422, 'One or more classes do not belong to the selected school and year.');
            $periods = Period::query()->where('school_id', $school->id)->where('is_active', true)->where('is_break', false)->orderBy('period_number')->get();
            abort_if($periods->isEmpty(), 422, 'Configure active teaching periods before generating a timetable.');
            $teachers = [];
            $rooms = [];
            $classSlots = [];
            $generated = [];
            foreach ($classes as $class) {
                $sections = $class->sections->isEmpty() ? collect([null]) : $class->sections;
                foreach ($sections as $section) {
                    foreach ($class->subjectAllocations as $allocation) {
                        abort_unless($allocation->teacher_id, 422, "Subject {$allocation->subject_id} has no allocated teacher.");
                        for ($count = 0; $count < $allocation->periods_per_week; $count++) {
                            $placed = false;
                            foreach (range(1, 5) as $day) {
                                foreach ($periods as $period) {
                                    $slot = "$day:$period->id";
                                    if (isset($teachers[$allocation->teacher_id][$slot]) || isset($classSlots[$class->id][$section?->id ?? 0][$slot])) {
                                        continue;
                                    }
                                    $availability = TeacherAvailability::query()->where('school_id', $school->id)->where('teacher_id', $allocation->teacher_id)->where('day_of_week', $day)->get();
                                    if (! $this->isAvailable($availability, $period)) {
                                        continue;
                                    }
                                    $classroom = Classroom::query()->where('school_id', $school->id)->where('is_active', true)->whereNotIn('id', $rooms[$slot] ?? [])->orderBy('id')->first();
                                    if ($classroom) {
                                        $rooms[$slot][] = $classroom->id;
                                    }
                                    $generated[] = ['academic_class_id' => $class->id, 'section_id' => $section?->id, 'subject_id' => $allocation->subject_id, 'teacher_id' => $allocation->teacher_id, 'classroom_id' => $classroom?->id, 'period_id' => $period->id, 'day_of_week' => $day];
                                    $teachers[$allocation->teacher_id][$slot] = true;
                                    $classSlots[$class->id][$section?->id ?? 0][$slot] = true;
                                    $placed = true;
                                    break 2;
                                }
                            }
                            abort_unless($placed, 422, "No available slot could be found for subject {$allocation->subject_id}.");
                        }
                    }
                }
            }
            $timetable = Timetable::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => $name]);
            $timetable->entries()->createMany($generated);
            $conflicts = $this->validate($timetable);
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['conflicts' => $conflicts]);
            }

            return $timetable->load('entries');
        });
    }

    public function publish(Timetable $timetable, User $actor): Timetable
    {
        return DB::transaction(function () use ($timetable, $actor): Timetable {
            $locked = Timetable::query()->where('school_id', $timetable->school_id)->lockForUpdate()->findOrFail($timetable->id);
            AcademicYear::query()->where('school_id', $locked->school_id)->lockForUpdate()->findOrFail($locked->academic_year_id);
            abort_unless($locked->status === 'draft', 409, 'Only draft timetables can be published.');
            $conflicts = $this->validate($locked);
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['conflicts' => $conflicts]);
            }
            $version = $locked->version;
            $snapshot = $locked->entries()->with(['academicClass', 'section', 'subject', 'teacher', 'classroom', 'period'])->get()->toArray();
            $locked->forceFill(['status' => 'published', 'published_by' => $actor->id, 'published_at' => now()])->save();
            TimetableVersion::create(['school_id' => $locked->school_id, 'timetable_id' => $locked->id, 'version' => $version, 'snapshot' => $snapshot, 'published_by' => $actor->id, 'published_at' => now()]);

            return $locked->refresh()->load('entries');
        });
    }

    private function validateReferences(Timetable $timetable, array $data): void
    {
        $schoolId = $timetable->school_id;
        abort_unless(AcademicClass::query()->where('school_id', $schoolId)->whereKey($data['academic_class_id'])->where('academic_year_id', $timetable->academic_year_id)->exists(), 422, 'Class is outside the timetable school or academic year.');
        abort_unless(Period::query()->where('school_id', $schoolId)->whereKey($data['period_id'])->where('is_active', true)->where('is_break', false)->exists(), 422, 'Period is invalid or inactive.');
        abort_unless(User::query()->where('school_id', $schoolId)->whereKey($data['teacher_id'])->where('role', 'teacher')->exists(), 422, 'Teacher is invalid for this school.');
        abort_unless(Subject::query()->where('school_id', $schoolId)->whereKey($data['subject_id'])->exists(), 422, 'Subject is invalid for this school.');
        abort_unless(DB::table('subject_allocations')->where('school_id', $schoolId)->where('academic_class_id', $data['academic_class_id'])->where('subject_id', $data['subject_id'])->where('teacher_id', $data['teacher_id'])->exists(), 422, 'Teacher must be allocated to the selected class subject.');
        if ($data['classroom_id'] ?? null) {
            abort_unless(Classroom::query()->where('school_id', $schoolId)->whereKey($data['classroom_id'])->where('is_active', true)->exists(), 422, 'Classroom is invalid for this school.');
        }
        if ($data['section_id'] ?? null) {
            abort_unless(AcademicSection::query()->where('school_id', $schoolId)->where('academic_class_id', $data['academic_class_id'])->whereKey($data['section_id'])->exists(), 422, 'Section must belong to the selected class.');
        }
    }

    private function isAvailable(Collection $records, Period $period): bool
    {
        if ($records->isEmpty()) {
            return true;
        }

        return $records->contains(function (TeacherAvailability $record) use ($period): bool {
            if (! $record->is_available) {
                return false;
            }
            if ($record->period_id !== null) {
                return (int) $record->period_id === (int) $period->id;
            }

            return $record->starts_at !== null && $record->ends_at !== null && $record->starts_at <= $period->starts_at && $record->ends_at >= $period->ends_at;
        });
    }
}
