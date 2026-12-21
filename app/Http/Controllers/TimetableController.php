<?php

namespace App\Http\Controllers;

use App\Models\AttendancePolicy;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\TeacherAvailability;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Services\TimetableService;
use App\Support\Percentage;
use App\Support\SchoolWorkspace;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(Request $request, TimetableService $timetables): View
    {
        return $this->render('class', $request, $timetables);
    }

    public function class(Request $request, TimetableService $timetables): View
    {
        return $this->render('class', $request, $timetables);
    }

    public function teacher(Request $request, TimetableService $timetables): View
    {
        return $this->render('teacher', $request, $timetables);
    }

    public function substitution(Request $request, TimetableService $timetables): View
    {
        return $this->render('substitution', $request, $timetables);
    }

    private function render(string $screen, Request $request, TimetableService $timetables): View
    {
        $school = $this->workspace->current();
        $branchId = $this->workspace->selectedBranchId($school);
        $years = $school->exists ? $school->academicYears()->orderByDesc('is_current')->orderByDesc('starts_on')->get() : collect();
        $year = $years->firstWhere('id', $this->workspace->selectedAcademicYearId($school)) ?? $years->firstWhere('is_current', true) ?? $years->first();
        $classes = $school->exists ? $school->academicClasses()->where('academic_year_id', $year?->id)->with('sections:id,academic_class_id,name')->orderBy('name')->get() : collect();
        $class = $classes->firstWhere('id', $request->integer('class_id')) ?? $classes->first();
        $sectionId = $request->integer('section_id') ?: null;
        $teachers = $school->exists ? $school->users()->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();
        $selectedTeacher = $teachers->firstWhere('id', $request->integer('teacher_id')) ?? $teachers->first();
        $teacherId = $screen === 'teacher'
            ? $selectedTeacher?->id
            : null;
        $timetable = $school->exists && $year ? Timetable::query()
            ->where('school_id', $school->id)
            ->where('academic_year_id', $year->id)
            ->whereIn('status', ['draft', 'published'])
            ->when(in_array($screen, ['teacher', 'substitution'], true), fn ($query) => $query->where('status', 'published'))
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->get()
            ->sort(function (Timetable $left, Timetable $right) use ($screen, $branchId): int {
                $leftPriority = (in_array($screen, ['teacher', 'substitution'], true) || $left->status === 'published' ? 0 : 1)
                    + (($branchId !== null && (int) $left->branch_id === $branchId) ? 0 : 1);
                $rightPriority = (in_array($screen, ['teacher', 'substitution'], true) || $right->status === 'published' ? 0 : 1)
                    + (($branchId !== null && (int) $right->branch_id === $branchId) ? 0 : 1);
                if ($leftPriority !== $rightPriority) {
                    return $leftPriority <=> $rightPriority;
                }

                return $right->updated_at <=> $left->updated_at;
            })
            ->first() : null;
        $entries = $timetable ? TimetableEntry::query()->where('timetable_id', $timetable->id)->when($teacherId, fn ($query) => $query->where('teacher_id', $teacherId), fn ($query) => $query->where('academic_class_id', $class?->id)->when($sectionId, fn ($sectionQuery) => $sectionQuery->where('section_id', $sectionId)))->with(['period', 'subject', 'teacher:id,name', 'classroom', 'section'])->get() : collect();
        $dayLabels = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $dayNumbers = $this->workingDays($school);
        $days = array_map(fn (int $day): string => $dayLabels[$day], $dayNumbers);
        $periods = $school->exists ? Period::query()->where('school_id', $school->id)->where(function ($query) use ($branchId): void {
            $query->whereNull('branch_id')->when($branchId, fn ($branchQuery) => $branchQuery->orWhere('branch_id', $branchId));
        })->where('is_active', true)->where('is_break', false)->orderBy('period_number')->get() : collect();
        $timeSlots = $periods->map(function (Period $period) use ($entries, $dayNumbers): array {
            $lessons = [];
            foreach ($dayNumbers as $day) {
                $matchingEntries = $entries->filter(fn (TimetableEntry $item): bool => (int) $item->day_of_week === $day && (int) $item->period_id === (int) $period->id);
                $lessons[] = $matchingEntries->isNotEmpty()
                    ? ['subject' => $matchingEntries->map(fn (TimetableEntry $entry): string => ($entry->subject?->name ?? 'Lesson').($entry->section ? ' ('.$entry->section->name.')' : ''))->join(', '), 'teacher' => $matchingEntries->pluck('teacher.name')->filter()->unique()->join(', '), 'room' => $matchingEntries->pluck('classroom.name')->filter()->unique()->join(', '), 'color' => 'blue']
                    : ['subject' => '', 'teacher' => '', 'room' => '', 'color' => 'empty'];
            }

            return ['time' => substr($period->starts_at, 0, 5).'–'.substr($period->ends_at, 0, 5), 'period' => 'Period '.$period->period_number, 'lessons' => $lessons];
        })->all();
        $availability = $school->exists ? TeacherAvailability::query()->where('school_id', $school->id)->with('teacher:id,name')->get()->groupBy('teacher_id') : collect();
        $teacherAvailability = $availability->map(function ($records): array {
            $name = $records->first()?->teacher?->name ?? 'Teacher';
            $initials = collect(explode(' ', $name))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->join('');

            return ['name' => $name, 'initials' => $initials, 'availability' => $records->where('is_available', true)->count(), 'rate' => Percentage::format($records->where('is_available', true)->count(), $records->count())];
        })->values()->all();
        $classrooms = $school->exists ? Classroom::query()->where('school_id', $school->id)->where('is_active', true)->where(function ($query) use ($branchId): void {
            $query->whereNull('branch_id');
            if ($branchId) {
                $query->orWhere('branch_id', $branchId);
            }
        })->orderBy('name')->get()->map(fn (Classroom $room): array => ['name' => $room->name, 'type' => $room->building ?? 'Classroom', 'capacity' => $room->capacity.' seats', 'status' => 'Available'])->all() : [];
        $conflicts = $timetable ? collect($timetables->validate($timetable))->map(fn (array $conflict): array => ['time' => 'Schedule', 'title' => str($conflict['type'])->replace('_', ' ')->title()->toString(), 'copy' => $conflict['message'], 'tone' => 'warning'])->all() : [];
        $substitutionEntries = $screen === 'substitution' ? $entries->filter(fn (TimetableEntry $entry): bool => $entry->entry_type === 'lesson')->values() : collect();
        $academicYear = $year?->name ?? 'No academic year configured';

        return view('timetable.index', [
            'school' => $school, 'screen' => $screen, 'activeSidebarKey' => 'timetable', 'selectedTimetable' => $timetable,

            'academicYear' => $academicYear,
            'academicYears' => $years, 'classes' => $classes, 'selectedClass' => $class, 'selectedSectionId' => $sectionId, 'selectedTeacherId' => $teacherId, 'selectedYearId' => $year?->id,
            'branches' => $school->exists ? $school->branches()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(), 'selectedBranchId' => $branchId,
            'teachers' => $teachers, 'substitutionEntries' => $substitutionEntries,
            'academicYearOptions' => $years->pluck('name')->all(),
            'classOptions' => $classes->pluck('name')->all(),
            'sectionOptions' => $classes->flatMap->sections->pluck('name')->unique()->values()->all(),
            'days' => $days, 'timeSlots' => $timeSlots, 'teacherAvailability' => $teacherAvailability, 'classrooms' => $classrooms, 'conflicts' => $conflicts,
            'weekLabel' => now()->startOfWeek()->format('d M').' – '.now()->endOfWeek()->format('d M Y'),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function workingDays(School $school): array
    {
        $configuredDays = $school->exists
            ? AttendancePolicy::query()->where('school_id', $school->id)->first()?->working_days
            : null;

        if (! is_array($configuredDays) || $configuredDays === []) {
            return range(1, 5);
        }

        return collect($configuredDays)
            ->map(fn (mixed $day): int => (int) $day)
            ->filter(fn (int $day): bool => $day >= 1 && $day <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
