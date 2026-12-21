<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Curriculum;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\User;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('academic-year');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $school = $this->workspace->current();
        $years = $school->exists ? $school->academicYears()->withCount('terms')->orderByDesc('starts_on')->get() : collect();
        $classes = $school->exists && in_array($screen, ['classes', 'promotion'], true)
            ? $school->academicClasses()->with(['sections.classTeacher:id,name'])->withCount('sections')->orderBy('name')->get()
            : collect();
        $sections = $school->exists && $screen === 'sections'
            ? AcademicSection::query()->where('school_id', $school->getKey())->with(['academicClass:id,name,capacity,academic_year_id', 'classTeacher:id,name'])->orderBy('name')->get()
            : collect();
        $subjects = $school->exists && $screen === 'subjects'
            ? $school->subjects()->orderBy('name')->get()
            : collect();
        $curriculumRecords = $school->exists && $screen === 'curriculum'
            ? Curriculum::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'subject:id,name', 'topics'])->orderBy('name')->get()
            : collect();
        $academicYearsForSetup = $years->whereIn('status', ['open', 'active']);
        $teachers = $school->exists && in_array($screen, ['classes', 'sections', 'allocation'], true)
            ? User::query()->where('school_id', $school->getKey())->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $enrollmentCounts = $school->exists && in_array($screen, ['classes', 'sections'], true)
            ? $school->students()
                ->where('status', 'active')
                ->get()
                ->groupBy(fn (Student $student): string => serialize([$student->class_name, $student->section]))
                ->map(fn (Collection $students): object => (object) [
                    'class_name' => $students->first()?->class_name,
                    'section' => $students->first()?->section,
                    'student_count' => $students->count(),
                ])
            : collect();
        $activeStudentsByClass = $enrollmentCounts
            ->groupBy('class_name')
            ->map(fn (Collection $students): int => (int) $students->sum('student_count'));
        $activeStudentsByClassAndSection = $enrollmentCounts->mapWithKeys(fn (object $row): array => [
            serialize([$row->class_name, $row->section]) => (int) $row->student_count,
        ]);
        $currentYear = $years->firstWhere('is_current', true);
        $promotionQuery = $school->exists
            ? $school->students()
            : Student::query()->whereKey([]);
        $promotionStudents = $screen === 'promotion'
            ? $promotionQuery
                ->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'status', 'metadata'])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->orderBy('id')
                ->paginate(100)
                ->through(fn (Student $student): array => $this->promotionStudent($student))
            : collect();
        $promotionEligible = $school->exists && $screen === 'promotion'
            ? $promotionQuery->clone()->where('status', 'active')->count()
            : 0;
        $promotionTotal = $promotionStudents instanceof LengthAwarePaginator ? $promotionStudents->total() : 0;
        $classRows = $this->classes($classes, $activeStudentsByClass);
        $sectionRows = $this->sections($sections, $activeStudentsByClassAndSection);
        $subjectRows = $screen === 'subjects' ? $this->subjects($subjects, $school) : [];
        $allocationRows = $screen === 'allocation' ? $this->allocations($school) : [];
        $academicYear = $currentYear?->name ?? 'No academic year configured';
        $calendarMonth = now()->startOfMonth();
        $calendarLeadingBlanks = array_fill(0, max($calendarMonth->dayOfWeekIso - 1, 0), null);
        $calendarDays = collect(range(1, $calendarMonth->daysInMonth))
            ->map(fn (int $day): array => ['number' => $day, 'is_today' => $day === now()->day])
            ->all();
        $calendarEvents = $screen === 'calendar' && $school->exists
            ? AcademicHoliday::query()->where('school_id', $school->getKey())->whereDate('ends_on', '>=', today())->with('branch:id,name')->orderBy('starts_on')->limit(50)->get()->map(fn (AcademicHoliday $event): array => [
                'id' => $event->id,
                'academic_year_id' => $event->academic_year_id,
                'branch_id' => $event->branch_id,
                'starts_on' => $event->starts_on?->format('Y-m-d'),
                'ends_on' => $event->ends_on?->format('Y-m-d'),
                'date' => $event->starts_on?->format('d') ?: '—',
                'month' => $event->starts_on?->format('M') ?: '—',
                'title' => $event->name,
                'description' => $event->description,
                'type' => ucfirst($event->type).($event->branch ? ' · '.$event->branch->name : ' · All branches'),
                'tone' => match ($event->type) {
                    'exam' => 'purple',
                    'event' => 'blue',
                    'working_day' => 'green',
                    default => 'orange',
                },
            ])->all()
            : [];

        return view('academic.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'academics',

            'years' => $this->years($years),
            'terms' => $screen === 'terms' ? $this->terms($school) : [],
            'classes' => $classRows,
            'sections' => $sectionRows,
            'subjects' => $subjectRows,
            'academicYearsForSetup' => $academicYearsForSetup->map(fn (AcademicYear $year): array => ['id' => $year->id, 'name' => $year->name])->values()->all(),
            'academicClassesForSetup' => $school->exists && in_array($screen, ['sections', 'allocation', 'curriculum'], true)
                ? $school->academicClasses()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'academic_year_id'])
                : collect(),
            'subjectsForSetup' => $school->exists && in_array($screen, ['allocation', 'curriculum'], true)
                ? $school->subjects()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])
                : collect(),
            'teachers' => $teachers,
            'allocations' => $allocationRows,
            'allocationClassOptions' => collect($allocationRows)->pluck('class')->filter()->unique()->sort()->values()->all(),
            'allocationUpdatedAt' => $school->exists && $screen === 'allocation' && ($updatedAt = SubjectAllocation::query()->where('school_id', $school->getKey())->max('updated_at'))
                ? Carbon::parse($updatedAt)->format('d M Y H:i')
                : 'No allocation data yet',
            'sectionClassOptions' => collect($sectionRows)->pluck('class')->filter()->unique()->sort()->values()->all(),
            'subjectTypeOptions' => collect($subjectRows)->pluck('type')->map(fn (string $type): string => strtolower($type))->filter()->unique()->sort()->values()->all(),
            'curriculum' => $this->curriculum($curriculumRecords, $school),
            'curriculumSummary' => $this->curriculumSummary($curriculumRecords),
            'calendarEvents' => $calendarEvents,
            'calendarBranches' => $school->exists ? $school->branches()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'promotionStudents' => $promotionStudents,
            'promotionTotal' => $promotionTotal,
            'academicYear' => $academicYear,
            'currentAcademicYearId' => $currentYear?->id,
            'academicYearOptions' => $years->pluck('name')->values()->all(),
            'academicYearsForTerms' => $years->whereIn('status', ['open', 'active'])->map(fn (AcademicYear $year): array => ['id' => $year->id, 'name' => $year->name])->values()->all(),
            'calendarMonth' => [
                'label' => $calendarMonth->format('F Y'),
                'days' => $calendarMonth->daysInMonth,
                'year' => $calendarMonth->format('Y'),
                'academic_year' => $academicYear,
                'iso' => $calendarMonth->toDateString(),
            ],
            'calendarLeadingBlanks' => $calendarLeadingBlanks,
            'calendarDays' => $calendarDays,
            'academicClientData' => [
                'screen' => $screen,
                'classes' => $classRows,
                'sections' => $sectionRows,
                'subjects' => $subjectRows,
                'allocations' => $allocationRows,
                'calendarEvents' => $calendarEvents,
            ],
            'academicStats' => [
                'currentYear' => $academicYear,
                'activeTerms' => $currentYear?->terms_count ?? 0,
                'instructionalDays' => $currentYear?->starts_on && $currentYear?->ends_on
                    ? max($currentYear->starts_on->diffInDays($currentYear->ends_on) + 1, 0)
                    : '—',
                'calendarEvents' => $school->exists ? AcademicHoliday::query()->where('school_id', $school->getKey())->count() : 0,
            ],
            'classStats' => [
                'active' => $classes->where('is_active', true)->count(),
                'capacity' => $classes->sum('capacity'),
                'enrolled' => (int) $enrollmentCounts->sum('student_count'),
                'sections' => (int) $classes->sum('sections_count'),
            ],
            'allocationSummary' => $screen === 'allocation' ? $this->allocationSummary($school) : ['total' => 0, 'complete' => 0, 'rate' => 0],
            'promotionEligible' => $promotionEligible,
        ]);
    }

    private function years($years): array
    {
        return $years->map(fn (AcademicYear $year): array => [
            'id' => $year->id,
            'name' => $year->name,
            'starts_on' => $year->starts_on?->format('Y-m-d'),
            'ends_on' => $year->ends_on?->format('Y-m-d'),
            'start' => $year->starts_on?->format('d M Y') ?: '—',
            'end' => $year->ends_on?->format('d M Y') ?: '—',
            'terms' => $year->terms_count.' terms',
            'status' => $year->status === 'closed' ? 'Closed' : ($year->is_current ? 'Current' : 'Open'),
            'tone' => $year->status === 'closed' ? 'inactive' : ($year->is_current ? 'active' : 'information'),
        ])->all();
    }

    private function terms(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return AcademicTerm::query()->where('school_id', $school->getKey())->with('academicYear:id,name')->orderBy('starts_on')->get()->map(fn (AcademicTerm $term): array => [
            'id' => $term->id,
            'academic_year_id' => $term->academic_year_id,
            'name' => $term->name,
            'year' => $term->academicYear?->name ?? '—',
            'start' => $term->starts_on?->format('d M Y') ?: '—',
            'end' => $term->ends_on?->format('d M Y') ?: '—',
            'status' => ucfirst($term->status),
            'tone' => $term->status === 'active' ? 'active' : 'information',
        ])->all();
    }

    private function classes(Collection $classes, Collection $activeStudentsByClass): array
    {
        return $classes->map(fn (AcademicClass $class): array => [
            'id' => $class->id,
            'academic_year_id' => $class->academic_year_id,
            'name' => $class->name,
            'code' => $class->code,
            'sections' => (string) $class->sections_count,
            'capacity' => (string) $class->capacity,
            'enrolled' => (string) $activeStudentsByClass->get($class->name, 0),
            'teacher' => $class->sections->pluck('classTeacher.name')->filter()->unique()->join(', ') ?: 'Not assigned',
            'status' => $class->is_active ? 'Active' : 'Inactive',
            'tone' => $class->is_active ? 'active' : 'inactive',
        ])->all();
    }

    private function sections(Collection $sections, Collection $activeStudentsByClassAndSection): array
    {
        return $sections->map(function (AcademicSection $section) use ($activeStudentsByClassAndSection): array {
            $count = $activeStudentsByClassAndSection->get(serialize([$section->academicClass?->name, $section->name]), 0);
            $capacity = (int) ($section->academicClass?->capacity ?? 0);
            $available = max($capacity - $count, 0);

            return [
                'id' => $section->id,
                'academic_class_id' => $section->academic_class_id,
                'class_teacher_id' => $section->class_teacher_id,
                'capacity' => $section->capacity,
                'name' => $section->name,
                'class' => $section->academicClass?->name ?? '—',
                'students' => $count.' / '.$capacity,
                'teacher' => $section->classTeacher?->name ?: 'Not assigned',
                'room' => $section->room ?: 'Not assigned',
                'status' => $available === 0 ? 'Full' : $available.' places',
                'tone' => $available === 0 ? 'warning' : 'active',
            ];
        })->all();
    }

    private function subjects($subjects, School $school): array
    {
        $classesBySubject = $school->exists ? SubjectAllocation::query()->where('school_id', $school->getKey())->with('academicClass:id,name')->get()->groupBy('subject_id') : collect();

        return $subjects->map(fn (Subject $subject): array => [
            'id' => $subject->id,
            'code' => $subject->code,
            'name' => $subject->name,
            'type' => ucfirst($subject->type),
            'marks' => (string) $subject->maximum_marks,
            'classes' => $classesBySubject->get($subject->id, collect())->pluck('academicClass.name')->filter()->join(', ') ?: 'Not allocated',
            'status' => $subject->is_active ? 'Active' : 'Inactive',
            'tone' => $subject->is_active ? 'active' : 'inactive',
        ])->all();
    }

    private function allocations(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return SubjectAllocation::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'subject:id,name,code', 'teacher:id,name'])->orderBy('academic_class_id')->get()->map(fn (SubjectAllocation $allocation): array => [
            'id' => $allocation->id,
            'academic_class_id' => $allocation->academic_class_id,
            'subject_id' => $allocation->subject_id,
            'teacher_id' => $allocation->teacher_id,
            'class' => $allocation->academicClass?->name ?? '—',
            'subject' => $allocation->subject?->name ?? '—',
            'code' => $allocation->subject?->code ?? '—',
            'teacher' => $allocation->teacher?->name ?? 'Not assigned',
            'teacher_initials' => $this->initials($allocation->teacher?->name ?? 'Not assigned'),
            'periods' => $allocation->periods_per_week.' / week',
            'status' => $allocation->teacher_id ? 'Allocated' : 'Needs review',
            'tone' => $allocation->teacher_id ? 'approved' : 'pending',
        ])->all();
    }

    private function curriculum(Collection $curriculums, School $school): array
    {
        $allocations = $school->exists
            ? SubjectAllocation::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'subject:id,name', 'teacher:id,name'])->get()
            : collect();

        return $curriculums->values()->map(function (Curriculum $curriculum, int $index) use ($allocations): array {
            $topics = $curriculum->topics;
            $completed = $topics->where('status', 'completed')->count();
            $allocation = $allocations->first(function (SubjectAllocation $item) use ($curriculum): bool {
                return (int) $item->academic_class_id === (int) $curriculum->academic_class_id
                    && ($curriculum->subject_id === null || (int) $item->subject_id === (int) $curriculum->subject_id);
            });
            $lastUpdated = $topics->max('updated_at') ?: $curriculum->updated_at;

            return [
                'id' => $curriculum->id,
                'class' => $curriculum->academicClass?->name ?: 'All classes',
                'subject' => $curriculum->subject?->name ?: $curriculum->name,
                'teacher' => $allocation?->teacher?->name ?: 'No teacher allocated',
                'completed' => $completed,
                'units' => $topics->count(),
                'progress' => ($topics->count() > 0 ? (int) round(($completed / $topics->count()) * 100) : 0).'%',
                'review' => $lastUpdated?->format('d M Y') ?: 'Not reviewed',
                'tone' => ['purple', 'blue', 'green', 'orange'][$index % 4],
                'topics' => $topics->map(fn ($topic): array => ['id' => $topic->id, 'title' => $topic->title, 'status' => $topic->status])->values()->all(),
            ];
        })->all();
    }

    private function curriculumSummary(Collection $curriculums): array
    {
        $units = $curriculums->sum(fn (Curriculum $curriculum): int => $curriculum->topics->count());
        $completed = $curriculums->sum(fn (Curriculum $curriculum): int => $curriculum->topics->where('status', 'completed')->count());

        return ['completion' => $units > 0 ? (int) round(($completed / $units) * 100) : 0, 'completed' => $completed, 'units' => $units];
    }

    private function promotionStudent(Student $student): array
    {
        return [
            'name' => $student->full_name,
            'initials' => $this->initials($student->full_name),
            'admission' => $student->admission_number,
            'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: 'Unassigned',
            'attendance' => '—',
            'average' => data_get($student->metadata, 'academic_average', '—'),
            'eligible' => $student->status === 'active',
        ];
    }

    private function allocationSummary(School $school): array
    {
        $allocations = $school->exists
            ? SubjectAllocation::query()->where('school_id', $school->getKey())->get(['teacher_id'])
            : collect();
        $total = $allocations->count();
        $complete = $allocations->whereNotNull('teacher_id')->count();

        return ['total' => $total, 'complete' => $complete, 'rate' => $total > 0 ? round(($complete / $total) * 100) : 0];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))
            ->filter()
            ->map(fn (string $part): string => strtoupper($part[0]))
            ->take(2)
            ->implode('') ?: '—';
    }
}
