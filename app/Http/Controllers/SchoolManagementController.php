<?php

namespace App\Http\Controllers;

use App\Jobs\ExportSchoolsJob;
use App\Services\BackgroundTaskService;
use App\Services\Platform\SchoolDirectoryService;
use App\Services\TablePreferenceService;
use App\Support\DashboardShell;
use App\Support\PortalNavigation;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SchoolManagementController extends Controller
{
    public function __construct(
        private readonly DashboardShell $shell,
        private readonly PortalNavigation $portalNavigation,
        private readonly SchoolDirectoryService $directory,
        private readonly TablePreferenceService $tablePreferences,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        // Unique listing form: /schools?workspace=platform only. The legacy
        // trigger ?create=1 (menu "Add school" params, old bookmarks)
        // redirects to the clean listing URL and carries the open-modal
        // intent in flash data instead of the URL.
        if ($request->exists('create')) {
            $query = $request->query();
            unset($query['create'], $query['workspace']);

            return redirect()
                ->route('website.schools', ['workspace' => 'platform', ...$query])
                ->with('open_school_create', true);
        }

        $schools = new LengthAwarePaginator([], 0, 25);
        $branchOptions = [];
        $planOptions = [];
        $filters = $this->directory->filters($request);

        try {
            $directory = $this->directory->data($request);
            $schools = $directory['schools'];
            $branchOptions = $directory['branchOptions'];
            $planOptions = $directory['planOptions'];
        } catch (Throwable) {
            // The directory renders an empty state until the database is available.
        }

        $statusLabels = SchoolDirectoryService::STATUS_LABELS;
        $schoolCount = $schools->total();
        $branchCount = count($branchOptions);
        $recordLabel = $schoolCount === 1 ? 'record' : 'records';
        $schoolLabel = $schoolCount === 1 ? 'school' : 'schools';
        $branchLabel = $branchCount === 1 ? 'branch' : 'branches';
        $savedViews = $this->tablePreferences->savedViews($request->user(), 'schools-directory');
        $visibleColumns = $this->tablePreferences->columns($request->user(), 'schools-directory');
        $exportUrl = route('super-admin.schools.export', [
            'workspace' => 'platform',
            ...array_filter($filters, fn (mixed $value): bool => $value !== null && $value !== ''),
        ]);

        $sidebarGroups = $this->portalNavigation->groups('platform_menu', $request);

        return view('schools.index', [
            'shell' => DashboardShell::flatten($this->shell->build($request, [
                'workspace' => WorkspaceRegistry::edunexaWorkspace('platform'),
                'workspaceKey' => 'platform',
                'groups' => $sidebarGroups,
                'activeKey' => 'schools',
                'brand' => ['name' => 'EduNexa', 'accent' => '', 'descriptor' => 'School ERP', 'icon' => 'school'],
                'userRoleLabel' => 'Platform administrator',
                'showLogout' => true,
                'ariaLabel' => 'Super Admin navigation',
                'school' => null,
                'resolveSchool' => false,
                'notifications' => [],
                'tasks' => [],
                'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Schools & branches']],
            ])),
            ...compact(
                'schools',
                'statusLabels',
                'branchOptions',
                'schoolCount',
                'planOptions',
                'branchCount',
                'recordLabel',
                'schoolLabel',
                'branchLabel',
                'filters',
                'savedViews',
                'visibleColumns',
                'exportUrl',
            ),
        ]);
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        $filters = $this->directory->filters($request);

        if (! app()->environment('testing') && config('queue.default') !== 'sync') {
            $task = app(BackgroundTaskService::class)->create('schools_export', $request->user());
            ExportSchoolsJob::dispatch($filters, $task->getKey(), $request->user()->getKey())->afterCommit();

            return redirect()->route('website.schools', ['workspace' => 'platform'])->with('status', 'School export queued. Track its progress from the background tasks panel.');
        }

        $fileName = 'schools-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['School', 'Branch', 'Students', 'Plan', 'Status', 'Last updated']);

            $this->directory->query($filters)->chunk(500, function ($schools) use ($output): void {
                foreach ($schools as $school) {
                    $row = $this->directory->present($school);
                    fputcsv($output, [$row['name'], $row['branch'], $row['students'], $row['plan'], $row['status'], $row['updated']]);
                }
            });

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
