<?php

namespace App\Services\SchoolAdmin;

use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\FeeInvoice;
use App\Models\InventoryItem;
use App\Models\PayrollRun;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentResult;
use App\Models\StudentTransportAllocation;
use App\Models\VendorOrder;
use App\Support\TenantCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportService
{
    /** @var list<string> */
    public const REPORT_SCREENS = [
        'attendance-reports', 'academic-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports',
    ];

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
        $filters = $this->summaryFilters($school);
        $tenantId = $school->getAttribute('tenant_id');
        $tenantId = $tenantId === null ? null : (int) $tenantId;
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
        $tenantId = $school->getAttribute('tenant_id');
        $tenantId = $tenantId === null ? null : (int) $tenantId;

        $this->tenantCache->bumpVersion('school-report', $tenantId);
    }

    /** @return array<string, array<string, mixed>> */
    public function definitions(): array
    {
        return [
            'attendance-reports' => [
                'title' => 'Attendance Reports',
                'description' => 'Student attendance records, status, class context and approval state.',
                'columns' => ['Student', 'Admission number', 'Date', 'Class', 'Section', 'Period', 'Status', 'Remarks'],
            ],
            'academic-reports' => [
                'title' => 'Academic Reports',
                'description' => 'Exam outcomes, class performance, grades and publication status.',
                'columns' => ['Student', 'Admission number', 'Class', 'Exam', 'Academic year', 'Percentage', 'Grade', 'Status'],
            ],
            'hr-payroll' => [
                'title' => 'HR & Payroll',
                'description' => 'Payroll runs, employee counts, gross pay, deductions and net pay.',
                'columns' => ['Period', 'Employees', 'Gross pay', 'Deductions', 'Net pay', 'Status', 'Paid on'],
            ],
            'transport-reports' => [
                'title' => 'Transport Reports',
                'description' => 'Student route allocations with vehicle and stop assignments.',
                'columns' => ['Student', 'Admission number', 'Route', 'Vehicle', 'Stop', 'Starts on', 'Ends on', 'Status'],
            ],
            'inventory-reports' => [
                'title' => 'Inventory Reports',
                'description' => 'On-hand stock, reorder levels, stock value and supplier ownership.',
                'columns' => ['SKU', 'Item', 'Category', 'Warehouse', 'On hand', 'Reorder level', 'Unit cost', 'Stock value', 'Status'],
            ],
            'vendor-reports' => [
                'title' => 'Vendor Reports',
                'description' => 'School vendor orders, commissions, vendor totals and fulfilment status.',
                'columns' => ['Order', 'Vendor', 'Status', 'Subtotal', 'Commission', 'Vendor total', 'Created'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(School $school): array
    {
        return [
            'branches' => Branch::query()->where('school_id', $school->getKey())->orderBy('name')->get(['id', 'name']),
            'academicYears' => AcademicYear::query()->where('school_id', $school->getKey())->orderByDesc('starts_on')->get(['id', 'name']),
            'academicClasses' => $school->academicClasses()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'sections' => AcademicSection::query()->where('school_id', $school->getKey())->orderBy('name')->get(['id', 'name']),
            'statuses' => ['active', 'approved', 'generated', 'paid', 'pending', 'draft', 'cancelled', 'suspended'],
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function report(School $school, string $screen, array $filters = [], int $limit = 100): array
    {
        $definition = $this->definitions()[$screen] ?? abort(404);
        $query = $this->query($school, $screen, $filters);
        $total = (clone $query)->count();
        $rows = $query->limit(min(max($limit, 1), 500))->get()->map(fn (object $row): array => (array) $row)->all();

        return [
            'definition' => $definition,
            'rows' => $rows,
            'total' => $total,
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $filters */
    public function query(School $school, string $screen, array $filters = []): EloquentBuilder
    {
        $filters = $this->normaliseReportFilters($filters);

        return match ($screen) {
            'attendance-reports' => $this->attendanceQuery($school, $filters),
            'academic-reports' => $this->academicQuery($school, $filters),
            'hr-payroll' => $this->payrollQuery($school, $filters),
            'transport-reports' => $this->transportQuery($school, $filters),
            'inventory-reports' => $this->inventoryQuery($school, $filters),
            'vendor-reports' => $this->vendorQuery($school, $filters),
            default => abort(404),
        };
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function normaliseReportFilters(array $filters): array
    {
        $from = $this->parseReportDate($filters['date_from'] ?? now()->startOfMonth()->toDateString(), 'date_from');
        $to = $this->parseReportDate($filters['date_to'] ?? now()->toDateString(), 'date_to');
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['date_from' => 'The start date must be before or equal to the end date.']);
        }

        return [
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'branch_id' => filled($filters['branch_id'] ?? null) ? (int) $filters['branch_id'] : null,
            'academic_year_id' => filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null,
            'class_name' => filled($filters['class_name'] ?? null) ? trim((string) $filters['class_name']) : null,
            'section' => filled($filters['section'] ?? null) ? trim((string) $filters['section']) : null,
            'status' => filled($filters['status'] ?? null) ? strtolower(trim((string) $filters['status'])) : null,
            'search' => filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null,
        ];
    }

    /** @param array<string, mixed> $filters */
    private function academicQuery(School $school, array $filters): EloquentBuilder
    {
        $query = StudentResult::query()
            ->from('student_results as results')
            ->leftJoin('students', 'students.id', '=', 'results.student_id')
            ->leftJoin('exams', 'exams.id', '=', 'results.exam_id')
            ->leftJoin('academic_years as years', 'years.id', '=', 'results.academic_year_id')
            ->where('results.school_id', $school->getKey())
            ->where('students.school_id', $school->getKey())
            ->whereBetween('results.created_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->select([
                'results.id',
                'students.admission_number',
                'results.percentage', 'results.grade',
            ])
            ->selectRaw("TRIM(CONCAT(COALESCE(students.first_name, ''), ' ', COALESCE(students.last_name, ''))) as student")
            ->selectRaw("TRIM(CONCAT(COALESCE(students.class_name, ''), ' ', COALESCE(students.section, ''))) as class")
            ->selectRaw("COALESCE(exams.name, 'Examination') as exam")
            ->selectRaw("COALESCE(years.name, '—') as academic_year")
            ->selectRaw('COALESCE(results.result_status, results.status) as status')
            ->orderByDesc('results.created_at');

        $this->applyStudentJoinFilters($query, $filters);

        if ($filters['search'] !== null) {
            $query->where(function (EloquentBuilder $search) use ($filters): void {
                $search->where('students.first_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.last_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.admission_number', 'like', '%'.$filters['search'].'%');
            });
        }
        if ($filters['status'] !== null) {
            $query->where(function (EloquentBuilder $statusQuery) use ($filters): void {
                $statusQuery->where('results.result_status', $filters['status'])
                    ->orWhere(function (EloquentBuilder $fallbackQuery) use ($filters): void {
                        $fallbackQuery->whereNull('results.result_status')
                            ->where('results.status', $filters['status']);
                    });
            });
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function attendanceQuery(School $school, array $filters): EloquentBuilder
    {
        $query = StudentAttendance::query()
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'student_attendance.attendance_session_id')
            ->join('students', 'students.id', '=', 'student_attendance.student_id')
            ->where('student_attendance.school_id', $school->getKey())
            ->where('sessions.session_type', 'student')
            ->whereBetween('sessions.session_date', [$filters['date_from'], $filters['date_to']])
            ->select('student_attendance.id', 'student_attendance.remarks')
            ->selectRaw("TRIM(CONCAT(COALESCE(students.first_name, ''), ' ', COALESCE(students.last_name, ''))) as student")
            ->selectRaw("COALESCE(students.admission_number, '—') as admission_number")
            ->selectRaw("COALESCE(sessions.session_date, '—') as date")
            ->selectRaw("COALESCE(sessions.class_name, students.class_name, '—') as class")
            ->selectRaw("COALESCE(sessions.section, students.section, '—') as section")
            ->selectRaw("COALESCE(sessions.period, 'full-day') as period")
            ->selectRaw("COALESCE(student_attendance.status, 'NOT_MARKED') as status")
            ->orderByDesc('sessions.session_date')
            ->orderBy('students.last_name')
            ->orderBy('students.first_name');

        if ($filters['branch_id'] !== null) {
            $query->where('student_attendance.branch_id', $filters['branch_id']);
        }
        if ($filters['academic_year_id'] !== null) {
            $query->where('students.academic_year_id', $filters['academic_year_id']);
        }
        if ($filters['class_name'] !== null) {
            $query->where(function (EloquentBuilder $classQuery) use ($filters): void {
                $classQuery->where('sessions.class_name', $filters['class_name'])->orWhere('students.class_name', $filters['class_name']);
            });
        }
        if ($filters['section'] !== null) {
            $query->where(function (EloquentBuilder $sectionQuery) use ($filters): void {
                $sectionQuery->where('sessions.section', $filters['section'])->orWhere('students.section', $filters['section']);
            });
        }
        if ($filters['status'] !== null) {
            $query->where('student_attendance.status', strtoupper($filters['status']));
        }
        if ($filters['search'] !== null) {
            $query->where(function (EloquentBuilder $searchQuery) use ($filters): void {
                $searchQuery->where('students.first_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.last_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.admission_number', 'like', '%'.$filters['search'].'%');
            });
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function payrollQuery(School $school, array $filters): EloquentBuilder
    {
        $from = CarbonImmutable::parse($filters['date_from']);
        $to = CarbonImmutable::parse($filters['date_to']);
        $query = PayrollRun::query()
            ->where('school_id', $school->getKey())
            ->where(function (EloquentBuilder $period) use ($from): void {
                $period->where('period_year', '>', $from->year)
                    ->orWhere(function (EloquentBuilder $sameYear) use ($from): void {
                        $sameYear->where('period_year', $from->year)->where('period_month', '>=', $from->month);
                    });
            })
            ->where(function (EloquentBuilder $period) use ($to): void {
                $period->where('period_year', '<', $to->year)
                    ->orWhere(function (EloquentBuilder $sameYear) use ($to): void {
                        $sameYear->where('period_year', $to->year)->where('period_month', '<=', $to->month);
                    });
            })
            ->select([
                'id',
                'employee_count', 'gross_total', 'deductions_total', 'net_total', 'status', 'paid_at',
            ])
            ->selectRaw("CONCAT(period_year, '-', LPAD(period_month, 2, '0')) as period")
            ->orderByDesc('period_year')->orderByDesc('period_month');

        $this->applyCommonFilters($query, $filters, 'payroll_runs');

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function transportQuery(School $school, array $filters): EloquentBuilder
    {
        $query = StudentTransportAllocation::query()
            ->from('student_transport_allocations as allocations')
            ->join('students', 'students.id', '=', 'allocations.student_id')
            ->leftJoin('transport_routes as routes', 'routes.id', '=', 'allocations.transport_route_id')
            ->leftJoin('vehicles', 'vehicles.id', '=', 'routes.vehicle_id')
            ->leftJoin('route_stops as stops', 'stops.id', '=', 'allocations.route_stop_id')
            ->where('allocations.school_id', $school->getKey())
            ->where(function (EloquentBuilder $date) use ($filters): void {
                $date->where(function (EloquentBuilder $starts) use ($filters): void {
                    $starts->whereNull('allocations.starts_on')->orWhere('allocations.starts_on', '<=', $filters['date_to']);
                })->where(function (EloquentBuilder $ends) use ($filters): void {
                    $ends->whereNull('allocations.ends_on')->orWhere('allocations.ends_on', '>=', $filters['date_from']);
                });
            })
            ->select([
                'allocations.id',
                'students.admission_number',
                'allocations.starts_on', 'allocations.ends_on', 'allocations.status',
            ])
            ->selectRaw("TRIM(CONCAT(COALESCE(students.first_name, ''), ' ', COALESCE(students.last_name, ''))) as student")
            ->selectRaw("COALESCE(routes.name, 'Unassigned route') as route")
            ->selectRaw("COALESCE(vehicles.registration_number, '—') as vehicle")
            ->selectRaw("COALESCE(stops.name, '—') as stop")
            ->orderBy('routes.name')->orderBy('students.first_name');

        $this->applyStudentJoinFilters($query, $filters);
        $this->applyCommonFilters($query, $filters, 'allocations');
        if ($filters['search'] !== null) {
            $query->where(function (EloquentBuilder $search) use ($filters): void {
                $search->where('students.first_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.last_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('students.admission_number', 'like', '%'.$filters['search'].'%')
                    ->orWhere('routes.name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('vehicles.registration_number', 'like', '%'.$filters['search'].'%');
            });
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function inventoryQuery(School $school, array $filters): EloquentBuilder
    {
        $query = InventoryItem::query()
            ->from('inventory_items as items')
            ->leftJoin('inventory_categories as categories', 'categories.id', '=', 'items.category_id')
            ->leftJoin('inventory_warehouses as warehouses', 'warehouses.id', '=', 'items.warehouse_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'items.supplier_id')
            ->where('items.school_id', $school->getKey())
            ->whereBetween('items.created_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->select([
                'items.id', 'items.sku', 'items.name',
                'items.reorder_level', 'items.unit_cost',
            ])
            ->selectRaw("COALESCE(categories.name, '—') as category")
            ->selectRaw("COALESCE(warehouses.name, '—') as warehouse")
            ->selectRaw('COALESCE((SELECT SUM(m.quantity) FROM stock_movements m WHERE m.inventory_item_id = items.id AND m.school_id = items.school_id), 0) as on_hand')
            ->selectRaw('COALESCE((SELECT SUM(m.quantity) FROM stock_movements m WHERE m.inventory_item_id = items.id AND m.school_id = items.school_id), 0) * items.unit_cost as stock_value')
            ->selectRaw("CASE WHEN items.is_active = 1 THEN 'active' ELSE 'inactive' END as status")
            ->orderBy('items.name');

        if ($filters['search'] !== null) {
            $query->where(function (EloquentBuilder $search) use ($filters): void {
                $search->where('items.name', 'like', '%'.$filters['search'].'%')->orWhere('items.sku', 'like', '%'.$filters['search'].'%');
            });
        }
        if ($filters['status'] !== null) {
            $query->where('items.is_active', $filters['status'] === 'active');
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function vendorQuery(School $school, array $filters): EloquentBuilder
    {
        $query = VendorOrder::query()
            ->from('vendor_orders as vendor_orders')
            ->join('orders', 'orders.id', '=', 'vendor_orders.order_id')
            ->join('vendors', 'vendors.id', '=', 'vendor_orders.vendor_id')
            ->where('orders.school_id', $school->getKey())
            ->whereBetween('vendor_orders.created_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->select([
                'vendor_orders.id', 'orders.order_number as order', 'vendors.business_name as vendor', 'vendor_orders.status',
                'vendor_orders.created_at as created',
            ])
            ->selectRaw('vendor_orders.subtotal_minor / 100 as subtotal')
            ->selectRaw('vendor_orders.commission_minor / 100 as commission')
            ->selectRaw('vendor_orders.vendor_total_minor / 100 as vendor_total')
            ->orderByDesc('vendor_orders.created_at');

        $this->applyCommonFilters($query, $filters, 'vendor_orders');
        if ($filters['search'] !== null) {
            $query->where(function (EloquentBuilder $search) use ($filters): void {
                $search->where('vendors.business_name', 'like', '%'.$filters['search'].'%')->orWhere('orders.order_number', 'like', '%'.$filters['search'].'%');
            });
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function applyStudentJoinFilters(EloquentBuilder $query, array $filters): void
    {
        if ($filters['branch_id'] !== null) {
            $query->where('students.branch_id', $filters['branch_id']);
        }
        if ($filters['academic_year_id'] !== null) {
            $query->where('students.academic_year_id', $filters['academic_year_id']);
        }
        if ($filters['class_name'] !== null) {
            $query->where('students.class_name', $filters['class_name']);
        }
        if ($filters['section'] !== null) {
            $query->where('students.section', $filters['section']);
        }
    }

    /** @param array<string, mixed> $filters */
    private function applyCommonFilters(EloquentBuilder $query, array $filters, string $table): void
    {
        if ($filters['status'] !== null) {
            $query->where($table.'.status', $filters['status']);
        }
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
        $from = $this->parseReportDate($this->request->input('date_from', now()->startOfMonth()->toDateString()), 'date_from');
        $to = $this->parseReportDate($this->request->input('date_to', now()->toDateString()), 'date_to');
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['date_from' => 'The start date must be before or equal to the end date.']);
        }

        return [$from, $to];
    }

    private function summaryFilters(School $school): array
    {
        return [
            'branch_id' => $this->request->integer('branch_id') ?: null,
            'class_name' => $this->request->string('class_name')->trim()->value() ?: null,
            'section' => $this->request->string('section')->trim()->value() ?: null,
            'academic_year_id' => $this->request->integer('academic_year_id') ?: null,
            'school_id' => $school->getKey(),
        ];
    }

    private function applyStudentFilters(EloquentBuilder $query, array $filters): void
    {
        foreach (['branch_id', 'academic_year_id', 'class_name', 'section'] as $filter) {
            if ($filters[$filter] !== null) {
                $query->where($filter, $filters[$filter]);
            }
        }
    }

    private function applyAttendanceFilters(EloquentBuilder $query, array $filters): void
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

    private function applyFinanceFilters(EloquentBuilder $query, array $filters): void
    {
        foreach (['branch_id', 'academic_year_id'] as $filter) {
            if ($filters[$filter] !== null) {
                $query->where($filter, $filters[$filter]);
            }
        }
        if ($query instanceof EloquentBuilder && ($filters['class_name'] !== null || $filters['section'] !== null)) {
            $query->whereHas('student', function ($studentQuery) use ($filters): void {
                $this->applyStudentFilters($studentQuery, $filters);
            });
        }
    }

    private function parseReportDate(mixed $value, string $field): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse((string) $value);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Enter a valid date.']);
        }
    }
}
