<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\GradingSystem;
use App\Models\ReportCard;
use App\Models\ResultItem;
use App\Models\StudentMark;
use App\Models\StudentResult;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('dashboard');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $school = $this->workspace->current();
        $academicYear = $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured';
        $academicYears = $school->exists ? $school->academicYears()->select(['id', 'name', 'is_current'])->orderByDesc('starts_on')->get() : collect();
        $academicClasses = $school->exists ? $school->academicClasses()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get() : collect();
        $subjectRecords = $school->exists ? $school->subjects()->where('is_active', true)->select(['id', 'name', 'maximum_marks'])->orderBy('name')->get() : collect();
        $students = $school->exists ? $school->students()->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'roll_number'])->orderBy('last_name')->get() : collect();
        $subjects = $subjectRecords->pluck('name')->all();
        $exams = $school->exists ? Exam::query()->with(['subjects.subject', 'subjects.academicClass', 'subjects.academicSection', 'subjects.assessments'])->where('school_id', $school->getKey())->latest('starts_on')->latest('id')->get() : collect();
        $markRecords = $school->exists ? StudentMark::query()->with(['exam', 'examSubject.subject', 'examSubject.academicClass', 'examSubject.academicSection', 'assessment', 'student'])->where('school_id', $school->getKey())->latest('updated_at')->get() : collect();
        $publishedResultRecords = $school->exists ? StudentResult::query()->with(['exam', 'student'])->where('school_id', $school->getKey())->where('status', 'published')->latest('published_at')->get() : collect();
        $schedules = $school->exists ? ExamSchedule::query()->with(['exam', 'examSubject.subject', 'examSubject.academicClass', 'examSubject.academicSection'])->where('school_id', $school->getKey())->orderBy('exam_date')->orderBy('starts_at')->get() : collect();
        $gradingSystem = $school->exists ? GradingSystem::query()->with('gradeRanges')->where('school_id', $school->getKey())->orderByDesc('is_default')->latest('id')->first() : null;
        $performanceResults = $school->exists ? StudentResult::query()->with(['student', 'items.subject'])->where('school_id', $school->getKey())->where('status', 'published')->get() : collect();
        $reportCard = $school->exists ? ReportCard::query()->with(['exam.academicYear', 'exam.academicTerm', 'student', 'studentResult.items.subject'])->where('school_id', $school->getKey())->where('status', 'published')->latest('published_at')->first() : null;
        $marksByStudentAndSubject = $markRecords->filter(fn (StudentMark $mark): bool => $mark->student !== null && $mark->examSubject?->subject !== null)->groupBy(fn (StudentMark $mark): string => $mark->student_id.'|'.$mark->examSubject->subject->name);

        return view('examination.index', [
            'school' => $school, 'screen' => $screen, 'activeSidebarKey' => 'examinations',

            'academicYear' => $academicYear,
            'academicYearOptions' => $academicYears->pluck('name')->all(),
            'academicYearRecords' => $academicYears->map(fn ($year): array => ['id' => $year->getKey(), 'name' => $year->name, 'is_current' => $year->is_current])->all(),
            'classOptions' => $academicClasses->pluck('name')->all(),
            'classRecords' => $academicClasses->map(fn ($class): array => ['id' => $class->getKey(), 'name' => $class->name])->all(),
            'subjectOptions' => $subjects,
            'subjectRecords' => $subjectRecords->map(fn ($subject): array => ['id' => $subject->getKey(), 'name' => $subject->name, 'maximum_marks' => (float) ($subject->maximum_marks ?: 100)])->all(),
            'upcomingExams' => $this->upcomingExams($exams),
            'pendingMarks' => $this->pendingMarks($markRecords),
            'publishedResults' => $this->publishedResults($publishedResultRecords),
            'exams' => $exams->map(fn (Exam $exam): array => ['id' => $exam->getKey(), 'name' => $exam->name, 'status' => $exam->status])->all(),
            'timetableRows' => $this->timetableRows($schedules),
            'subjects' => $subjects,
            'students' => $students->map(fn ($student): array => $this->studentRow($student, $subjects, $marksByStudentAndSubject))->all(),
            'markContext' => $this->markContext($exams, $students, $markRecords),
            'grades' => $gradingSystem?->gradeRanges->map(fn ($grade): array => [
                'grade' => $grade->grade,
                'range' => (float) $grade->minimum_percentage.' – '.(float) $grade->maximum_percentage.'%',
                'min' => (float) $grade->minimum_percentage,
                'max' => (float) $grade->maximum_percentage,
                'points' => $grade->grade_point ?? '—',
                'remark' => ucfirst((string) ($grade->result_status ?: 'pass')),
            ])->all() ?? [],
            'verificationRows' => $verificationRows = $this->verificationRows($markRecords),
            'verificationSummary' => $this->verificationSummary($verificationRows),
            'publishBatches' => $exams->filter(fn (Exam $exam): bool => in_array($exam->status, ['marks_verified', 'calculated', 'results_calculated', 'approved', 'published'], true))->map(fn (Exam $exam): array => [
                'id' => $exam->getKey(),
                'exam' => $exam->name,
                'status' => ucfirst(str_replace('_', ' ', $exam->status)),
                'tone' => $this->statusTone($exam->status),
            ])->values()->all(),
            'performanceSubjects' => $this->performanceSubjects($performanceResults),
            'performanceStudents' => $this->performanceStudents($performanceResults),
            'reportCard' => $this->reportCard($reportCard),
            'examSummary' => [
                'upcoming' => $exams->filter(fn (Exam $exam): bool => $exam->starts_on?->isFuture() || $exam->starts_on?->isToday())->count(),
                'pending' => $markRecords->where('verification_status', 'pending')->count(),
                'published' => $exams->where('status', 'published')->count(),
                'students' => $students->count(),
            ],
        ]);
    }

    private function studentRow($student, array $subjects, Collection $marksByStudentAndSubject): array
    {
        return [
            'initials' => $this->initials($student->full_name), 'name' => $student->full_name, 'admission' => $student->admission_number ?: '—', 'roll' => $student->roll_number ?: '—',
            'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: '—',
            'marks' => collect($subjects)->mapWithKeys(function (string $subject) use ($student, $marksByStudentAndSubject): array {
                $mark = $marksByStudentAndSubject->get($student->getKey().'|'.$subject)?->first();

                return [$subject => $mark?->marks ?? ''];
            })->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function markContext(Collection $exams, Collection $students, Collection $marks): array
    {
        $exam = $exams->first();
        $examSubjects = $exam?->subjects ?? collect();
        $subjects = $examSubjects->map(function (ExamSubject $examSubject): ?array {
            $assessment = $examSubject->assessments->sortBy('sort_order')->first();

            if (! $assessment) {
                return null;
            }

            return [
                'id' => (int) $examSubject->getKey(),
                'name' => $examSubject->subject?->name ?: 'Subject',
                'assessment_id' => (int) $assessment->getKey(),
                'maximum_marks' => (float) $assessment->maximum_marks,
                'class' => $examSubject->academicClass?->name,
                'section' => $examSubject->academicSection?->name,
            ];
        })->filter()->values();

        $rows = $students->map(function ($student) use ($exam, $subjects, $marks): array {
            $marksBySubject = $subjects->mapWithKeys(function (array $subject) use ($exam, $student, $marks): array {
                $mark = $marks->first(fn (StudentMark $record): bool => (int) $record->exam_id === (int) $exam?->getKey()
                    && (int) $record->student_id === (int) $student->getKey()
                    && (int) $record->exam_subject_id === (int) $subject['id']);

                return [(string) $subject['id'] => $mark?->marks === null ? '' : (string) $mark->marks];
            });

            return [
                'id' => (int) $student->getKey(),
                'initials' => $this->initials($student->full_name),
                'name' => $student->full_name,
                'roll' => $student->roll_number ?: '—',
                'class' => $this->classLabel($student->class_name, $student->section),
                'marks' => $marksBySubject->all(),
            ];
        })->values();

        return [
            'exam_id' => $exam?->getKey(),
            'exam_name' => $exam?->name,
            'exams' => $exams->map(fn (Exam $record): array => [
                'id' => $record->getKey(),
                'name' => $record->name,
                'status' => $record->status,
            ])->values()->all(),
            'subjects' => $subjects->all(),
            'students' => $rows->all(),
            'max_marks' => $subjects->sum('maximum_marks'),
        ];
    }

    private function upcomingExams(Collection $exams): array
    {
        return $exams->filter(fn (Exam $exam): bool => $exam->starts_on?->isFuture() || $exam->starts_on?->isToday())->take(6)->map(fn (Exam $exam): array => [
            'date' => $exam->starts_on?->toDateString() ?: today()->toDateString(),
            'name' => $exam->name,
            'class' => $exam->subjects->pluck('academicClass.name')->filter()->unique()->implode(', ') ?: 'All classes',
            'duration' => $exam->starts_on && $exam->ends_on ? $exam->starts_on->diffInDays($exam->ends_on) + 1 .' days' : 'Date to be confirmed',
            'status' => ucfirst(str_replace('_', ' ', $exam->status)),
            'tone' => $this->statusTone($exam->status),
        ])->values()->all();
    }

    private function pendingMarks(Collection $marks): array
    {
        return $marks->where('verification_status', 'pending')->groupBy('exam_subject_id')->map(function (Collection $subjectMarks): array {
            $mark = $subjectMarks->first();
            $examSubject = $mark->examSubject;

            return [
                'subject' => $examSubject?->subject?->name ?: 'Subject',
                'exam' => $mark->exam?->name ?: 'Examination',
                'classes' => $this->classLabel($examSubject?->academicClass?->name, $examSubject?->academicSection?->name),
                'pending' => $subjectMarks->count(),
                'due' => $mark->exam?->ends_on?->format('d M Y') ?: 'No due date',
                'tone' => 'pending',
            ];
        })->values()->take(6)->all();
    }

    private function publishedResults(Collection $results): array
    {
        return $results->groupBy('exam_id')->map(function (Collection $examResults): array {
            $exam = $examResults->first()->exam;

            return [
                'name' => $exam?->name ?: 'Examination',
                'classes' => 'Published result batch',
                'students' => $examResults->pluck('student_id')->unique()->count(),
                'published' => $examResults->max('published_at')?->format('d M Y') ?: '—',
                'status' => 'Published',
                'tone' => 'approved',
            ];
        })->values()->take(6)->all();
    }

    private function timetableRows(Collection $schedules): array
    {
        return $schedules->map(fn (ExamSchedule $schedule): array => [
            'date' => $schedule->exam_date?->format('d M Y') ?: '—',
            'time' => trim(($schedule->starts_at ?: '').' – '.($schedule->ends_at ?: '')) ?: '—',
            'subject' => $schedule->examSubject?->subject?->name ?: '—',
            'class' => $this->classLabel($schedule->examSubject?->academicClass?->name, $schedule->examSubject?->academicSection?->name),
            'duration' => $schedule->duration_minutes ? $schedule->duration_minutes.' min' : '—',
            'room' => $schedule->room ?: '—',
            'status' => ucfirst(str_replace('_', ' ', $schedule->exam?->status ?: 'scheduled')),
        ])->all();
    }

    private function verificationRows(Collection $marks): array
    {
        return $marks->map(fn (StudentMark $mark): array => [
            'id' => $mark->getKey(),
            'exam_id' => $mark->exam_id,
            'exam_subject_id' => $mark->exam_subject_id,
            'tone' => match ($mark->verification_status) {
                'verified' => 'approved',
                'rejected' => 'inactive',
                default => 'pending',
            },
            'student' => $mark->student?->full_name ?: '—',
            'exam' => $mark->exam?->name ?: '—',
            'subject' => $mark->examSubject?->subject?->name ?: '—',
            'marks' => $mark->marks === null ? ucfirst((string) $mark->status) : $mark->marks,
            'submitted' => $mark->updated_at?->format('d M Y') ?: '—',
            'status' => ucfirst((string) ($mark->verification_status ?: 'pending')),
            'verification_status' => $mark->verification_status ?: 'pending',
        ])->all();
    }

    private function performanceSubjects(Collection $results): array
    {
        return $results->flatMap->items->groupBy('subject_id')->map(function (Collection $items): array {
            $graded = $items->whereNotNull('percentage');

            return [
                'subject' => $items->first()->subject?->name ?: 'Subject',
                'average' => $graded->isEmpty() ? '—' : number_format((float) $graded->avg('percentage'), 1).'% ',
                'passRate' => $items->isEmpty() ? '—' : number_format($items->where('result_status', 'pass')->count() * 100 / $items->count(), 1).'% ',
            ];
        })->values()->all();
    }

    private function performanceStudents(Collection $results): array
    {
        return $results->map(fn (StudentResult $result): array => [
            'name' => $result->student?->full_name ?: '—',
            'average' => $result->percentage === null ? '—' : number_format((float) $result->percentage, 1).'% ',
            'attendance' => '—',
            'rank' => '—',
            'trend' => ucfirst((string) ($result->grade ?: 'Published')),
        ])->all();
    }

    private function reportCard(?ReportCard $reportCard): array
    {
        if (! $reportCard) {
            return $this->emptyReportCard();
        }

        $student = $reportCard->student;
        $result = $reportCard->studentResult;

        return [
            'pdf_url' => $student && $reportCard->exists
                ? route('api.v1.examinations.student-report-card-pdf', ['id' => $student->getKey(), 'reportCard' => $reportCard->getKey()])
                : null,
            'student' => $student?->full_name ?: '—',
            'admission' => $student?->admission_number ?: '—',
            'class' => $this->classLabel($student?->class_name, $student?->section),
            'term' => $reportCard->exam?->academicTerm?->name ?: ($reportCard->exam?->academicYear?->name ?: '—'),
            'overall' => $result?->percentage === null ? '—' : number_format((float) $result->percentage, 1).'% ',
            'grade' => $result?->grade ?: '—',
            'rank' => '—',
            'attendance' => '—',
            'marks' => $result?->items->map(fn (ResultItem $item): array => [
                'subject' => $item->subject?->name ?: '—',
                'score' => $item->marks ?? '—',
                'max' => $item->maximum_marks ?? '—',
                'grade' => $item->grade ?: '—',
                'remark' => ucfirst((string) ($item->result_status ?: '—')),
            ])->all() ?: [],
            'principalRemark' => 'Published result from the examination workflow.',
        ];
    }

    private function classLabel(?string $class, ?string $section): string
    {
        return trim(($class ?: '').($section ? ' · '.$section : '')) ?: 'All classes';
    }

    private function statusTone(string $status): string
    {
        return match ($status) {
            'published', 'approved', 'marks_verified' => 'approved',
            'draft', 'marks_entry', 'calculated', 'results_calculated' => 'pending',
            'revised', 'rejected' => 'inactive',
            default => 'information',
        };
    }

    private function emptyReportCard(): array
    {
        return ['pdf_url' => null, 'student' => 'No student selected', 'admission' => '—', 'class' => '—', 'term' => '—', 'overall' => '—', 'grade' => '—', 'rank' => '—', 'attendance' => '—', 'marks' => [], 'principalRemark' => 'No published result is available.'];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{pending: int, verified: int, rejected: int, completion: int}
     */
    private function verificationSummary(array $rows): array
    {
        $total = count($rows);
        $verified = count(array_filter($rows, fn (array $row): bool => $row['verification_status'] === 'verified'));

        return [
            'pending' => count(array_filter($rows, fn (array $row): bool => $row['verification_status'] === 'pending')),
            'verified' => $verified,
            'rejected' => count(array_filter($rows, fn (array $row): bool => $row['verification_status'] === 'rejected')),
            'completion' => $total > 0 ? (int) round($verified * 100 / $total) : 0,
        ];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }
}
