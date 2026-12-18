<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\StudentManagementController;
use App\Jobs\ProcessImportBatchJob;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\BackgroundTaskService;
use App\Services\ImportCenterService;
use App\Services\PermissionService;
use App\Support\DashboardShell;
use App\Support\OperationsRegistry;
use App\Support\SchoolWorkspace;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ImportCenterController extends Controller
{
    public function __construct(
        private readonly DashboardShell $shell,
        private readonly SchoolWorkspace $workspace,
        private readonly ImportCenterService $imports,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $selectedBatch = null;
        if ($request->filled('batch')) {
            $selectedBatch = ImportBatch::query()
                ->where('user_id', $user->getKey())
                ->with('task')
                ->findOrFail($request->string('batch')->toString());
        }

        $moduleOptions = $this->moduleOptions();
        $school = $this->workspace->current();
        $recentBatches = ImportBatch::query()
            ->where('user_id', $user->getKey())
            ->with('task')
            ->latest()
            ->limit(12)
            ->get();

        return view('import-center.index', [
            'shell' => DashboardShell::flatten($this->shell->build($request, [
                'workspace' => WorkspaceRegistry::edunexaWorkspaceForRole($user->role),
                'workspaceKey' => WorkspaceRegistry::edunexaKeyForRole($user->role),
                'activeKey' => 'import-center',
                'school' => $school,
                'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Import center']],
            ])),
            'school' => $school,
            'targets' => $this->imports->targets(),
            'columns' => $selectedBatch ? $this->imports->columns($selectedBatch->target) : [],
            'moduleOptions' => $moduleOptions,
            'selectedBatch' => $selectedBatch,
            'recentBatches' => $recentBatches,
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $data = $request->validate([
            'target' => ['required', Rule::in(array_keys($this->imports->targets()))],
            'module' => ['nullable', 'string', 'max:80'],
            'screen' => ['nullable', 'string', 'max:80'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'extensions:csv,txt,xlsx', 'max:10240'],
        ]);
        $school = $this->workspace->current();
        abort_unless($school->exists && $school->tenant_id, 403, 'Select an active school workspace before importing data.');
        [$module, $screen] = $this->validatedDestination($data['target'], $data['module'] ?? null, $data['screen'] ?? null);
        $this->authorizeTarget($user, $data['target'], $module);

        try {
            $parsed = $this->imports->parse($data['file']);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $batchId = (string) Str::uuid();
        $extension = Str::lower((string) $data['file']->getClientOriginalExtension());
        $storagePath = $data['file']->storeAs('import-batches/'.$school->tenant_id, $batchId.'.'.$extension, 'local');
        abort_unless(is_string($storagePath), 500, 'The import file could not be stored for preview.');
        $prepared = $this->imports->prepareMapping($data['target'], $parsed['headers']);
        $mappedRows = $this->imports->mapRows($parsed['rows'], $prepared['mapping']);
        $validated = $prepared['errors'] === []
            ? $this->imports->validateRows($data['target'], $mappedRows, $school->getKey())
            : ['valid_rows' => [], 'errors' => []];
        $validationErrors = [
            ...array_map(static fn (array $error): array => [...$error, 'row' => 0], $prepared['errors']),
            ...$validated['errors'],
        ];

        ImportBatch::withoutGlobalScopes()->create([
            'id' => $batchId,
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'user_id' => $user->getKey(),
            'target' => $data['target'],
            'module' => $module,
            'screen' => $screen,
            'status' => ImportBatch::STATUS_DRAFT,
            'original_name' => Str::limit((string) $data['file']->getClientOriginalName(), 255, ''),
            'storage_path' => $storagePath,
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
            'mapping' => $prepared['mapping'],
            'validation_errors' => $validationErrors,
            'total_rows' => count($parsed['rows']),
            'valid_rows' => count($validated['valid_rows']),
            'expires_at' => now()->addDay(),
        ]);

        return redirect()->route('import-center.index', ['batch' => $batchId])->with('status', 'File uploaded. Map the columns and review validation results before queueing the import.');
    }

    public function process(Request $request, string $batch): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $importBatch = ImportBatch::query()
            ->where('user_id', $user->getKey())
            ->findOrFail($batch);
        abort_unless(in_array($importBatch->status, [ImportBatch::STATUS_DRAFT, ImportBatch::STATUS_FAILED], true), 409, 'This import batch is no longer available for processing.');
        $data = $request->validate(['mapping' => ['required', 'array'], 'mapping.*' => ['nullable', 'string', 'max:100']]);
        $this->authorizeTarget($user, $importBatch->target, $importBatch->module);

        $prepared = $this->imports->prepareMapping($importBatch->target, $importBatch->headers ?? [], $data['mapping']);
        $mappedRows = $this->imports->mapRows($importBatch->rows ?? [], $prepared['mapping']);
        $validated = $prepared['errors'] === []
            ? $this->imports->validateRows($importBatch->target, $mappedRows, $importBatch->school_id)
            : ['valid_rows' => [], 'errors' => []];
        $errors = [
            ...array_map(static fn (array $error): array => [...$error, 'row' => 0], $prepared['errors']),
            ...$validated['errors'],
        ];

        $importBatch->update([
            'mapping' => $prepared['mapping'],
            'validation_errors' => $errors,
            'valid_rows' => count($validated['valid_rows']),
        ]);

        if ($prepared['errors'] !== [] || $validated['valid_rows'] === []) {
            return redirect()->route('import-center.index', ['batch' => $importBatch->getKey()])->with('error', $prepared['errors'] !== [] ? 'Map all required columns before queueing the import.' : 'No valid rows are available to import. Fix the validation errors and try again.');
        }

        $task = app(BackgroundTaskService::class)->create(
            'import_center_'.$importBatch->target,
            $user,
            $importBatch->tenant_id,
            $importBatch->school_id,
            count($mappedRows),
        );
        $importBatch->update(['status' => ImportBatch::STATUS_QUEUED, 'task_id' => $task->getKey()]);
        ProcessImportBatchJob::dispatch($importBatch->getKey(), $task->getKey(), $importBatch->tenant_id)->afterCommit();

        return redirect()->route('import-center.index', ['batch' => $importBatch->getKey()])->with('status', 'Import queued. Track its progress from the background tasks panel. Invalid rows will be reported in the task result.');
    }

    public function destroy(Request $request, string $batch): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $importBatch = ImportBatch::query()->where('user_id', $user->getKey())->findOrFail($batch);
        abort_unless(in_array($importBatch->status, [ImportBatch::STATUS_DRAFT, ImportBatch::STATUS_FAILED], true), 409, 'Only draft or failed imports can be discarded.');
        if ($importBatch->storage_path) {
            Storage::disk('local')->delete($importBatch->storage_path);
        }
        $importBatch->delete();

        return redirect()->route('import-center.index')->with('status', 'Import draft discarded.');
    }

    /** @return array<string, array{label: string, screens: array<string, string>}> */
    private function moduleOptions(): array
    {
        $modules = [];
        foreach (OperationsController::modules() as $module) {
            $config = OperationsRegistry::moduleConfig($module);
            $screens = [];
            foreach ($config['screens'] as $screen => $screenConfig) {
                if (OperationsRegistry::usesGenericRecords($module, $screen)) {
                    $screens[$screen] = $screenConfig['label'];
                }
            }
            if ($screens !== []) {
                $modules[$module] = ['label' => $config['label'], 'screens' => $screens];
            }
        }

        return $modules;
    }

    /** @return array{0: string|null, 1: string|null} */
    private function validatedDestination(string $target, ?string $module, ?string $screen): array
    {
        if ($target === 'students') {
            return [null, null];
        }

        abort_unless(is_string($module) && isset($this->moduleOptions()[$module]), 422, 'Choose a valid destination module.');
        $screens = $this->moduleOptions()[$module]['screens'];
        abort_unless(is_string($screen) && isset($screens[$screen]), 422, 'Choose a valid destination screen.');

        return [$module, $screen];
    }

    private function authorizeTarget(User $user, string $target, ?string $module): void
    {
        $permissions = app(PermissionService::class);
        if ($target === 'students') {
            abort_unless($permissions->allowsForAction($user, StudentManagementController::class.'::import / students create'), 403, 'You do not have permission to import students.');

            return;
        }

        abort_unless(is_string($module), 422, 'Choose a destination module.');
        abort_unless($permissions->allowsAnyScopeForAction($user, 'Record '.$module.' / create'), 403, 'You do not have permission to import records into this module.');
    }
}
