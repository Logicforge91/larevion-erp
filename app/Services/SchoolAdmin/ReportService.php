<?php

namespace App\Services\SchoolAdmin;

use App\Models\FeeInvoice;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Support\TenantCache;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportService
{
    public const CATEGORIES = [
        'student-reports', 'attendance-reports', 'academic-reports', 'financial-reports',
        'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports',
    ];

    public function __construct(
        private readonly Request $request,
        private readonly TenantCache $tenantCache,
    ) {}

    public function summary(School $school, string $category): array
    {
        abort_unless(in_array($category, self::CATEGORIES, true), 404);
        [$from, $to] = $this->dateRange();
        $filters = $this->filters($school);
        $tenantId = $school->tenant_id !== null ? (int) $school->tenant_id : null;
        $filterHash = md5(json_encode([$from->toDateString(), $to->toDateString(), $filters]));

        return $this->tenantCache->remember(
            'school-report',
            now()->addMinutes(5),
            function () use ($school, $category, $from, $to, $filters): array {
                return match ($category) {
                    'student-reports' => $this->studentSummary($school, $filters),
                    'attendance-reports' => $this->attendanceSummary($school, $from, $to, $filters),
                    'financial-reports' => $this->financeSummary($school, $from, $to, $filters),
                    default => [
                        'category' => $category,
                        'date_range' => [$from->toDateString(), $to->toDateString()],
                        'filters' => $filters,
                        'status' => 'ready',
                        'message' => 'The module report adapter is ready for its domain tables.',
                    ],
                };
            },
            [$school->getKey(), $category, $filterHash],
            $tenantId,
        );
    }

    /**
     * Drop every cached school report for the school's tenant by
     * advancing the `school-report` group version (TenantCache
     * strategy 1). The 5-minute TTL remains the backstop.
     */
    public function invalidateSchoolReports(School $school): void
    {
        $tenantId = $school->tenant_id !== null ? (int) $school->tenant_id : null;

        $this->tenantCache->bumpVersion('school-report', $tenantId);
    }

    private function studentSummary(School $school, array $filters): array
    {
        $query = Student::query()->where('school_id', $school->getKey());
        $this->applyStudentFilters($query, $filters);

        $students = $query->get(['status']);

        return [
            'category' => 'student-reports',
            'filters' => $filters,
            'totals' => [
                'students' => $students->count(),
                'active' => $students->where('status', 'active')->count(),
                'inactive' => $students->whereIn('status', ['inactive', 'transferred', 'alumni'])->count(),
            ],
        ];
    }

    private function attendanceSummary(School $school, CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $query = StudentAttendance::query()
            ->where('school_id', $school->getKey())
            ->whereHas('session', fn ($sessionQuery) => $sessionQuery
                ->whereBetween('session_date', [$from->toDateString(), $to->toDateString()])
                ->where('session_type', 'student'));

        $this->applyAttendanceFilters($query, $filters);
        $attendance = $query->get(['status']);
        $total = $attendance->count();
        $present = $attendance->filter(fn ($record): bool => in_array(strtoupper((string) $record->status), ['PRESENT', 'LATE'], true))->count();

        return [
            'category' => 'attendance-reports',
            'date_range' => [$from->toDateString(), $to->toDateString()],
            'filters' => $filters,
            'totals' => [
                'records' => $total,
                'present' => $present,
                'absent' => $attendance->filter(fn ($record): bool => strtoupper((string) $record->status) === 'ABSENT')->count(),
                'leave' => $attendance->filter(fn ($record): bool => in_array(strtoupper((string) $record->status), ['ON_LEAVE', 'LEAVE'], true))->count(),
            ],
            'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ];
    }

    private function financeSummary(School $school, CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $query = FeeInvoice::query()
            ->where('school_id', $school->getKey())
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()]);

        $this->applyFinanceFilters($query, $filters);
        $invoices = $query->get(['total', 'amount_paid']);

        return [
            'category' => 'financial-reports',
            'date_range' => [$from->toDateString(), $to->toDateString()],
            'filters' => $filters,
            'totals' => [
                'invoices' => $invoices->count(),
                'billed' => (float) $invoices->sum(fn ($invoice): float => (float) $invoice->total),
                'collected' => (float) $invoices->sum(fn ($invoice): float => (float) $invoice->amount_paid),
                'outstanding' => (float) $invoices->sum(fn ($invoice): float => (float) $invoice->total - (float) $invoice->amount_paid),
            ],
        ];
    }

    private function dateRange(): array
    {
        $from = CarbonImmutable::parse($this->request->input('date_from', now()->startOfMonth()->toDateString()));
        $to = CarbonImmutable::parse($this->request->input('date_to', now()->toDateString()));
        abort_if($from->gt($to), 422, 'date_from must be before date_to.');

        return [$from, $to];
    }

    private function filters(School $school): array
    {
        return [
            'branch_id' => $this->request->integer('branch_id') ?: null,
            'class_name' => $this->request->string('class_name')->trim()->value() ?: null,
            'section' => $this->request->string('section')->trim()->value() ?: null,
            'academic_year_id' => $this->request->integer('academic_year_id') ?: null,
            'school_id' => $school->getKey(),
        ];
    }

    private function applyStudentFilters($query, array $filters): void
    {
        foreach (['branch_id', 'academic_year_id', 'class_name', 'section'] as $filter) {
            if ($filters[$filter] !== null) {
                $query->where($filter, $filters[$filter]);
            }
        }
    }

    private function applyAttendanceFilters($query, array $filters): void
    {
        if ($filters['branch_id'] !== null) {
            $query->where('branch_id', $filters['branch_id']);
        }
        if ($filters['academic_year_id'] !== null) {
            $query->whereHas('student', fn ($studentQuery) => $studentQuery->where('academic_year_id', $filters['academic_year_id']));
        }
        if ($filters['class_name'] !== null || $filters['section'] !== null) {
            $query->whereHas('student', function ($studentQuery) use ($filters): void {
                $this->applyStudentFilters($studentQuery, $filters);
            });
        }
    }

    private function applyFinanceFilters($query, array $filters): void
    {
        foreach (['branch_id', 'academic_year_id'] as $filter) {
            if ($filters[$filter] !== null) {
                $query->where($filter, $filters[$filter]);
            }
        }
        if ($filters['class_name'] !== null || $filters['section'] !== null) {
            $query->whereHas('student', function ($studentQuery) use ($filters): void {
                $this->applyStudentFilters($studentQuery, $filters);
            });
        }
    }
}
