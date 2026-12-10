<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\User;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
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
            ? $school->academicClasses()->withCount('sections')->orderBy('name')->get()
            : collect();
        $sections = $school->exists && $screen === 'sections'
            ? AcademicSection::query()->where('school_id', $school->getKey())->with('academicClass:id,name,capacity')->orderBy('name')->get()
            : collect();
        $subjects = $school->exists && $screen === 'subjects'
            ? $school->subjects()->where('is_active', true)->orderBy('name')->get()
            : collect();
        $academicYearsForSetup = $years->where('status', 'open');
        $teachers = $school->exists && in_array($screen, ['classes', 'sections', 'allocation'], true)
            ? User::query()->where('school_id', $school->getKey())->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $enrollmentCounts = $school->exists && in_array($screen, ['classes', 'sections'], true)
            ? $school->students()
                ->where('status', 'active')
                ->select('class_name', 'section')
                ->selectRaw('COUNT(*) as student_count')
                ->groupBy('class_name', 'section')
                ->get()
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
            : Student::query()->whereRaw('1 = 0');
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
        $academicYear = $currentYear?->name ?? 'No academic year configured';
        $calendarMonth = now()->startOfMonth();

        return view('academic.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'academics',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'years' => $this->years($years),
            'terms' => $screen === 'terms' ? $this->terms($school) : [],
            'classes' => $this->classes($classes, $activeStudentsByClass),
            'sections' => $this->sections($sections, $activeStudentsByClassAndSection),
            'subjects' => $screen === 'subjects' ? $this->subjects($subjects, $school) : [],
            'academicYearsForSetup' => $academicYearsForSetup->map(fn (AcademicYear $year): array => ['id' => $year->id, 'name' => $year->name])->values()->all(),
            'academicClassesForSetup' => $school->exists && in_array($screen, ['sections', 'allocation'], true)
                ? $school->academicClasses()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'academic_year_id'])
                : collect(),
            'subjectsForSetup' => $school->exists && $screen === 'allocation'
                ? $school->subjects()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])
                : collect(),
            'teachers' => $teachers,
            'allocations' => $screen === 'allocation' ? $this->allocations($school) : [],
            'curriculum' => [],
            'curriculumSummary' => ['completion' => 0, 'completed' => 0, 'units' => 0],
            'calendarEvents' => [],
            'promotionStudents' => $promotionStudents,
            'promotionTotal' => $promotionTotal,
            'academicYear' => $academicYear,
            'academicYearOptions' => $years->pluck('name')->values()->all(),
            'academicYearsForTerms' => $years->where('status', 'open')->map(fn (AcademicYear $year): array => ['id' => $year->id, 'name' => $year->name])->values()->all(),
            'calendarMonth' => ['label' => $calendarMonth->format('F Y'), 'days' => $calendarMonth->daysInMonth, 'year' => $academicYear],
            'academicStats' => [
                'currentYear' => $academicYear,
                'activeTerms' => $currentYear?->terms_count ?? 0,
                'instructionalDays' => '—',
                'calendarEvents' => 0,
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
            'status' => $year->is_current ? 'Current' : 'Archived',
            'tone' => $year->is_current ? 'active' : 'information',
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
            'name' => $class->name,
            'code' => $class->code,
            'sections' => (string) $class->sections_count,
            'capacity' => (string) $class->capacity,
            'enrolled' => (string) $activeStudentsByClass->get($class->name, 0),
            'teacher' => 'Not assigned',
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
                'name' => $section->name,
                'class' => $section->academicClass?->name ?? '—',
                'students' => $count.' / '.$capacity,
                'teacher' => $section->class_teacher_id ? 'Assigned teacher' : 'Not assigned',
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
            'class' => $allocation->academicClass?->name ?? '—',
            'subject' => $allocation->subject?->name ?? '—',
            'code' => $allocation->subject?->code ?? '—',
            'teacher' => $allocation->teacher?->name ?? 'Not assigned',
            'periods' => $allocation->periods_per_week.' / week',
            'status' => $allocation->teacher_id ? 'Allocated' : 'Needs review',
            'tone' => $allocation->teacher_id ? 'approved' : 'pending',
        ])->all();
    }

    private function promotionStudent(Student $student): array
    {
        return [
            'name' => $student->full_name,
            'admission' => $student->admission_number,
            'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: 'Unassigned',
            'attendance' => '—',
            'average' => data_get($student->metadata, 'academic_average', '—'),
            'eligible' => $student->status === 'active',
        ];
    }

    private function allocationSummary(School $school): array
    {
        $summary = $school->exists
            ? SubjectAllocation::query()
                ->where('school_id', $school->getKey())
                ->selectRaw('COUNT(*) as total, COUNT(teacher_id) as complete')
                ->first()
            : null;
        $total = (int) ($summary->total ?? 0);
        $complete = (int) ($summary->complete ?? 0);

        return ['total' => $total, 'complete' => $complete, 'rate' => $total > 0 ? round(($complete / $total) * 100) : 0];
    }
}
