<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Department;
use App\Models\EmployeeAttendance;
use App\Models\FeeInvoice;
use App\Models\FeeTransaction;
use App\Models\LeaveApplication;
use App\Models\Lesson;
use App\Models\RefundRequest;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentResult;
use App\Models\SubjectAllocation;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkspaceRecord;
use App\Support\CurrencySymbol;
use App\Support\Percentage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds live, role-specific dashboard payloads.
 *
 * Every value returned here is derived from the database within the current
 * tenant/school scope. When a workspace has no records yet the payloads
 * contain honest zero counts and empty lists, which the Blade views render
 * as empty states rather than placeholder content.
 */
class RoleDashboardService
{
    public function __construct(private readonly PermissionService $permissions) {}

    /**
     * @param  array<string, mixed>  $portal
     * @param  array<string, mixed>  $parentData
     * @return array<string, mixed>
     */
    public function portalDashboard(string $role, School $school, ?User $user, ?Student $student, array $portal, array $parentData): array
    {
        return match ($role) {
            'teacher' => $this->teacherDashboard($school, $user),
            'student' => $this->studentDashboard($school, $student, $parentData),
            'parent' => $this->parentDashboard($school, $student, $parentData),
            'principal' => $this->principalDashboard($school, $user),
            'accountant' => $this->accountantDashboard($school, $user),
            'hr' => $this->hrDashboard($school, $user),
            default => $this->emptyDashboard($role),
        };
    }

    /**
     * @param  array{students: int, staff: int, branches: int, applications: int}  $base
     * @return array<string, mixed>
     */
    public function workspaceDashboard(string $role, School $school, array $base, array $filters = []): array
    {
        return match ($role) {
            'librarian' => $this->librarianDashboard($school),
            'transport_manager' => $this->transportDashboard($school),
            'school_owner' => $this->schoolOwnerDashboard($school, $base, $filters),
            default => $this->schoolAdminDashboard($school, $base, $filters),
        };
    }

