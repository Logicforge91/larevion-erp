<?php

namespace App\Http\Controllers;

use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {
    }

    public function index(): View { return $this->render('dashboard'); }

    public function show(string $screen): View { return $this->render($screen); }

    private function render(string $screen): View
    {
        $school = $this->workspace->current();
        $academicYear = $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured';
        $students = $school->exists ? $school->students()->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section'])->orderBy('last_name')->get() : collect();
        $subjects = $school->exists ? $school->subjects()->where('is_active', true)->orderBy('name')->pluck('name')->all() : [];

        return view('examination.index', [
            'school' => $school, 'screen' => $screen, 'activeSidebarKey' => 'examinations',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear,
            'academicYearOptions' => $school->exists ? $school->academicYears()->orderByDesc('starts_on')->pluck('name')->all() : [],
            'classOptions' => $school->exists ? $school->academicClasses()->orderBy('name')->pluck('name')->all() : [],
            'subjectOptions' => $subjects,
            'upcomingExams' => [], 'pendingMarks' => [], 'publishedResults' => [], 'exams' => [], 'timetableRows' => [],
            'subjects' => $subjects, 'students' => $students->map(fn ($student): array => $this->studentRow($student, $subjects))->all(),
            'grades' => [], 'verificationRows' => [], 'publishBatches' => [], 'performanceSubjects' => [], 'performanceStudents' => [],
            'reportCard' => $this->emptyReportCard(),
            'examSummary' => ['upcoming' => 0, 'pending' => 0, 'published' => 0, 'students' => $students->count()],
        ]);
    }

    private function studentRow($student, array $subjects): array
    {
        return [
            'initials' => $this->initials($student->full_name), 'name' => $student->full_name, 'admission' => $student->admission_number ?: '—', 'roll' => '—',
            'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: '—',
            'marks' => collect($subjects)->mapWithKeys(fn (string $subject): array => [$subject => ''])->all(),
        ];
    }

    private function emptyReportCard(): array
    {
        return ['student' => 'No student selected', 'admission' => '—', 'class' => '—', 'term' => '—', 'overall' => '—', 'grade' => '—', 'rank' => '—', 'attendance' => '—', 'marks' => [], 'principalRemark' => 'No published result is available.'];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }
}
