<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\AttendancePolicy;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\Subject;
use App\Models\TeacherAvailability;
use App\Models\TeacherSubstitution;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableVersion;
use App\Models\User;
use Carbon\Carbon;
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
        $workingDays = $this->workingDays($timetable->school_id);
        $allocations = SubjectAllocation::query()
            ->where('school_id', $timetable->school_id)
            ->whereIn('academic_class_id', $entries->pluck('academic_class_id')->unique()->values())
            ->whereIn('subject_id', $entries->pluck('subject_id')->unique()->values())
            ->whereIn('teacher_id', $entries->pluck('teacher_id')->filter()->unique()->values())
            ->get(['academic_class_id', 'subject_id', 'teacher_id'])
            ->mapWithKeys(fn (SubjectAllocation $allocation): array => [
                $allocation->academic_class_id.'|'.$allocation->subject_id.'|'.$allocation->teacher_id => true,
            ]);

        foreach ($entries as $entry) {
            if (! $entry->period || ! $entry->academicClass || ! $entry->teacher || ! $entry->subject) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'invalid_reference', 'Entry references a missing period, class, teacher, or subject.');

                continue;
            }

            if (! in_array((int) $entry->day_of_week, $workingDays, true)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'non_working_day', 'The lesson is scheduled on a configured non-working day.');
            }

            $allocationKey = $entry->academic_class_id.'|'.$entry->subject_id.'|'.$entry->teacher_id;
            if (! $allocations->has($allocationKey)) {
                $this->addConflict($conflicts, $seenConflicts, $entry, 'subject_allocation', 'Teacher is not allocated to the selected class and subject.');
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
            $workingDays = $this->workingDays($locked->school_id);

            foreach ($entries as $entry) {
                $this->validateReferences($locked, $entry, $workingDays);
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
            $workingDays = $this->workingDays($school->id);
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
     * Validate a date-specific substitute assignment against the published timetable and academic calendar.
     */
    public function assertSubstituteCanCover(TimetableEntry $entry, User $substituteTeacher, Carbon $substitutionDate): void
    {
        $timetable = $entry->relationLoaded('timetable') ? $entry->timetable : $entry->timetable()->firstOrFail();
        $period = $entry->relationLoaded('period') ? $entry->period : $entry->period()->first();
        $academicYear = $timetable->academicYear()->firstOrFail();
        $date = $substitutionDate->toDateString();

        abort_unless($timetable->status === 'published', 409, 'Substitutions require a published timetable.');
        abort_unless((int) $substituteTeacher->school_id === (int) $timetable->school_id && $substituteTeacher->role === 'teacher' && $substituteTeacher->is_active, 422, 'Substitute teacher is invalid for this school.');
        abort_unless((int) $entry->teacher_id !== (int) $substituteTeacher->id, 422, 'Substitute must differ from the scheduled teacher.');
        abort_unless($substitutionDate->dayOfWeekIso === (int) $entry->day_of_week, 422, 'Substitution date must match the timetable day.');
        abort_unless($date >= $academicYear->starts_on->toDateString() && $date <= $academicYear->ends_on->toDateString(), 422, 'Substitution date must fall within the academic year.');
        if ($timetable->effective_from) {
            abort_unless($date >= $timetable->effective_from->toDateString(), 422, 'Substitution date must fall within the timetable effective period.');
        }
        if ($timetable->effective_to) {
            abort_unless($date <= $timetable->effective_to->toDateString(), 422, 'Substitution date must fall within the timetable effective period.');
        }
        abort_unless(in_array((int) $entry->day_of_week, $this->workingDays($timetable->school_id), true), 422, 'Substitutions cannot be assigned on a configured non-working day.');
        abort_if($this->isHoliday($timetable, $date), 422, 'Substitutions cannot be assigned on an academic holiday.');
        abort_unless($period, 422, 'The timetable entry period is invalid.');

        $availability = TeacherAvailability::query()
            ->where('school_id', $timetable->school_id)
            ->where('teacher_id', $substituteTeacher->id)
            ->where('day_of_week', $entry->day_of_week)
            ->where(function ($query) use ($timetable): void {
                $query->whereNull('branch_id');
                if ($timetable->branch_id !== null) {
                    $query->orWhere('branch_id', $timetable->branch_id);
                }
            })
            ->get();
        abort_unless($this->isAvailable($availability, $period), 422, 'Substitute teacher is unavailable for this day or period.');

        $collision = TimetableEntry::query()
            ->where('school_id', $timetable->school_id)
            ->where('teacher_id', $substituteTeacher->id)
            ->where('day_of_week', $entry->day_of_week)
            ->whereKeyNot($entry->id)
            ->where('entry_type', 'lesson')
            ->whereHas('timetable', function ($query) use ($timetable): void {
                $query->where('academic_year_id', $timetable->academic_year_id)->where('status', 'published');
            })
            ->with('period')
            ->get()
            ->filter(fn (TimetableEntry $other): bool => $this->sameBranch($entry->branch_id, $other->branch_id) && $this->periodsOverlap($period, $other->period))
            ->isNotEmpty();
        abort_if($collision, 409, 'Substitute teacher already has a class at this time.');

        $existingSubstitution = TeacherSubstitution::query()
            ->where('school_id', $timetable->school_id)
            ->where('timetable_entry_id', $entry->id)
            ->whereDate('substitution_date', $date)
            ->first();
        $substitutionCollision = TeacherSubstitution::query()
            ->where('school_id', $timetable->school_id)
            ->where('substitute_teacher_id', $substituteTeacher->id)
            ->whereDate('substitution_date', $date)
            ->when($existingSubstitution, fn ($query) => $query->whereKeyNot($existingSubstitution->id))
            ->with(['entry.period', 'entry.timetable'])
            ->get()
            ->contains(function (TeacherSubstitution $other) use ($entry, $period): bool {
                $otherEntry = $other->entry;

                return $otherEntry
                    && ($otherEntry->entry_type ?? 'lesson') === 'lesson'
                    && $otherEntry->timetable?->status === 'published'
                    && (int) $otherEntry->day_of_week === (int) $entry->day_of_week
                    && $this->sameBranch($entry->branch_id, $otherEntry->branch_id)
                    && $this->periodsOverlap($period, $otherEntry->period);
            });
        abort_if($substitutionCollision, 409, 'Substitute teacher already has a class at this time.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateReferences(Timetable $timetable, array $data, array $workingDays): void
    {
        $schoolId = $timetable->school_id;
        abort_unless(AcademicClass::query()->where('school_id', $schoolId)->whereKey($data['academic_class_id'])->where('academic_year_id', $timetable->academic_year_id)->where('is_active', true)->exists(), 422, 'Class is outside the timetable school or academic year.');
        abort_unless(in_array((int) $data['day_of_week'], $workingDays, true), 422, 'Timetable entries cannot be scheduled on a configured non-working day.');
        abort_unless($this->scopedQuery(Period::query(), $timetable->branch_id)->where('school_id', $schoolId)->whereKey($data['period_id'])->where('is_active', true)->where('is_break', false)->exists(), 422, 'Period is invalid or inactive.');
        abort_unless(User::query()->where('school_id', $schoolId)->whereKey($data['teacher_id'])->where('role', 'teacher')->where('is_active', true)->exists(), 422, 'Teacher is invalid for this school.');
        abort_unless(Subject::query()->where('school_id', $schoolId)->whereKey($data['subject_id'])->where('is_active', true)->exists(), 422, 'Subject is invalid for this school.');
        abort_unless(SubjectAllocation::query()->where('school_id', $schoolId)->where('academic_class_id', $data['academic_class_id'])->where('subject_id', $data['subject_id'])->where('teacher_id', $data['teacher_id'])->exists(), 422, 'Teacher must be allocated to the selected class subject.');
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
        return $firstBranchId === null || $secondBranchId === null || (int) $firstBranchId === (int) $secondBranchId;
    }

    /**
     * @return array<int, int>
     */
    private function workingDays(int $schoolId): array
    {
        $workingDays = AttendancePolicy::query()->where('school_id', $schoolId)->first()?->working_days;
        if (! is_array($workingDays) || $workingDays === []) {
            return range(1, 5);
        }

        return collect($workingDays)
            ->map(fn (mixed $day): int => (int) $day)
            ->filter(fn (int $day): bool => $day >= 1 && $day <= 7)
            ->unique()
            ->values()
            ->all();
    }

    private function isHoliday(Timetable $timetable, string $date): bool
    {
        $policyHolidays = AttendancePolicy::query()->where('school_id', $timetable->school_id)->first()?->holidays ?? [];
        if (is_array($policyHolidays) && in_array($date, array_map(static fn (mixed $holiday): string => (string) $holiday, $policyHolidays), true)) {
            return true;
        }

        return AcademicHoliday::query()
            ->where('school_id', $timetable->school_id)
            ->where('type', 'holiday')
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->where(function (Builder $query) use ($timetable): void {
                $query->whereNull('academic_year_id')->orWhere('academic_year_id', $timetable->academic_year_id);
            })
            ->where(function (Builder $query) use ($timetable): void {
                $query->whereNull('branch_id');
                if ($timetable->branch_id !== null) {
                    $query->orWhere('branch_id', $timetable->branch_id);
                }
            })
            ->exists();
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

        $counts = Student::query()
            ->where('school_id', $timetable->school_id)
            ->where('academic_year_id', $timetable->academic_year_id)
            ->where('status', 'active')
            ->whereIn('class_name', $classNames)
            ->when($timetable->branch_id !== null, function ($query) use ($timetable): void {
                $query->where(function ($branchQuery) use ($timetable): void {
                    $branchQuery->whereNull('branch_id')->orWhere('branch_id', $timetable->branch_id);
                });
            })
            ->get(['class_name', 'section'])
            ->groupBy(fn (Student $student): string => $student->class_name.'|'.$student->section)
            ->map(fn (Collection $students): object => (object) [
                'class_name' => $students->first()?->class_name,
                'section' => $students->first()?->section,
                'aggregate' => $students->count(),
            ]);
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