    /**
     * Platform-wide aggregates for the super-admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function platformDashboard(array $filters = []): array
    {
        try {
            $openTicketsQuery = SupportTicket::query()->whereNotIn('status', ['closed', 'resolved']);
            $this->applyDateFilter($openTicketsQuery, $filters, 'created_at');
            $openTickets = $openTicketsQuery->count();
            $recentTicketsQuery = SupportTicket::query()->latest('updated_at')->limit(6);
            $this->applyDateFilter($recentTicketsQuery, $filters, 'created_at');
            $recentTickets = $recentTicketsQuery->get()
                ->map(fn (SupportTicket $ticket): array => [
                    'subject' => $ticket->subject,
                    'status' => Str::headline((string) $ticket->status),
                    'priority' => Str::headline((string) ($ticket->priority ?: 'normal')),
                    'updated' => $ticket->updated_at?->format('d M Y'),
                    'detailId' => 'ticket-'.$ticket->getKey(),
                    'rows' => $this->rows([
                        'Subject' => $ticket->subject,
                        'Status' => Str::headline((string) $ticket->status),
                        'Priority' => Str::headline((string) ($ticket->priority ?: 'normal')),
                        'Category' => $ticket->category ? Str::headline((string) $ticket->category) : '—',
                        'Description' => $ticket->description ?: '—',
                        'Last reply' => $ticket->last_reply_at?->format('d M Y H:i') ?: 'No reply yet',
                        'Created' => $ticket->created_at?->format('d M Y H:i') ?: '—',
                    ]),
                ])->values()->all();
            $expiringSoonQuery = Subscription::withoutGlobalScope(TenantScope::class)
                ->whereIn('status', ['active', 'trialing', 'trial'])
                ->whereNotNull('current_period_end')
                ->whereBetween('current_period_end', [now(), now()->addDays(14)]);
            $this->applyDateFilter($expiringSoonQuery, $filters, 'created_at');
            $expiringSoon = $expiringSoonQuery->count();
            $schoolsByStatusQuery = School::withoutGlobalScope(TenantScope::class)
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date));
            $schoolsByStatus = $schoolsByStatusQuery->get(['status'])->countBy('status');
            $pendingVendors = Vendor::query()->where('status', 'pending')->count();
            $suspendedSchools = (int) ($schoolsByStatus['suspended'] ?? $schoolsByStatus['inactive'] ?? 0);

            return [
                'openTickets' => $openTickets,
                'recentTickets' => $recentTickets,
                'expiringSoon' => $expiringSoon,
                'suspendedSchools' => $suspendedSchools,
                'pendingVendors' => $pendingVendors,
                'schoolsByStatus' => $schoolsByStatus->map(fn ($count, $status): array => [
                    'status' => Str::headline((string) $status),
                    'count' => (int) $count,
                ])->values()->all(),
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'platform');

            return [
                'openTickets' => 0,
                'recentTickets' => [],
                'expiringSoon' => 0,
                'suspendedSchools' => 0,
                'pendingVendors' => 0,
                'schoolsByStatus' => [],
            ];
        }
    }

    // ---------------------------------------------------------------------
    // Portal dashboards
    // ---------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function teacherDashboard(School $school, ?User $user): array
    {
        if (! $user || ! $school->exists) {
            return $this->emptyDashboard('teacher');
        }

        try {
            $allocations = SubjectAllocation::query()
                ->where('school_id', $school->getKey())
                ->where('teacher_id', $user->getKey())
                ->with(['academicClass', 'subject'])
                ->get();
            $classIds = $allocations->pluck('academic_class_id')->unique()->values();
            $classNames = $allocations->pluck('academicClass.name')->filter()->unique()->values();
            $studentsByClass = $school->students()
                ->whereIn('class_name', $classNames)
                ->get(['class_name'])
                ->countBy('class_name');
            $todayEntries = TimetableEntry::query()
                ->where('school_id', $school->getKey())
                ->where('teacher_id', $user->getKey())
                ->where('day_of_week', now()->dayOfWeekIso)
                ->whereHas('timetable', fn (Builder $query) => $query->where('status', 'published'))
                ->with(['period', 'subject', 'academicClass', 'classroom'])
                ->get()
                ->sortBy('period.period_number')
                ->values();

            $myClasses = $allocations->groupBy('academic_class_id')->map(function (Collection $group) use ($studentsByClass): array {
                $first = $group->first();
                $name = $first->academicClass?->name ?: 'Assigned class';

                return [
                    'name' => $name,
                    'subjects' => $group->pluck('subject.name')->filter()->join(', ') ?: 'Class teacher',
                    'students' => (int) ($studentsByClass->get($name, 0)),
                    'tone' => ['teal', 'blue', 'green', 'orange'][((int) $first->academic_class_id) % 4],
                ];
            })->values()->all();

            $assignmentScope = Assignment::query()
                ->where('school_id', $school->getKey())
                ->where(fn (Builder $query) => $query->where('teacher_id', $user->getKey())->orWhere('created_by', $user->getKey()));
            $assignments = (clone $assignmentScope)
                ->with('academicClass')
                ->withCount('submissions')
                ->latest('id')
                ->limit(6)
                ->get();
            $pendingTasks = (clone $assignmentScope)
                ->whereIn('status', ['draft', 'published'])
                ->count();
            $evaluatedCount = AssignmentSubmission::query()
                ->whereHas('assignment', fn (Builder $query) => $query
                    ->where('school_id', $school->getKey())
                    ->where(fn (Builder $inner) => $inner->where('teacher_id', $user->getKey())->orWhere('created_by', $user->getKey())))
                ->whereIn('status', ['evaluated', 'completed'])
                ->count();
            $notices = $this->workspaceList($school, 'communication', 'announcements', 4);

            $contexts = $allocations->map(fn (SubjectAllocation $allocation): array => [
                'value' => $allocation->academic_class_id.':'.$allocation->subject_id,
                'label' => ($allocation->academicClass?->name ?: 'Class').' · '.($allocation->subject?->name ?: 'Subject'),
                'academic_year_id' => $allocation->academicClass?->academic_year_id,
            ])->values()->all();

            $details = [];
            $metrics = [
                $this->metric('calendar', 'teal', (string) $todayEntries->count(), 'Classes today', 'Published timetable for today', $details, 'metric-classes-today', [
                    'Lessons today' => $todayEntries->count(),
                    'First lesson' => $todayEntries->first()?->period ? substr((string) $todayEntries->first()->period->starts_at, 0, 5) : '—',
                    'Classes assigned' => $myClasses ? count($myClasses) : 0,
                ]),
                $this->metric('users', 'blue', (string) $studentsByClass->sum(), 'Students', 'Across your assigned classes', $details, 'metric-students', [
                    'Assigned classes' => count($myClasses),
                    'Students on rosters' => (int) $studentsByClass->sum(),
                ]),
                $this->metric('report', 'orange', (string) $pendingTasks, 'Open assignments', 'Draft and published homework', $details, 'metric-assignments', [
                    'Open assignments' => $pendingTasks,
                    'Evaluated submissions' => $evaluatedCount,
                ]),
                $this->metric('bell', 'green', (string) count($notices), 'School notices', 'Latest announcements', $details, 'metric-notices', [
                    'Recent notices' => count($notices),
                ]),
            ];

            $activity = $assignments->map(function (Assignment $assignment) use (&$details): array {
                $id = 'assignment-'.$assignment->getKey();
                $details[$id] = [
                    'title' => $assignment->title,
                    'eyebrow' => 'Homework assignment',
                    'rows' => $this->rows([
                        'Class' => $assignment->academicClass?->name ?: 'Assigned class',
                        'Status' => Str::headline((string) $assignment->status),
                        'Due' => $assignment->due_at?->format('d M Y, h:i A') ?: 'No due date',
                        'Submissions' => $assignment->submissions_count.' received',
                        'Instructions' => $assignment->instructions ?: ($assignment->description ?: '—'),
                    ]),
                ];

                return [
                    'title' => $assignment->title,
                    'copy' => ($assignment->academicClass?->name ?: 'Assigned class').' · '.($assignment->due_at?->format('d M Y') ?: 'No due date'),
                    'time' => $assignment->updated_at?->diffForHumans() ?: '',
                    'icon' => 'book',
                    'tone' => $assignment->status === 'published' ? 'blue' : 'orange',
                    'detailId' => $id,
                ];
            })->values()->all();

            return [
                'role' => 'teacher',
                'metrics' => $metrics,
                'activity' => $activity,
                'details' => $details,
                'myClasses' => $myClasses,
                'todayClasses' => $todayEntries->map(fn (TimetableEntry $entry): array => [
                    'time' => $entry->period ? substr((string) $entry->period->starts_at, 0, 5).' – '.substr((string) $entry->period->ends_at, 0, 5) : '—',
                    'subject' => $entry->subject?->name ?: ($entry->entry_type === 'break' ? 'Break' : 'Class'),
                    'class' => $entry->academicClass?->name ?: 'Assigned class',
                    'room' => $entry->classroom?->name ?: 'Room to be assigned',
                    'tone' => ['teal', 'blue', 'green', 'orange'][((int) $entry->academic_class_id) % 4],
                ])->all(),
                'contexts' => $contexts,
                'notices' => $notices,
                'canCreateHomework' => true,
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'teacher');

            return $this->emptyDashboard('teacher');
        }
    }

    /**
     * @param  array<string, mixed>  $parentData
     * @return array<string, mixed>
     */
    private function studentDashboard(School $school, ?Student $student, array $parentData): array
    {
        if (! $student) {
            return $this->emptyDashboard('student');
        }

        try {
            $latestResult = StudentResult::query()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->getKey())
                ->where('status', 'published')
                ->with('exam')
                ->latest('published_at')
                ->first();
            $homework = collect($parentData['homework']['assignments'] ?? []);
            $pending = $homework->where('status', 'Pending')->values();
            $courses = $this->studentCourses($student);
            $averageProgress = $courses->isEmpty() ? 0 : (int) round($courses->avg('progress'));

            $details = [];
            $metrics = [
                $this->metric('chart', 'purple', (string) ($parentData['attendance']['percentage'] ?? '—'), 'Attendance', 'Current month', $details, 'metric-attendance', [
                    'Month' => $parentData['attendance']['month'] ?? '—',
                    'Present days' => $parentData['attendance']['present'] ?? '0',
                    'Absent days' => $parentData['attendance']['absent'] ?? '0',
                    'On leave' => $parentData['attendance']['leave'] ?? '0',
                ]),
                $this->metric('book', 'orange', (string) $pending->count(), 'Homework due', 'Assignments still to submit', $details, 'metric-homework', [
                    'Pending' => $pending->count(),
                    'Submitted' => $homework->where('status', 'Submitted')->count(),
                    'Evaluated' => $homework->where('status', 'Evaluated')->count(),
                ]),
                $this->metric('graduation', 'green', $latestResult && $latestResult->percentage !== null ? number_format((float) $latestResult->percentage, 1).'%' : '—', 'Latest grade', $latestResult?->exam?->name ?: 'No published result', $details, 'metric-grade', [
                    'Exam' => $latestResult?->exam?->name ?: 'No published result',
                    'Percentage' => $latestResult && $latestResult->percentage !== null ? number_format((float) $latestResult->percentage, 1).'%' : '—',
                    'Grade' => $latestResult?->grade ?: '—',
                    'Published' => $latestResult?->published_at?->format('d M Y') ?: '—',
                ]),
                $this->metric('school', 'blue', (string) $courses->count(), 'Courses', 'Enrolled learning paths', $details, 'metric-courses', [
                    'Enrolled courses' => $courses->count(),
                    'Average progress' => $averageProgress.'%',
                ]),
            ];

            $dueList = $pending->take(5)->map(function (array $assignment) use (&$details): array {
                $id = 'homework-'.$assignment['id'];
                $details[$id] = [
                    'title' => $assignment['title'],
                    'eyebrow' => ($assignment['subject'] ?? 'Assignment'),
                    'rows' => $this->rows([
                        'Subject' => $assignment['subject'] ?? '—',
                        'Due' => $assignment['due'] ?? '—',
                        'Status' => $assignment['status'] ?? 'Pending',
                        'Instructions' => $assignment['instructions'] ?? '—',
                        'Teacher feedback' => $assignment['feedback'] ?: 'Not yet evaluated',
                    ]),
                ];

                return [...$assignment, 'detailId' => $id];
            })->values()->all();

            $activity = collect($parentData['communication']['notices'] ?? [])
                ->take(4)
                ->map(fn (array $notice): array => [
                    'title' => $notice['title'],
                    'copy' => $notice['copy'],
                    'time' => $notice['date'] ?? '',
                    'icon' => 'bell',
                    'tone' => 'blue',
                    'detailId' => null,
                ])
                ->values()
                ->all();

            return [
                'role' => 'student',
                'metrics' => $metrics,
                'activity' => $activity,
                'details' => $details,
                'courses' => $courses->all(),
                'averageProgress' => $averageProgress,
                'dueHomework' => $dueList,
                'pendingOptions' => $pending->map(fn (array $a): array => ['id' => $a['id'], 'label' => ($a['subject'] ?? '').' — '.$a['title'].' ('.($a['due'] ?? '').')'])->values()->all(),
                'nextExam' => $parentData['examination']['nextExam'] ?? ['name' => '—', 'date' => 'No upcoming exams', 'days' => '—'],
                'canSubmit' => true,
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'student');

            return $this->emptyDashboard('student');
        }
    }

    /**
     * @param  array<string, mixed>  $parentData
     * @return array<string, mixed>
     */
    private function parentDashboard(School $school, ?Student $student, array $parentData): array
    {
        if (! $student) {
            return $this->emptyDashboard('parent');
        }

        try {
            $latestResult = StudentResult::query()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->getKey())
                ->where('status', 'published')
                ->with('exam')
                ->latest('published_at')
                ->first();
            $homework = collect($parentData['homework']['assignments'] ?? []);
            $pendingHomework = $homework->where('status', 'Pending')->count();
            $currency = $this->currencySymbol($school);
            $leaveRequests = LeaveApplication::query()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->getKey())
                ->latest('starts_on')
                ->latest('id')
                ->limit(5)
                ->get();

            $details = [];
            $metrics = [
                $this->metric('chart', 'purple', (string) ($parentData['attendance']['percentage'] ?? '—'), 'Attendance', 'Current month', $details, 'metric-attendance', [
                    'Month' => $parentData['attendance']['month'] ?? '—',
                    'Present days' => $parentData['attendance']['present'] ?? '0',
                    'Absent days' => $parentData['attendance']['absent'] ?? '0',
                    'On leave' => $parentData['attendance']['leave'] ?? '0',
                ]),
                $this->metric('calculator', 'orange', (string) ($parentData['fees']['summary'][0]['value'] ?? $currency.'0.00'), 'Fees due', 'Current balance', $details, 'metric-fees', [
                    'Pending fees' => $parentData['fees']['summary'][0]['value'] ?? '—',
                    'Paid this year' => $parentData['fees']['summary'][1]['value'] ?? '—',
                    'Overdue invoices' => $parentData['fees']['summary'][2]['value'] ?? '0',
                ]),
                $this->metric('book', 'blue', (string) $pendingHomework, 'Homework', 'Assignments to complete', $details, 'metric-homework', [
                    'Pending' => $pendingHomework,
                    'Submitted' => $homework->where('status', 'Submitted')->count(),
                    'Evaluated' => $homework->where('status', 'Evaluated')->count(),
                ]),
                $this->metric('graduation', 'green', $latestResult && $latestResult->percentage !== null ? number_format((float) $latestResult->percentage, 1).'%' : '—', 'Latest grade', $latestResult?->exam?->name ?: 'No published result', $details, 'metric-grade', [
                    'Exam' => $latestResult?->exam?->name ?: 'No published result',
                    'Percentage' => $latestResult && $latestResult->percentage !== null ? number_format((float) $latestResult->percentage, 1).'%' : '—',
                    'Grade' => $latestResult?->grade ?: '—',
                    'Published' => $latestResult?->published_at?->format('d M Y') ?: '—',
                ]),
            ];

            $activity = [];
            foreach (collect($parentData['communication']['notices'] ?? [])->take(3) as $notice) {
                $activity[] = ['title' => $notice['title'], 'copy' => $notice['copy'], 'time' => $notice['date'] ?? '', 'icon' => 'bell', 'tone' => 'blue', 'detailId' => null];
            }
            foreach ($leaveRequests as $leave) {
                $id = 'leave-'.$leave->getKey();
                $details[$id] = [
                    'title' => Str::headline((string) $leave->leave_type).' leave',
                    'eyebrow' => 'Leave request',
                    'rows' => $this->rows([
                        'Dates' => $leave->starts_on->format('d M Y').' – '.$leave->ends_on->format('d M Y'),
                        'Status' => Str::headline((string) $leave->status),
                        'Reason' => $leave->reason,
                        'Review note' => $leave->review_note ?: 'Awaiting review',
                    ]),
                ];
                $activity[] = [
                    'title' => Str::headline((string) $leave->leave_type).' leave',
                    'copy' => $leave->starts_on->format('d M').' – '.$leave->ends_on->format('d M Y').' · '.Str::headline((string) $leave->status),
                    'time' => $leave->created_at?->diffForHumans() ?: '',
                    'icon' => 'calendar',
                    'tone' => $leave->status === 'approved' ? 'green' : ($leave->status === 'rejected' ? 'red' : 'orange'),
                    'detailId' => $id,
                ];
            }
            foreach (collect($parentData['fees']['receipts'] ?? [])->take(2) as $receipt) {
                $activity[] = ['title' => 'Payment received', 'copy' => ($receipt['description'] ?? '').' · '.($receipt['amount'] ?? ''), 'time' => $receipt['date'] ?? '', 'icon' => 'check', 'tone' => 'green', 'detailId' => null];
            }

            return [
                'role' => 'parent',
                'metrics' => $metrics,
                'activity' => array_slice($activity, 0, 6),
                'details' => $details,
                'studentId' => $student->getKey(),
                'invoices' => $parentData['fees']['invoices'] ?? [],
                'receipts' => $parentData['fees']['receipts'] ?? [],
                'meeting' => $parentData['communication']['meeting'] ?? null,
                'canRequestLeave' => true,
                'leaveTypes' => [
                    'sick' => 'Sick leave',
                    'medical' => 'Medical leave',
                    'family' => 'Family leave',
                    'personal' => 'Personal leave',
                    'other' => 'Other',
                ],
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'parent');

            return $this->emptyDashboard('parent');
        }
    }

    /** @return array<string, mixed> */
    private function principalDashboard(School $school, ?User $user): array
    {
        if (! $school->exists) {
            return $this->emptyDashboard('principal');
        }

        try {
            $attendance = $this->todayAttendance($school);
            $staffCount = $school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->count();
            $pendingAdmissions = $school->admissionApplications()->whereIn('status', ['submitted', 'under_review'])->count();
            $pendingLeave = LeaveApplication::query()->where('school_id', $school->getKey())->where('status', 'pending')->count();
            $latestResultAvg = StudentResult::query()
                ->where('school_id', $school->getKey())
                ->where('status', 'published')
                ->avg('percentage');
            $trend = $this->attendanceTrend($school);
            $maxTrend = max(1, (int) collect($trend)->max('rate'));

            $classes = $school->academicClasses()->withCount('sections')->orderBy('name')->limit(12)->get();
            $studentsByClass = $school->students()->get(['class_name'])->countBy('class_name');
            $classRows = $classes->map(function (AcademicClass $class) use ($studentsByClass, &$details): array {
                $id = 'class-'.$class->getKey();
                $count = (int) $studentsByClass->get($class->name, 0);
                $details[$id] = [
                    'title' => $class->name,
                    'eyebrow' => 'Academic class',
                    'rows' => $this->rows([
                        'Class' => $class->name,
                        'Students enrolled' => $count,
                        'Sections' => $class->sections_count,
                        'Status' => ($class->is_active ?? true) ? 'Active' : 'Inactive',
                    ]),
                ];

                return ['name' => $class->name, 'students' => $count, 'sections' => $class->sections_count, 'detailId' => $id];
            })->values()->all();

            $details = $details ?? [];
            $studentCount = $school->students()->count();
            $metrics = [
                $this->metric('student', 'purple', number_format($studentCount), 'Students', 'Current school roster', $details, 'metric-students', [
                    'Students' => $studentCount,
                    'Classes' => $classes->count(),
                    'Branches' => $school->branches()->where('is_active', true)->count(),
                ]),
                $this->metric('check', 'green', $attendance['rate'] !== null ? round($attendance['rate']).'%' : '—', 'Attendance today', $attendance['total'] ? $attendance['present'].' of '.$attendance['total'].' present' : 'No register recorded today', $details, 'metric-attendance', [
                    'Present' => $attendance['present'],
                    'Recorded' => $attendance['total'],
                    'Rate' => $attendance['rate'] !== null ? round($attendance['rate'], 1).'%' : '—',
                ]),
                $this->metric('users', 'blue', (string) $staffCount, 'Staff', 'Teaching and operations team', $details, 'metric-staff', [
                    'Staff accounts' => $staffCount,
                    'Pending leave' => $pendingLeave,
                ]),
                $this->metric('report', 'orange', (string) $pendingAdmissions, 'Admissions pending', 'Awaiting a decision', $details, 'metric-admissions', [
                    'Under review' => $pendingAdmissions,
                    'Total applications' => $school->admissionApplications()->count(),
                    'Approved' => $school->admissionApplications()->where('status', 'approved')->count(),
                ]),
            ];

            $leaveQueue = LeaveApplication::query()
                ->where('school_id', $school->getKey())
                ->where('status', 'pending')
                ->with(['student:id,first_name,last_name,class_name', 'employee:id,name'])
                ->latest('starts_on')
                ->limit(6)
                ->get()
                ->map(function (LeaveApplication $leave) use (&$details): array {
                    $who = $leave->employee?->name ?: trim(($leave->student?->first_name ?? '').' '.($leave->student?->last_name ?? '')) ?: 'Student';
                    $id = 'leave-'.$leave->getKey();
                    $details[$id] = [
                        'title' => $who,
                        'eyebrow' => Str::headline((string) $leave->leave_type).' leave request',
                        'rows' => $this->rows([
                            'Applicant' => $who,
                            'Dates' => $leave->starts_on->format('d M Y').' – '.$leave->ends_on->format('d M Y'),
                            'Reason' => $leave->reason,
                            'Submitted' => $leave->created_at?->format('d M Y H:i') ?: '—',
                        ]),
                    ];

                    return [
                        'id' => $leave->getKey(),
                        'who' => $who,
                        'type' => Str::headline((string) $leave->leave_type),
                        'dates' => $leave->starts_on->format('d M').' – '.$leave->ends_on->format('d M Y'),
                        'detailId' => $id,
                    ];
                })->values()->all();

            $activity = $this->workspaceList($school, null, null, 6, $details);

            return [
                'role' => 'principal',
                'metrics' => $metrics,
                'activity' => $activity,
                'details' => $details,
                'trend' => collect($trend)->map(fn (array $point): array => [...$point, 'height' => $point['rate'] > 0 ? max(8, (int) round(($point['rate'] / $maxTrend) * 100)) : 0])->values()->all(),
                'classes' => $classRows,
                'leaveQueue' => $leaveQueue,
                'averageResult' => $latestResultAvg !== null ? number_format((float) $latestResultAvg, 1).'%' : '—',
                'canAnnounce' => $user ? $this->canDo($user, 'communication.create') : false,
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'principal');

            return $this->emptyDashboard('principal');
        }
    }

    /** @return array<string, mixed> */
    private function accountantDashboard(School $school, ?User $user): array
    {
        if (! $school->exists) {
            return $this->emptyDashboard('accountant');
        }

        try {
            $currency = $this->currencySymbol($school);
            $monthStart = now()->startOfMonth();
            $collectedMonth = (float) FeeTransaction::query()
                ->where('school_id', $school->getKey())
                ->where(function (Builder $query) use ($monthStart): void {
                    $query->whereBetween('paid_at', [$monthStart, now()->endOfMonth()])
                        ->orWhere(fn (Builder $inner) => $inner->whereNull('paid_at')->whereBetween('created_at', [$monthStart, now()->endOfMonth()]));
                })
                ->sum('amount');
            $summary = $school->feeInvoices()
                ->selectRaw('COALESCE(SUM(amount_paid), 0) AS collected_all, COALESCE(SUM(CASE WHEN total > amount_paid THEN total - amount_paid ELSE 0 END), 0) AS outstanding, COUNT(*) AS invoice_count')
                ->first();
            $collectedAll = (float) ($summary?->collected_all ?? 0);
            $outstanding = (float) ($summary?->outstanding ?? 0);
            $overdue = $school->feeInvoices()->where('status', 'overdue')->count();
            $pendingRefunds = RefundRequest::query()->where('school_id', $school->getKey())->where('status', 'pending')->count();
            $collectionRate = ($collectedAll + $outstanding) > 0 ? round(($collectedAll / ($collectedAll + $outstanding)) * 100) : 0;

            $details = [];
            $metrics = [
                $this->metric('check', 'green', $currency.number_format($collectedMonth, 2), 'Collected this month', 'Recorded fee payments', $details, 'metric-collected', [
                    'Collected this month' => $currency.number_format($collectedMonth, 2),
                    'Collected all time' => $currency.number_format($collectedAll, 2),
                    'Outstanding' => $currency.number_format($outstanding, 2),
                ]),
                $this->metric('report', 'orange', $currency.number_format($outstanding, 2), 'Outstanding', 'Open invoice balances', $details, 'metric-outstanding', [
                    'Outstanding balance' => $currency.number_format($outstanding, 2),
                    'Invoices on record' => (int) ($summary?->invoice_count ?? 0),
                    'Overdue invoices' => $overdue,
                ]),
                $this->metric('warning', 'red', (string) $overdue, 'Overdue invoices', 'Past their due date', $details, 'metric-overdue', [
                    'Overdue invoices' => $overdue,
                    'Refund requests pending' => $pendingRefunds,
                ]),
                $this->metric('chart', 'blue', $collectionRate.'%', 'Collection rate', 'Collected vs billed', $details, 'metric-rate', [
                    'Collected' => $currency.number_format($collectedAll, 2),
                    'Outstanding' => $currency.number_format($outstanding, 2),
                    'Collection rate' => $collectionRate.'%',
                ]),
            ];

            $invoices = $school->feeInvoices()
                ->with('student:id,first_name,last_name,admission_number')
                ->latest('id')
                ->limit(8)
                ->get();
            $invoiceRows = $invoices->map(function (FeeInvoice $invoice) use (&$details, $currency): array {
                $studentName = trim(($invoice->student?->first_name ?? '').' '.($invoice->student?->last_name ?? '')) ?: 'Student #'.$invoice->student_id;
                $id = 'invoice-'.$invoice->getKey();
                $balance = max(0, (float) $invoice->total - (float) $invoice->amount_paid);
                $details[$id] = [
                    'title' => $invoice->invoice_number,
                    'eyebrow' => 'Fee invoice',
                    'rows' => $this->rows([
                        'Invoice' => $invoice->invoice_number,
                        'Student' => $studentName,
                        'Admission no.' => $invoice->student?->admission_number ?: '—',
                        'Total' => $currency.number_format((float) $invoice->total, 2),
                        'Paid' => $currency.number_format((float) $invoice->amount_paid, 2),
                        'Balance' => $currency.number_format($balance, 2),
                        'Due date' => $invoice->due_date?->format('d M Y') ?: '—',
                        'Status' => Str::headline((string) $invoice->status),
                    ]),
                ];

                return [
                    'number' => $invoice->invoice_number,
                    'student' => $studentName,
                    'total' => $currency.number_format((float) $invoice->total, 2),
                    'balance' => $currency.number_format($balance, 2),
                    'status' => Str::headline((string) $invoice->status),
                    'tone' => $invoice->status === 'paid' ? 'green' : ($invoice->status === 'overdue' ? 'red' : 'orange'),
                    'detailId' => $id,
                ];
            })->values()->all();

            $payments = FeeTransaction::query()
                ->where('school_id', $school->getKey())
                ->with('invoice:id,invoice_number')
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (FeeTransaction $payment): array => [
                    'title' => $payment->invoice?->invoice_number ?: 'Fee payment',
                    'copy' => $currency.number_format((float) $payment->amount, 2).' · '.Str::headline((string) $payment->payment_method),
                    'time' => ($payment->paid_at ?: $payment->created_at)?->format('d M Y') ?: '',
                    'icon' => 'calculator',
                    'tone' => 'green',
                    'detailId' => null,
                ])->values()->all();

            $outstandingOptions = $school->feeInvoices()
                ->whereColumn('total', '>', 'amount_paid')
                ->with('student:id,first_name,last_name')
                ->latest('due_date')
                ->limit(40)
                ->get()
                ->map(fn (FeeInvoice $invoice): array => [
                    'id' => $invoice->getKey(),
                    'label' => $invoice->invoice_number.' · '.(trim(($invoice->student?->first_name ?? '').' '.($invoice->student?->last_name ?? '')) ?: 'Student').' · '.$currency.number_format(max(0, (float) $invoice->total - (float) $invoice->amount_paid), 2).' due',
                    'balance' => max(0, (float) $invoice->total - (float) $invoice->amount_paid),
                ])->values()->all();

            return [
                'role' => 'accountant',
                'metrics' => $metrics,
                'activity' => $payments,
                'details' => $details,
                'invoices' => $invoiceRows,
                'outstandingOptions' => $outstandingOptions,
                'schoolId' => $school->getKey(),
                'collectionRate' => $collectionRate,
                'canRecordPayment' => true,
                'paymentMethods' => [
                    'cash' => 'Cash',
                    'cheque' => 'Cheque',
                    'card' => 'Card',
                    'bank_transfer' => 'Bank transfer',
                    'online' => 'Online',
                    'upi' => 'UPI',
                ],
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'accountant');

            return $this->emptyDashboard('accountant');
        }
    }

    /** @return array<string, mixed> */
    private function hrDashboard(School $school, ?User $user): array
    {
        if (! $school->exists) {
            return $this->emptyDashboard('hr');
        }

        try {
            $staffRoles = ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'];
            $employees = $school->users()->whereIn('role', $staffRoles)->count();
            $presentToday = EmployeeAttendance::query()
                ->where('school_id', $school->getKey())
                ->whereHas('session', fn (Builder $query) => $query->whereDate('session_date', today()))
                ->whereIn('status', ['present', 'late'])
                ->distinct('employee_id')
                ->count('employee_id');
            $pendingLeave = LeaveApplication::query()
                ->where('school_id', $school->getKey())
                ->where('status', 'pending')
                ->whereNotNull('employee_id')
                ->count();
            $departments = Department::query()->where('school_id', $school->getKey())->withCount(['users' => fn (Builder $query) => $query->whereIn('role', $staffRoles)])->orderBy('name')->limit(12)->get();

            $details = [];
            $metrics = [
                $this->metric('users', 'purple', (string) $employees, 'Employees', 'Staff records', $details, 'metric-employees', [
                    'Employee records' => $employees,
                    'Departments' => $departments->count(),
                ]),
                $this->metric('check', 'green', (string) $presentToday, 'Present today', 'Marked attendance', $details, 'metric-present', [
                    'Present today' => $presentToday,
                    'Employee records' => $employees,
                    'Rate' => Percentage::format($presentToday, $employees),
                ]),
                $this->metric('calendar', 'orange', (string) $pendingLeave, 'Leave pending', 'Awaiting a decision', $details, 'metric-leave', [
                    'Pending leave' => $pendingLeave,
                ]),
                $this->metric('briefcase', 'blue', (string) $departments->count(), 'Departments', 'Active teams', $details, 'metric-departments', [
                    'Departments' => $departments->count(),
                ]),
            ];

            $leaveQueue = LeaveApplication::query()
                ->where('school_id', $school->getKey())
                ->where('status', 'pending')
                ->whereNotNull('employee_id')
                ->with('employee:id,name,role')
                ->latest('starts_on')
                ->limit(8)
                ->get()
                ->map(function (LeaveApplication $leave) use (&$details): array {
                    $who = $leave->employee?->name ?: 'Employee #'.$leave->employee_id;
                    $id = 'leave-'.$leave->getKey();
                    $details[$id] = [
                        'title' => $who,
                        'eyebrow' => Str::headline((string) $leave->leave_type).' leave request',
                        'rows' => $this->rows([
                            'Employee' => $who,
                            'Role' => $leave->employee?->role ? Str::headline(str_replace('_', ' ', $leave->employee->role)) : '—',
                            'Dates' => $leave->starts_on->format('d M Y').' – '.$leave->ends_on->format('d M Y'),
                            'Reason' => $leave->reason,
                            'Submitted' => $leave->created_at?->format('d M Y H:i') ?: '—',
                        ]),
                    ];

                    return [
                        'id' => $leave->getKey(),
                        'who' => $who,
                        'type' => Str::headline((string) $leave->leave_type),
                        'dates' => $leave->starts_on->format('d M').' – '.$leave->ends_on->format('d M Y'),
                        'reason' => $leave->reason,
                        'detailId' => $id,
                    ];
                })->values()->all();

            $recentJoins = $school->users()
                ->whereIn('role', $staffRoles)
                ->where('created_at', '>=', now()->subDays(90))
                ->with('department:id,name')
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (User $employee): array => [
                    'title' => $employee->name,
                    'copy' => ($employee->department?->name ?: 'No department').' · '.Str::headline(str_replace('_', ' ', (string) $employee->role)),
                    'time' => $employee->created_at?->format('d M Y') ?: '',
                    'icon' => 'users',
                    'tone' => 'purple',
                    'detailId' => null,
                ])->values()->all();

            $departmentRows = $departments->map(function (Department $department) use (&$details): array {
                $id = 'department-'.$department->getKey();
                $details[$id] = [
                    'title' => $department->name,
                    'eyebrow' => 'Department',
                    'rows' => $this->rows([
                        'Department' => $department->name,
                        'Staff members' => $department->users_count,
                    ]),
                ];

                return ['name' => $department->name, 'members' => (int) $department->users_count, 'detailId' => $id];
            })->values()->all();

            return [
                'role' => 'hr',
                'metrics' => $metrics,
                'activity' => $recentJoins,
                'details' => $details,
                'leaveQueue' => $leaveQueue,
                'departments' => $departmentRows,
                'canReviewLeave' => $user ? $this->canDo($user, 'attendance.approve') : false,
                'canInvite' => $user ? $this->canDo($user, 'users.invite') : false,
                'inviteRoles' => [
                    'teacher' => 'Teacher',
                    'principal' => 'Principal',
                    'accountant' => 'Accountant',
                    'hr' => 'HR',
                    'librarian' => 'Librarian',
                    'transport_manager' => 'Transport manager',
                ],
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'hr');

            return $this->emptyDashboard('hr');
        }
    }

    // ---------------------------------------------------------------------
    // Workspace dashboards (school_admin / owner / librarian / transport)
    // ---------------------------------------------------------------------

    /**
     * @param  array{students: int, staff: int, branches: int, applications: int}  $base
     * @return array<string, mixed>
     */
    private function schoolAdminDashboard(School $school, array $base, array $filters = []): array
    {
        if (! $school->exists) {
            return $this->emptyWorkspace('school_admin');
        }

        try {
            $currency = $this->currencySymbol($school);
            $summaryQuery = $school->feeInvoices();
            $this->applyDashboardFilters($summaryQuery, $filters);
            $summary = $summaryQuery->get(['amount_paid', 'total']);
            $collected = (float) $summary->sum(fn (FeeInvoice $invoice): float => (float) $invoice->amount_paid);
            $outstanding = (float) $summary->sum(fn (FeeInvoice $invoice): float => max(0, (float) $invoice->total - (float) $invoice->amount_paid));
            $pendingLeaveQuery = LeaveApplication::query()->where('school_id', $school->getKey())->where('status', 'pending');
            $this->applyDashboardFilters($pendingLeaveQuery, $filters, false);
            $pendingLeave = $pendingLeaveQuery->count();
            $newEnquiriesQuery = $school->admissionEnquiries()->whereIn('status', ['new', 'pending', 'contacted']);
            $this->applyDashboardFilters($newEnquiriesQuery, $filters);
            $newEnquiries = $newEnquiriesQuery->count();

            $details = [];
            $recentApplicationsQuery = $school->admissionApplications()->latest('id')->limit(5);
            $this->applyDashboardFilters($recentApplicationsQuery, $filters);
            $recentApplications = $recentApplicationsQuery->get()
                ->map(function ($application) use (&$details): array {
                    $name = trim(($application->first_name ?? '').' '.($application->last_name ?? '')) ?: 'Applicant';
                    $id = 'application-'.$application->getKey();
                    $details[$id] = [
                        'title' => $name,
                        'eyebrow' => 'Admission application',
                        'rows' => $this->rows([
                            'Applicant' => $name,
                            'Application no.' => $application->application_number ?: '—',
                            'Class' => $application->class_name ?: '—',
                            'Status' => Str::headline(str_replace('_', ' ', (string) $application->status)),
                            'Submitted' => $application->submitted_at?->format('d M Y H:i') ?: 'Draft',
                        ]),
                    ];

                    return [
                        'title' => $name,
                        'copy' => ($application->class_name ?: 'Class to assign').' · '.Str::headline(str_replace('_', ' ', (string) $application->status)),
                        'time' => $application->submitted_at?->format('d M Y') ?: ($application->created_at?->format('d M Y') ?: ''),
                        'icon' => 'report',
                        'tone' => $application->status === 'approved' ? 'green' : ($application->status === 'rejected' ? 'red' : 'orange'),
                        'detailId' => $id,
                    ];
                })->values()->all();

            $notices = $this->workspaceList($school, 'communication', 'announcements', 4, $details);

            return [
                'role' => 'school_admin',
                'details' => $details,
                'activity' => $recentApplications,
                'notices' => $notices,
                'finance' => [
                    'collected' => $currency.number_format($collected, 2),
                    'outstanding' => $currency.number_format($outstanding, 2),
                ],
                'pendingLeave' => $pendingLeave,
                'newEnquiries' => $newEnquiries,
                'canEnquiry' => true,
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'school_admin');

            return $this->emptyWorkspace('school_admin');
        }
    }

    /**
     * @param  array{students: int, staff: int, branches: int, applications: int}  $base
     * @return array<string, mixed>
     */
    private function schoolOwnerDashboard(School $school, array $base, array $filters = []): array
    {
        if (! $school->exists) {
            return $this->emptyWorkspace('school_owner');
        }

        try {
            $currency = $this->currencySymbol($school);
            $summaryQuery = $school->feeInvoices();
            $this->applyDashboardFilters($summaryQuery, $filters);
            $summary = $summaryQuery->get(['amount_paid', 'total']);
            $collected = (float) $summary->sum(fn (FeeInvoice $invoice): float => (float) $invoice->amount_paid);
            $outstanding = (float) $summary->sum(fn (FeeInvoice $invoice): float => max(0, (float) $invoice->total - (float) $invoice->amount_paid));
            $studentsByBranchQuery = $school->students();
            $this->applyDashboardFilters($studentsByBranchQuery, $filters);
            $studentsByBranch = $studentsByBranchQuery->get(['branch_id'])->countBy('branch_id');
            $applicationsByBranchQuery = $school->admissionApplications();
            $this->applyDashboardFilters($applicationsByBranchQuery, $filters);
            $applicationsByBranch = $applicationsByBranchQuery->get(['branch_id'])->countBy('branch_id');

            $details = [];
            $branchesQuery = $school->branches()->where('is_active', true)->orderBy('name');
            $this->applyDashboardFilters($branchesQuery, $filters, false);
            $branches = $branchesQuery->get()
                ->map(function ($branch) use ($studentsByBranch, $applicationsByBranch, &$details): array {
                    $id = 'branch-'.$branch->getKey();
                    $students = (int) $studentsByBranch->get($branch->getKey(), 0);
                    $applications = (int) $applicationsByBranch->get($branch->getKey(), 0);
                    $details[$id] = [
                        'title' => $branch->name,
                        'eyebrow' => 'Branch campus',
                        'rows' => $this->rows([
                            'Branch' => $branch->name,
                            'Code' => $branch->code ?: '—',
                            'Students' => $students,
                            'Admission applications' => $applications,
                            'Phone' => $branch->phone ?: '—',
                            'Address' => $branch->address ?: '—',
                        ]),
                    ];

                    return [
                        'name' => $branch->name,
                        'code' => $branch->code ?: '—',
                        'students' => $students,
                        'applications' => $applications,
                        'detailId' => $id,
                    ];
                })->values()->all();

            return [
                'role' => 'school_owner',
                'details' => $details,
                'branches' => $branches,
                'activity' => [],
                'finance' => [
                    'collected' => $currency.number_format($collected, 2),
                    'outstanding' => $currency.number_format($outstanding, 2),
                ],
                'canBranch' => true,
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'school_owner');

            return $this->emptyWorkspace('school_owner');
        }
    }

    /** @return array<string, mixed> */
    private function librarianDashboard(School $school): array
    {
        if (! $school->exists) {
            return $this->emptyWorkspace('librarian');
        }

        try {
            $recordCounts = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'library')
                ->selectRaw("SUM(CASE WHEN screen IN ('catalogue', 'add-book', 'book-copies') THEN 1 ELSE 0 END) AS catalogue_count, SUM(CASE WHEN screen = 'book-copies' THEN 1 ELSE 0 END) AS copies_count, SUM(CASE WHEN screen = 'issue' AND status IN ('active', 'pending', 'approved', 'issued') THEN 1 ELSE 0 END) AS issued_count, SUM(CASE WHEN screen = 'overdue' OR status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count, SUM(CASE WHEN screen = 'return' AND status IN ('completed', 'closed', 'active', 'returned') THEN 1 ELSE 0 END) AS returned_count")
                ->first();
            $catalogue = (int) ($recordCounts?->catalogue_count ?? 0);
            $issued = (int) ($recordCounts?->issued_count ?? 0);
            $overdue = (int) ($recordCounts?->overdue_count ?? 0);
            $returned = (int) ($recordCounts?->returned_count ?? 0);
            $overdueRecords = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'library')
                ->where(fn (Builder $query): Builder => $query->where('screen', 'overdue')->orWhere('status', 'overdue'))
                ->select(['id', 'screen', 'name', 'detail', 'owner', 'effective_date', 'status', 'notes', 'created_at', 'updated_at'])
                ->latest('updated_at')->latest('id')->limit(8)->get();
            $circulationRecords = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'library')
                ->whereIn('screen', ['issue', 'return'])
                ->select(['id', 'screen', 'name', 'detail', 'owner', 'effective_date', 'status', 'notes', 'created_at', 'updated_at'])
                ->latest('updated_at')->latest('id')->limit(8)->get();

            $details = [];
            $metrics = [
                $this->metric('book', 'amber', (string) $catalogue, 'Catalogue records', 'Books and resources', $details, 'metric-catalogue', [
                    'Catalogue records' => $catalogue,
                    'Book copies screens' => (int) ($recordCounts?->copies_count ?? 0),
                ]),
                $this->metric('arrow', 'blue', (string) $issued, 'Currently issued', 'Open loans', $details, 'metric-issued', [
                    'Open issues' => $issued,
                ]),
                $this->metric('warning', 'orange', (string) $overdue, 'Overdue items', 'Need follow-up', $details, 'metric-overdue', [
                    'Overdue records' => $overdue,
                ]),
                $this->metric('check', 'green', (string) $returned, 'Returned items', 'Completed returns', $details, 'metric-returned', [
                    'Returned records' => $returned,
                ]),
            ];

            $overdueList = $overdueRecords
                ->map(function (WorkspaceRecord $record) use (&$details): array {
                    $id = 'book-'.$record->getKey();
                    $details[$id] = $this->recordDetail($record, 'Library record');

                    return $this->recordRow($record, $id);
                })->values()->all();

            $circulation = $circulationRecords
                ->map(function (WorkspaceRecord $record) use (&$details): array {
                    $id = 'book-'.$record->getKey();
                    $details[$id] = $details[$id] ?? $this->recordDetail($record, 'Library record');

                    return $this->recordRow($record, $id);
                })->values()->all();

            return [
                'role' => 'librarian',
                'metrics' => $metrics,
                'details' => $details,
                'activity' => $circulation,
                'overdueList' => $overdueList,
                'canCreate' => auth()->user() ? $this->canDo(auth()->user(), 'library.create') : false,
                'recordStatuses' => WorkspaceRecord::STATUSES,
                'libraryUrl' => route('super-admin.module', ['module' => 'library']),
                'overdueUrl' => route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'overdue']),
                'issueUrl' => route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'issue']),
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'librarian');

            return $this->emptyWorkspace('librarian');
        }
    }

    /** @return array<string, mixed> */
    private function transportDashboard(School $school): array
    {
        if (! $school->exists) {
            return $this->emptyWorkspace('transport_manager');
        }

        try {
            $recordCounts = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'transport')
                ->selectRaw("SUM(CASE WHEN screen = 'route-builder' THEN 1 ELSE 0 END) AS route_count, SUM(CASE WHEN screen = 'vehicles' THEN 1 ELSE 0 END) AS vehicle_count, SUM(CASE WHEN screen = 'vehicles' AND status = 'active' THEN 1 ELSE 0 END) AS active_vehicle_count, SUM(CASE WHEN screen = 'drivers' THEN 1 ELSE 0 END) AS driver_count, SUM(CASE WHEN screen = 'maintenance' THEN 1 ELSE 0 END) AS maintenance_count, SUM(CASE WHEN status IN ('pending', 'reported') THEN 1 ELSE 0 END) AS pending_count")
                ->first();
            $routes = (int) ($recordCounts?->route_count ?? 0);
            $vehicles = (int) ($recordCounts?->vehicle_count ?? 0);
            $drivers = (int) ($recordCounts?->driver_count ?? 0);
            $maintenance = (int) ($recordCounts?->maintenance_count ?? 0);
            $pending = (int) ($recordCounts?->pending_count ?? 0);
            $attention = $maintenance + $pending;
            $routeRecords = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'transport')
                ->where('screen', 'route-builder')
                ->select(['id', 'screen', 'name', 'detail', 'owner', 'effective_date', 'status', 'notes', 'created_at', 'updated_at'])
                ->latest('updated_at')->latest('id')->limit(8)->get();
            $activityRecords = WorkspaceRecord::query()
                ->where('school_id', $school->getKey())
                ->where('module', 'transport')
                ->select(['id', 'screen', 'name', 'detail', 'owner', 'effective_date', 'status', 'notes', 'created_at', 'updated_at'])
                ->latest('updated_at')->latest('id')->limit(8)->get();

            $details = [];
            $metrics = [
                $this->metric('branch', 'cyan', (string) $routes, 'Configured routes', 'Route plans', $details, 'metric-routes', [
                    'Routes configured' => $routes,
                ]),
                $this->metric('school', 'green', (string) $vehicles, 'Vehicles', 'Fleet records', $details, 'metric-vehicles', [
                    'Vehicles on record' => $vehicles,
                    'Active vehicles' => (int) ($recordCounts?->active_vehicle_count ?? 0),
                ]),
                $this->metric('users', 'purple', (string) $drivers, 'Drivers', 'Driver records', $details, 'metric-drivers', [
                    'Drivers on record' => $drivers,
                ]),
                $this->metric('warning', 'orange', (string) $attention, 'Needs attention', 'Maintenance and pending items', $details, 'metric-attention', [
                    'Maintenance records' => $maintenance,
                    'Pending records' => $pending,
                ]),
            ];

            $routeRows = $routeRecords
                ->map(function (WorkspaceRecord $record) use (&$details): array {
                    $id = 'route-'.$record->getKey();
                    $details[$id] = $this->recordDetail($record, 'Transport route');

                    return $this->recordRow($record, $id);
                })->values()->all();

            $activity = $activityRecords
                ->map(function (WorkspaceRecord $record) use (&$details): array {
                    $id = 'transport-'.$record->getKey();
                    $details[$id] = $details[$id] ?? $this->recordDetail($record, 'Transport record');

                    return $this->recordRow($record, $id);
                })->values()->all();

            return [
                'role' => 'transport_manager',
                'metrics' => $metrics,
                'details' => $details,
                'activity' => $activity,
                'routes' => $routeRows,
                'canCreate' => auth()->user() ? $this->canDo(auth()->user(), 'transport.create') : false,
                'recordStatuses' => WorkspaceRecord::STATUSES,
                'transportUrl' => route('super-admin.module', ['module' => 'transport']),
                'routeBuilderUrl' => route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'route-builder']),
                'maintenanceUrl' => route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'maintenance']),
            ];
        } catch (Throwable $e) {
            $this->reportFailure($e, 'transport_manager');

            return $this->emptyWorkspace('transport_manager');
        }
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /** @return Collection<int, Course> mapped course cards */
    private function studentCourses(Student $student): Collection
    {
        $courses = Course::query()
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->whereHas('enrollments', fn (Builder $query) => $query->where('student_id', $student->getKey())->whereIn('status', ['active', 'completed']))
            ->select(['id', 'school_id', 'title'])
            ->with(['lessons' => fn (Builder $query) => $query->select(['id', 'course_id', 'status'])->where('status', 'published')->with(['progress' => fn (Builder $progress) => $progress->select(['id', 'lesson_id', 'student_id', 'progress_percent'])->where('student_id', $student->getKey())])])
            ->orderBy('title')
            ->limit(12)
            ->get();

        return $courses->map(fn (Course $course): array => [
            'id' => $course->getKey(),
            'title' => $course->title,
            'lessons' => $course->lessons->count(),
            'completedLessons' => $course->lessons->filter(fn (Lesson $lesson) => (float) ($lesson->progress->first()?->progress_percent ?? 0) >= 100)->count(),
            'progress' => $course->lessons->isEmpty() ? 0 : (int) round($course->lessons->avg(fn (Lesson $lesson) => (float) ($lesson->progress->first()?->progress_percent ?? 0))),
            'tone' => ['orange', 'purple', 'green', 'blue'][$course->getKey() % 4],
        ]);
    }

    /** @return array{present: int, total: int, rate: float|null} */
    private function todayAttendance(School $school): array
    {
        $query = StudentAttendance::query()
            ->where('school_id', $school->getKey())
            ->whereHas('session', fn (Builder $q) => $q->whereDate('session_date', today())->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']));
        $total = $query->count();
        $present = (clone $query)->whereIn('status', ['PRESENT', 'LATE'])->count();
        if ($total === 0) {
            $legacy = $school->attendanceRecords()->whereDate('attendance_date', today())->whereIn('workflow_status', ['submitted', 'approved']);
            $total = $legacy->count();
            $present = (clone $legacy)->whereIn('status', ['present', 'late'])->count();
        }

        return ['present' => $present, 'total' => $total, 'rate' => $total > 0 ? ($present / $total) * 100 : null];
    }

    /** @return array<int, array{label: string, rate: float, present: int, total: int, height: int}> */
    private function attendanceTrend(School $school): array
    {
        $days = collect(range(4, 0))->map(fn (int $offset): Carbon => now()->subDays($offset)->startOfDay());
        $records = StudentAttendance::query()
            ->where('school_id', $school->getKey())
            ->whereHas('session', fn (Builder $q) => $q->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved'])->whereBetween('session_date', [$days->first(), now()->endOfDay()]))
            ->select(['id', 'attendance_session_id', 'status'])
            ->with('session:id,session_date')
            ->get()
            ->groupBy(fn (StudentAttendance $record) => $record->session?->session_date?->format('Y-m-d'));

        if ($records->isEmpty()) {
            $legacy = $school->attendanceRecords()
                ->whereIn('workflow_status', ['submitted', 'approved'])
                ->whereBetween('attendance_date', [$days->first(), now()->endOfDay()])
                ->get()
                ->groupBy(fn ($record) => $record->attendance_date?->format('Y-m-d'));

            return $days->map(function (Carbon $day) use ($legacy): array {
                $group = $legacy->get($day->format('Y-m-d'), collect());
                $present = $group->whereIn('status', ['present', 'late'])->count();

                return ['label' => $day->format('D d'), 'rate' => $group->count() ? round(($present / $group->count()) * 100, 1) : 0.0, 'present' => $present, 'total' => $group->count(), 'height' => 0];
            })->values()->all();
        }

        return $days->map(function (Carbon $day) use ($records): array {
            $group = $records->get($day->format('Y-m-d'), collect());
            $present = $group->whereIn('status', ['PRESENT', 'LATE', 'present', 'late'])->count();

            return ['label' => $day->format('D d'), 'rate' => $group->count() ? round(($present / $group->count()) * 100, 1) : 0.0, 'present' => $present, 'total' => $group->count(), 'height' => 0];
        })->values()->all();
    }

    /**
     * @param  array<string, array<string, mixed>>|null  $details
     * @return array<int, array<string, mixed>>
     */
    private function workspaceList(School $school, ?string $module, ?string $screen, int $limit, ?array &$details = null): array
    {
        $query = WorkspaceRecord::query()->where('school_id', $school->getKey());
        if ($module) {
            $query->where('module', $module);
        }
        if ($screen) {
            $query->where('screen', $screen);
        }

        return $query
            ->select(['id', 'screen', 'name', 'detail', 'owner', 'effective_date', 'status', 'notes', 'created_at', 'updated_at'])
            ->latest('updated_at')->limit($limit)->get()
            ->map(function (WorkspaceRecord $record) use (&$details): array {
                $id = 'notice-'.$record->getKey();
                if ($details !== null) {
                    $details[$id] = $details[$id] ?? $this->recordDetail($record, 'School notice');
                }

                return [
                    'id' => $record->getKey(),
                    'title' => $record->name,
                    'copy' => $record->detail ?: ($record->notes ?: Str::headline(str_replace('-', ' ', $record->screen))),
                    'time' => $record->updated_at?->diffForHumans() ?: '',
                    'date' => $record->effective_date?->format('d M Y') ?: ($record->updated_at?->format('d M Y') ?: ''),
                    'status' => Str::headline(str_replace('_', ' ', (string) $record->status)),
                    'detailId' => $details !== null ? $id : null,
                ];
            })->values()->all();
    }

    /** @return array{title: string, eyebrow: string, rows: array<int, array{label: string, value: string}>} */
    private function recordDetail(WorkspaceRecord $record, string $eyebrow): array
    {
        return [
            'title' => $record->name,
            'eyebrow' => $eyebrow,
            'rows' => $this->rows([
                'Title' => $record->name,
                'Section' => Str::headline(str_replace('-', ' ', $record->screen)),
                'Details' => $record->detail ?: '—',
                'Owner' => $record->owner ?: '—',
                'Status' => Str::headline(str_replace('_', ' ', (string) $record->status)),
                'Effective date' => $record->effective_date?->format('d M Y') ?: '—',
                'Notes' => $record->notes ?: '—',
                'Last updated' => $record->updated_at?->format('d M Y H:i') ?: '—',
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function recordRow(WorkspaceRecord $record, ?string $detailId = null): array
    {
        return [
            'title' => $record->name,
            'copy' => trim(($record->detail ?: '').' '.($record->owner ? '· '.$record->owner : '')) ?: Str::headline(str_replace('-', ' ', $record->screen)),
            'time' => $record->updated_at?->diffForHumans() ?: '',
            'date' => $record->effective_date?->format('d M Y') ?: ($record->updated_at?->format('d M Y') ?: ''),
            'status' => Str::headline(str_replace('_', ' ', (string) $record->status)),
            'rawStatus' => $record->status,
            'screen' => $record->screen,
            'detailId' => $detailId,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $details
     * @param  array<string, string|int|float>  $detailRows
     * @return array{icon: string, tone: string, value: string, label: string, hint: string, detailId: string}
     */
    private function metric(string $icon, string $tone, string $value, string $label, string $hint, array &$details, string $detailId, array $detailRows): array
    {
        $details[$detailId] = ['title' => $label, 'eyebrow' => 'Dashboard metric', 'rows' => $this->rows($detailRows)];

        return ['icon' => $icon, 'tone' => $tone, 'value' => $value, 'label' => $label, 'hint' => $hint, 'detailId' => $detailId];
    }

    /**
     * @param  array<string, string|int|float|null>  $values
     * @return array<int, array{label: string, value: string}>
     */
    private function rows(array $values): array
    {
        return collect($values)->map(fn ($value, $label): array => [
            'label' => $label,
            'value' => $value === null || $value === '' ? '—' : (string) $value,
        ])->values()->all();
    }

    private function reportFailure(Throwable $exception, string $workspace): void
    {
        Log::warning('role_dashboard.payload_failed', [
            'workspace' => $workspace,
            'exception' => $exception::class,
            'message' => Str::limit($exception->getMessage(), 500, ''),
        ]);
    }

    private function applyDateFilter(Builder $query, array $filters, string $column = 'created_at'): void
    {
        $query
            ->when($filters['date_from'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate($column, '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate($column, '<=', $date));
    }

    private function applyDashboardFilters(Builder|Relation $query, array $filters, bool $applyBranch = true, string $dateColumn = 'created_at'): void
    {
        $query
            ->when($applyBranch && ($filters['branch_id'] ?? null), fn ($builder, $branchId) => $builder->where('branch_id', $branchId))
            ->when($filters['date_from'] ?? null, fn ($builder, $date) => $builder->whereDate($dateColumn, '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($builder, $date) => $builder->whereDate($dateColumn, '<=', $date));
    }

    private function canDo(User $user, string $permission): bool
    {
        try {
            return $this->permissions->allowsAnyScope($user, $permission);
        } catch (Throwable $e) {
            $this->reportFailure($e, 'permission_check');

            return false;
        }
    }

    private function currencySymbol(School $school): string
    {
        return CurrencySymbol::forSchool($school);
    }

    /** @return array<string, mixed> */
    private function emptyDashboard(string $role): array
    {
        return [
            'role' => $role,
            'metrics' => [],
            'activity' => [],
            'details' => [],
            'myClasses' => [],
            'todayClasses' => [],
            'contexts' => [],
            'notices' => [],
            'courses' => [],
            'dueHomework' => [],
            'pendingOptions' => [],
            'invoices' => [],
            'receipts' => [],
            'leaveQueue' => [],
            'departments' => [],
            'classes' => [],
            'trend' => [],
            'canCreateHomework' => false,
            'canSubmit' => false,
            'canRequestLeave' => false,
            'canRecordPayment' => false,
            'leaveTypes' => [],
            'paymentMethods' => [],
            'inviteRoles' => [],
            'canReviewLeave' => false,
            'canAnnounce' => false,
            'canInvite' => false,
        ];
    }

    /** @return array<string, mixed> */
    private function emptyWorkspace(string $role): array
    {
        return [
            'role' => $role,
            'metrics' => [],
            'activity' => [],
            'details' => [],
            'notices' => [],
            'branches' => [],
            'overdueList' => [],
            'routes' => [],
            'finance' => ['collected' => '—', 'outstanding' => '—'],
            'canCreate' => false,
            'recordStatuses' => WorkspaceRecord::STATUSES,
            'libraryUrl' => '#',
            'overdueUrl' => '#',
            'issueUrl' => '#',
            'transportUrl' => '#',
            'routeBuilderUrl' => '#',
            'maintenanceUrl' => '#',
            'canBranch' => false,
            'canEnquiry' => false,
        ];
    }
}
