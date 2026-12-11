<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\AttendancePolicy;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\Subject;
use App\Models\TeacherAvailability;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    /**
     * Validate all scheduling constraints for a timetable.
     *
     * @return array<int, array{entry_id:int, type:string, message:string}>
     */
    public function validate(Timetable $timetable): array
    {
        $entries = $timetable->entries()
            ->with(['period', 'teacher', 'classroom', 'academicClass', 'subject', 'section'])
            ->get()
            ->filter(fn (TimetableEntry $entry): bool => ($entry->entry_type ?? 'lesson') === 'lesson')
            ->values();
        $conflicts = [];
        $seenConflicts = [];
        $availability = TeacherAvailability::query()
            ->where('school_id', $timetable->school_id)
            ->whereIn('teacher_id', $entries->pluck('teacher_id')->filter()->unique()->values())
            ->whereIn('day_of_week', $entries->pluck('day_of_week')->unique()->values())
            ->where(function ($query) use ($timetable): void {
                $query->whereNull('branch_id');
                if ($timetable->branch_id !== null) {
                    $query->orWhere('branch_id', $timetable->branch_id);
                }
            })
            ->get()
            ->groupBy(fn (TeacherAvailability $record): string => $record->teacher_id.':'.$record->day_of_week);
        $studentCounts = $this->studentCounts($timetable, $entries);

        foreach ($entries as $entry) {
            if (! $entry->period || ! $entry->academicClass || ! $entry->teacher || ! $entry->subject) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'invalid_reference', 'Entry references a missing period, class, teacher, or subject.');

                continue;
            }

            $slotEntries = $entries->filter(function (TimetableEntry $other) use ($entry): bool {
                return $other->id !== $entry->id
                    && (int) $other->day_of_week === (int) $entry->day_of_week
                    && $this->periodsOverlap($entry->period, $other->period);
            });

            if ($slotEntries->contains(fn (TimetableEntry $other): bool => (int) $other->teacher_id === (int) $entry->teacher_id)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'teacher_conflict', 'Teacher is assigned to overlapping classes.');
            }

            if ($entry->classroom_id && $slotEntries->contains(fn (TimetableEntry $other): bool => (int) $other->classroom_id === (int) $entry->classroom_id)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'classroom_conflict', 'Classroom is occupied by another class.');
            }

            if ($slotEntries->contains(fn (TimetableEntry $other): bool => $this->sameClassSlot($entry, $other))) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'class_conflict', 'Class or section already has a lesson in this period.');
            }

            $className = $entry->academicClass->name;
            $sectionName = $entry->section?->name;
            $studentCount = $studentCounts[$className.'|'.$sectionName] ?? $studentCounts[$className.'|'] ?? 0;
            if ($entry->classroom && $entry->classroom->capacity > 0 && $studentCount > $entry->classroom->capacity) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'room_capacity', 'Enrolled students exceed the selected classroom capacity.');
            }

            $teacherAvailability = $availability->get($entry->teacher_id.':'.$entry->day_of_week, collect());
            if (! $this->isAvailable($teacherAvailability, $entry->period)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'teacher_unavailable', 'Teacher is unavailable for this day or period.');
            }
        }

        $publishedEntries = TimetableEntry::query()
            ->where('school_id', $timetable->school_id)
            ->where('timetable_id', '!=', $timetable->id)
            ->whereHas('timetable', function ($query) use ($timetable): void {
                $query->where('academic_year_id', $timetable->academic_year_id)->where('status', 'published');
            })
            ->with(['period', 'timetable'])
            ->get()
            ->filter(fn (TimetableEntry $entry): bool => ($entry->entry_type ?? 'lesson') === 'lesson' && $this->sameBranch($timetable->branch_id, $entry->branch_id))
            ->values();

        foreach ($entries as $entry) {
            $overlaps = $publishedEntries->filter(function (TimetableEntry $other) use ($entry): bool {
                return (int) $other->day_of_week === (int) $entry->day_of_week
                    && $this->periodsOverlap($entry->period, $other->period);
            });

            if ($overlaps->contains(fn (TimetableEntry $other): bool => (int) $other->teacher_id === (int) $entry->teacher_id)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'published_teacher_conflict', 'Teacher is already scheduled in another published timetable.');
            }

            if ($entry->classroom_id && $overlaps->contains(fn (TimetableEntry $other): bool => (int) $other->classroom_id === (int) $entry->classroom_id)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'published_classroom_conflict', 'Classroom is already occupied in another published timetable.');
            }

            if ($overlaps->contains(fn (TimetableEntry $other): bool => $this->sameClassSlot($entry, $other))) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'published_class_conflict', 'Class or section is already scheduled in another published timetable.');
            }
        }

        return array_values($conflicts);
    }

    /**
     * Replace all draft entries after validating every reference and conflict.
     *
     * @param  array<int, array<string, mixed>>  $entries
     */
    public function replaceEntries(Timetable $timetable, array $entries, ?User $actor = null): Collection
    {
        return DB::transaction(function () use ($timetable, $entries, $actor): Collection {
            $locked = Timetable::query()->where('school_id', $timetable->school_id)->lockForUpdate()->findOrFail($timetable->id);
            abort_unless($locked->status === 'draft', 409, 'Only draft timetables can be edited.');
            $normalizedEntries = [];

            foreach ($entries as $entry) {
                $this->validateReferences($locked, $entry);
                $normalizedEntries[] = $entry + [
                    'school_id' => $locked->school_id,
                    'branch_id' => $locked->branch_id,
                    'entry_type' => 'lesson',
                ];
            }

            $locked->entries()->delete();
            $locked->entries()->createMany($normalizedEntries);
            $conflicts = $this->validate($locked->refresh());
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['conflicts' => $conflicts]);
            }

            if ($actor) {
                $locked->forceFill(['updated_by' => $actor->getKey()])->save();
            }

            return $locked->entries()->with(['period', 'academicClass', 'section', 'subject', 'teacher', 'classroom'])->get();
        });
    }

    public function generate(School $school, int $academicYearId, string $name, array $classIds, ?int $branchId = null, ?int $templateId = null, ?User $actor = null): Timetable
    {
        return DB::transaction(function () use ($school, $academicYearId, $name, $classIds, $branchId, $templateId, $actor): Timetable {
            $year = $school->academicYears()->findOrFail($academicYearId);
            abort_unless($year->status !== 'closed', 409, 'Cannot create a timetable for a closed academic year.');
            $classIds = array_values(array_unique(array_map('intval', $classIds)));
            $classes = $school->academicClasses()
                ->where('academic_year_id', $year->id)
                ->where('is_active', true)
                ->whereIn('id', $classIds)
                ->with(['sections', 'subjectAllocations'])
                ->orderBy('id')
                ->get();
            abort_unless($classes->count() === count($classIds), 422, 'One or more classes do not belong to the selected school and year.');
            $periods = $this->scopedQuery(Period::query(), $branchId)
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->where('is_break', false)
                ->orderBy('period_number')
                ->get();
            abort_if($periods->isEmpty(), 422, 'Configure active teaching periods before generating a timetable.');
            $workingDays = AttendancePolicy::query()->where('school_id', $school->id)->first()?->working_days ?: range(1, 5);
            $teacherIds = $classes->flatMap(fn (AcademicClass $class): Collection => $class->subjectAllocations->pluck('teacher_id'))->filter()->unique()->values();
            $availability = $this->scopedQuery(TeacherAvailability::query(), $branchId)
                ->where('school_id', $school->id)
                ->whereIn('teacher_id', $teacherIds)
                ->whereIn('day_of_week', $workingDays)
                ->get()
                ->groupBy(fn (TeacherAvailability $record): string => $record->teacher_id.':'.$record->day_of_week);
            $classrooms = $this->scopedQuery(Classroom::query(), $branchId)
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();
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
                            foreach ($workingDays as $day) {
                                foreach ($periods as $period) {
                                    $slot = $day.':'.$period->id;
                                    $classSlot = $class->id.':'.($section?->id ?? 0).':'.$slot;
                                    if (isset($teachers[$allocation->teacher_id][$slot]) || isset($classSlots[$classSlot])) {
                                        continue;
                                    }
                                    if (! $this->isAvailable($availability->get($allocation->teacher_id.':'.$day, collect()), $period)) {
                                        continue;
                                    }
                                    $classroom = $classrooms->first(fn (Classroom $room): bool => ! in_array($room->id, $rooms[$slot] ?? [], true));
                                    if ($classroom) {
                                        $rooms[$slot][] = $classroom->id;
                                    }
                                    $generated[] = [
                                        'school_id' => $school->id,
                                        'branch_id' => $branchId,
                                        'academic_class_id' => $class->id,
                                        'section_id' => $section?->id,
                                        'subject_id' => $allocation->subject_id,
                                        'teacher_id' => $allocation->teacher_id,
                                        'classroom_id' => $classroom?->id,
                                        'period_id' => $period->id,
                                        'day_of_week' => $day,
                                        'entry_type' => 'lesson',
                                    ];
                                    $teachers[$allocation->teacher_id][$slot] = true;
                                    $classSlots[$classSlot] = true;
                                    $placed = true;

                                    break 2;
                                }
                            }
                            abort_unless($placed, 422, "No available slot could be found for subject {$allocation->subject_id}.");
                        }
                    }
                }
            }

            $timetable = Timetable::create([
                'school_id' => $school->id,
                'branch_id' => $branchId,
                'academic_year_id' => $year->id,
                'timetable_template_id' => $templateId,
                'name' => $name,
                'created_by' => $actor?->getKey(),
            ]);
            $timetable->entries()->createMany($generated);
            $conflicts = $this->validate($timetable->refresh());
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
            if (! $locked->entries()->where('entry_type', 'lesson')->exists()) {
                throw ValidationException::withMessages(['timetable' => ['A timetable must contain at least one lesson before it can be published.']]);
            }
            $conflicts = $this->validate($locked);
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['conflicts' => $conflicts]);
            }
            $version = ((int) $locked->versions()->max('version')) + 1;
            $publishedAt = now();
            $snapshot = $locked->entries()->with(['academicClass', 'section', 'subject', 'teacher', 'classroom', 'period'])->get()->map(fn (TimetableEntry $entry): array => [
                'id' => $entry->id,
                'academic_class_id' => $entry->academic_class_id,
                'section_id' => $entry->section_id,
                'subject_id' => $entry->subject_id,
                'teacher_id' => $entry->teacher_id,
                'classroom_id' => $entry->classroom_id,
                'period_id' => $entry->period_id,
                'day_of_week' => $entry->day_of_week,
                'entry_type' => $entry->entry_type,
                'notes' => $entry->notes,
            ])->values()->all();
            $locked->forceFill([
                'status' => 'published',
                'version' => $version,
                'published_by' => $actor->getKey(),
                'published_at' => $publishedAt,
                'updated_by' => $actor->getKey(),
            ])->save();
            TimetableVersion::create([
                'school_id' => $locked->school_id,
                'branch_id' => $locked->branch_id,
                'timetable_id' => $locked->id,
                'version' => $version,
                'snapshot' => $snapshot,
                'published_by' => $actor->getKey(),
                'published_at' => $publishedAt,
            ]);

            return $locked->refresh()->load('entries');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateReferences(Timetable $timetable, array $data): void
    {
        $schoolId = $timetable->school_id;
        abort_unless(AcademicClass::query()->where('school_id', $schoolId)->whereKey($data['academic_class_id'])->where('academic_year_id', $timetable->academic_year_id)->where('is_active', true)->exists(), 422, 'Class is outside the timetable school or academic year.');
        abort_unless($this->scopedQuery(Period::query(), $timetable->branch_id)->where('school_id', $schoolId)->whereKey($data['period_id'])->where('is_active', true)->where('is_break', false)->exists(), 422, 'Period is invalid or inactive.');
        abort_unless(User::query()->where('school_id', $schoolId)->whereKey($data['teacher_id'])->where('role', 'teacher')->where('is_active', true)->exists(), 422, 'Teacher is invalid for this school.');
        abort_unless(Subject::query()->where('school_id', $schoolId)->whereKey($data['subject_id'])->where('is_active', true)->exists(), 422, 'Subject is invalid for this school.');
        abort_unless(DB::table('subject_allocations')->where('school_id', $schoolId)->where('academic_class_id', $data['academic_class_id'])->where('subject_id', $data['subject_id'])->where('teacher_id', $data['teacher_id'])->exists(), 422, 'Teacher must be allocated to the selected class subject.');
        if ($data['classroom_id'] ?? null) {
            abort_unless($this->scopedQuery(Classroom::query(), $timetable->branch_id)->where('school_id', $schoolId)->whereKey($data['classroom_id'])->where('is_active', true)->exists(), 422, 'Classroom is invalid for this school.');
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

        $matching = $records->filter(fn (TeacherAvailability $record): bool => $record->period_id === null || (int) $record->period_id === (int) $period->id || $this->timesOverlap($record->starts_at, $record->ends_at, $period->starts_at, $period->ends_at));
        if ($matching->contains(fn (TeacherAvailability $record): bool => ! $record->is_available)) {
            return false;
        }

        return $matching->isNotEmpty() && $matching->contains(fn (TeacherAvailability $record): bool => $record->is_available);
    }

    private function periodsOverlap(?Period $first, ?Period $second): bool
    {
        if (! $first || ! $second) {
            return false;
        }

        return (int) $first->id === (int) $second->id || $this->timesOverlap($first->starts_at, $first->ends_at, $second->starts_at, $second->ends_at);
    }

    private function timesOverlap(?string $firstStart, ?string $firstEnd, ?string $secondStart, ?string $secondEnd): bool
    {
        if (! $firstStart || ! $firstEnd || ! $secondStart || ! $secondEnd) {
            return false;
        }

        return $this->seconds($firstStart) < $this->seconds($secondEnd) && $this->seconds($firstEnd) > $this->seconds($secondStart);
    }

    private function seconds(string $time): int
    {
        $parts = array_map('intval', explode(':', $time));

        return (($parts[0] ?? 0) * 3600) + (($parts[1] ?? 0) * 60) + ($parts[2] ?? 0);
    }

    private function sameClassSlot(TimetableEntry $first, TimetableEntry $second): bool
    {
        return (int) $first->academic_class_id === (int) $second->academic_class_id
            && ($first->section_id === null || $second->section_id === null || (int) $first->section_id === (int) $second->section_id);
    }

    private function sameBranch(?int $firstBranchId, ?int $secondBranchId): bool
    {
        return $firstBranchId === null || $secondBranchId === null || $firstBranchId === $secondBranchId;
    }

    /**
     * @param  array<int, array{entry_id:int, type:string, message:string}>  $conflicts
     * @param  array<string, bool>  $seenConflicts
     */
    private function addConflict(array &$conflicts, array &$seenConflicts, TimetableEntry $entry, string $type, string $message): void
    {
        $key = $entry->id.'|'.$type;
        if (isset($seenConflicts[$key])) {
            return;
        }
        $seenConflicts[$key] = true;
        $conflicts[] = ['entry_id' => (int) $entry->id, 'type' => $type, 'message' => $message];
    }

    /**
     * @return array<string, int>
     */
    private function studentCounts(Timetable $timetable, Collection $entries): array
    {
        $classNames = $entries->pluck('academicClass.name')->filter()->unique()->values();
        if ($classNames->isEmpty()) {
            return [];
        }

        $counts = DB::table('students')
            ->where('school_id', $timetable->school_id)
            ->where('academic_year_id', $timetable->academic_year_id)
            ->where('status', 'active')
            ->whereIn('class_name', $classNames)
            ->when($timetable->branch_id !== null, function ($query) use ($timetable): void {
                $query->where(function ($branchQuery) use ($timetable): void {
                    $branchQuery->whereNull('branch_id')->orWhere('branch_id', $timetable->branch_id);
                });
            })
            ->select('class_name', 'section', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('class_name', 'section')
            ->get();
        $result = [];

        foreach ($counts as $count) {
            $result[$count->class_name.'|'.$count->section] = (int) $count->aggregate;
            $result[$count->class_name.'|'] = ($result[$count->class_name.'|'] ?? 0) + (int) $count->aggregate;
        }

        return $result;
    }

    private function scopedQuery(Builder $query, ?int $branchId): Builder
    {
        return $query->where(function ($branchQuery) use ($branchId): void {
            if ($branchId === null) {
                $branchQuery->whereNull('branch_id');

                return;
            }
            $branchQuery->whereNull('branch_id')->orWhere('branch_id', $branchId);
        });
    }
}
