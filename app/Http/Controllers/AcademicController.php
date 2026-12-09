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
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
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
        $students = $school->exists ? $school->students()->select(['id', 'class_name', 'section', 'status'])->get() : collect();
        $years = $school->exists ? $school->academicYears()->withCount('terms')->orderByDesc('starts_on')->get() : collect();
        $classes = $school->exists ? $school->academicClasses()->withCount('sections')->get() : collect();
        $sections = $school->exists ? AcademicSection::query()->where('school_id', $school->getKey())->with('academicClass:id,name,capacity')->get() : collect();
        $subjects = $school->exists ? $school->subjects()->where('is_active', true)->orderBy('name')->get() : collect();
        $currentYear = $years->firstWhere('is_current', true);
        $promotionStudents = $this->promotionStudents($students);
        $academicYear = $currentYear?->name ?? 'No academic year configured';
        $calendarMonth = now()->startOfMonth();

        return view('academic.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'academics',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'years' => $this->years($years),
            'terms' => $this->terms($school),
            'classes' => $this->classes($classes, $students),
            'sections' => $this->sections($sections, $students),
            'subjects' => $this->subjects($subjects, $school),
            'allocations' => $this->allocations($school),
            'curriculum' => [],
            'curriculumSummary' => ['completion' => 0, 'completed' => 0, 'units' => 0],
            'calendarEvents' => [],
            'promotionStudents' => $promotionStudents,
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
                'enrolled' => $students->where('status', 'active')->count(),
                'sections' => $sections->count(),
            ],
            'allocationSummary' => $this->allocationSummary($school),
            'promotionEligible' => $promotionStudents->where('eligible', true)->count(),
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

    private function classes($classes, $students): array
    {
        return $classes->map(fn (AcademicClass $class): array => [
            'name' => $class->name,
            'code' => $class->code,
            'sections' => (string) $class->sections_count,
            'capacity' => (string) $class->capacity,
            'enrolled' => (string) $students->where('class_name', $class->name)->where('status', 'active')->count(),
            'teacher' => 'Not assigned',
            'status' => $class->is_active ? 'Active' : 'Inactive',
            'tone' => $class->is_active ? 'active' : 'inactive',
        ])->all();
    }

    private function sections($sections, $students): array
    {
        return $sections->map(function (AcademicSection $section) use ($students): array {
            $count = $students->where('class_name', $section->academicClass?->name)->where('section', $section->name)->where('status', 'active')->count();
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

        return SubjectAllocation::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'subject:id,name,code'])->orderBy('academic_class_id')->get()->map(fn (SubjectAllocation $allocation): array => [
            'class' => $allocation->academicClass?->name ?? '—',
            'subject' => $allocation->subject?->name ?? '—',
            'code' => $allocation->subject?->code ?? '—',
            'teacher' => $allocation->teacher_id ? 'Assigned teacher' : 'Not assigned',
            'periods' => $allocation->periods_per_week.' / week',
            'status' => $allocation->teacher_id ? 'Allocated' : 'Needs review',
            'tone' => $allocation->teacher_id ? 'approved' : 'pending',
        ])->all();
    }

    private function promotionStudents($students)
    {
        return $students->map(fn (Student $student): array => [
            'name' => $student->full_name,
            'admission' => $student->admission_number,
            'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: 'Unassigned',
            'attendance' => '—',
            'average' => data_get($student->metadata, 'academic_average', '—'),
            'eligible' => $student->status === 'active',
        ]);
    }

    private function allocationSummary(School $school): array
    {
        $total = $school->exists ? SubjectAllocation::query()->where('school_id', $school->getKey())->count() : 0;
        $complete = $school->exists ? SubjectAllocation::query()->where('school_id', $school->getKey())->whereNotNull('teacher_id')->count() : 0;

        return ['total' => $total, 'complete' => $complete, 'rate' => $total > 0 ? round(($complete / $total) * 100) : 0];
    }
}
