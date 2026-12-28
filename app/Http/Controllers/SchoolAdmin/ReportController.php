<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReportExportJob;
use App\Models\ReportSchedule;
use App\Models\School;
use App\Services\BackgroundTaskService;
use App\Services\SchoolAdmin\ReportExportService;
use App\Services\SchoolAdmin\ReportService;
use App\Support\SchoolWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /** @var list<string> */
    private const SCREENS = ['attendance-reports', 'academic-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports', 'preview', 'export'];

    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly ReportService $reports,
        private readonly BackgroundTaskService $tasks,
        private readonly ReportExportService $exporter,
    ) {}

    public function show(Request $request, string $screen): View
    {
        abort_unless(in_array($screen, self::SCREENS, true), 404);
        $school = $this->school();
        $filters = $this->filters($request);
        $filterOptions = $this->reports->filters($school);
        $definitions = $this->reports->definitions();

        if ($screen === 'preview') {
            $cards = collect($definitions)->map(function (array $definition, string $key) use ($school, $filters): array {
                $report = $this->reports->report($school, $key, $filters, 1);

                return ['screen' => $key, 'title' => $definition['title'], 'description' => $definition['description'], 'total' => $report['total']];
            })->values();

            return view('reports.index', compact('school', 'screen', 'filters', 'filterOptions', 'definitions', 'cards'));
        }

        if ($screen === 'export') {
            $schedules = ReportSchedule::query()->where('school_id', $school->getKey())->latest()->limit(50)->get();

            return view('reports.index', compact('school', 'screen', 'filters', 'filterOptions', 'definitions', 'schedules'));
        }

        $report = $this->reports->report($school, $screen, $filters);

        return view('reports.index', array_merge(compact('school', 'screen', 'filters', 'filterOptions', 'definitions'), $report));
    }

    public function export(Request $request, string $screen, string $format): Response|RedirectResponse
    {
        abort_unless(array_key_exists($screen, $this->reports->definitions()), 404);
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);
        $school = $this->school();
        $filters = $this->filters($request);
        $query = $this->reports->query($school, $screen, $filters);
        $total = (clone $query)->count();
        $tenantId = $school->getAttribute('tenant_id');
        $tenantId = $tenantId === null ? null : (int) $tenantId;

        if ($request->boolean('async') || $total > 1000) {
            $task = $this->tasks->create('report_export', $request->user(), $tenantId, $school->getKey(), $total);
            GenerateReportExportJob::dispatch($school->getKey(), $screen, $format, $filters, $task->getKey(), $tenantId)->afterCommit();

            return back()->with('status', 'The export is being prepared in the background. Task ID: '.$task->getKey());
        }

        $definition = $this->reports->definitions()[$screen];
        $rows = $query->get()->map(fn (object $row): array => (array) $row)->all();
        $content = $format === 'pdf'
            ? $this->exporter->renderPdf($school, $definition, $rows)
            : $this->exporter->renderExcel($school, $definition, $rows);
        $extension = $format === 'pdf' ? 'pdf' : 'xls';
        $contentType = $format === 'pdf' ? 'application/pdf' : 'application/vnd.ms-excel';

        return response($content)->header('Content-Type', $contentType)->header(
            'Content-Disposition',
            'attachment; filename="'.$screen.'-'.now()->format('YmdHis').'.'.$extension.'"',
        );
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'screen' => ['required', Rule::in(array_keys($this->reports->definitions()))],
            'format' => ['required', Rule::in(['pdf', 'excel'])],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'next_run_at' => ['required', 'date', 'after:now'],
            'email' => ['nullable', 'email', 'max:180'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'class_name' => ['nullable', 'string', 'max:80'],
            'section' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:30'],
            'search' => ['nullable', 'string', 'max:180'],
        ]);
        $filters = $this->reports->normaliseReportFilters($data);
        $tenantId = $school->getAttribute('tenant_id');
        $tenantId = $tenantId === null ? null : (int) $tenantId;

        ReportSchedule::query()->create([
            'tenant_id' => $tenantId,
            'school_id' => $school->getKey(),
            'created_by' => $request->user()->getKey(),
            'screen' => $data['screen'],
            'format' => $data['format'],
            'frequency' => $data['frequency'],
            'filters' => $filters,
            'email' => $data['email'] ?? null,
            'next_run_at' => CarbonImmutable::parse($data['next_run_at']),
            'is_active' => true,
        ]);

        return back()->with('status', 'Report schedule created.');
    }

    public function destroySchedule(ReportSchedule $schedule): RedirectResponse
    {
        abort_unless((int) $schedule->getAttribute('school_id') === $this->school()->getKey(), 404);
        $schedule->update(['is_active' => false]);

        return back()->with('status', 'Report schedule disabled.');
    }

    public function downloadTask(Request $request, string $task): mixed
    {
        $school = $this->school();
        $tenantId = $school->getAttribute('tenant_id');
        $tenantId = $tenantId === null ? null : (int) $tenantId;
        $record = $this->tasks->forUser($task, $request->user(), $tenantId);
        $schoolId = (int) $record->getAttribute('school_id');
        $status = (string) $record->getAttribute('status');
        $filePath = $record->getAttribute('file_path');
        $fileName = $record->getAttribute('file_name');
        abort_unless($schoolId === $school->getKey(), 404);
        abort_unless($status === 'completed' && filled($filePath), 409, 'The background file is not ready.');
        abort_unless(Storage::disk('local')->exists((string) $filePath), 404, 'The background file is no longer available.');

        return Storage::download((string) $filePath, $fileName ?: basename((string) $filePath));
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $this->reports->normaliseReportFilters($request->only([
            'date_from', 'date_to', 'branch_id', 'academic_year_id', 'class_name', 'section', 'status', 'search',
        ]));
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before viewing reports.');

        return $school;
    }
}
