<?php

namespace App\Jobs;

use App\Http\Controllers\Api\V1\StudentManagementController;
use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\ImportBatch;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\AuditActivityService;
use App\Services\BackgroundTaskService;
use App\Services\ImportCenterService;
use App\Services\PermissionService;
use App\Services\StudentService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessImportBatchJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(
        public readonly string $batchId,
        public readonly string $backgroundTaskId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('imports');
    }

    public function uniqueId(): string
    {
        return 'import-center:'.$this->tenantId.':'.$this->batchId;
    }

    public function handle(
        ImportCenterService $imports,
        StudentService $students,
        PermissionService $permissions,
        SubscriptionService $subscriptions,
        AuditActivityService $audit,
    ): void {
        $this->runInTenantContext(function () use ($imports, $students, $permissions, $subscriptions, $audit): void {
            $this->startBackgroundTask('Preparing the import.');
            $batch = ImportBatch::query()->findOrFail($this->batchId);
            $batch->update(['status' => ImportBatch::STATUS_PROCESSING]);
            $school = School::query()->findOrFail($batch->school_id);
            $actor = User::query()->findOrFail($batch->user_id);
            $tenant = app(TenantContext::class)->get() ?? Tenant::query()->findOrFail($batch->tenant_id);
            if ($batch->target === 'workspace_records') {
                abort_unless($permissions->allowsAnyScopeForAction($actor, 'Record '.$batch->module.' / create'), 403, 'The actor no longer has permission to import records into this module.');
            }
            $rows = $imports->mapRows($batch->rows ?? [], $batch->mapping ?? []);
            $created = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                try {
                    $validation = $imports->validateRows($batch->target, [$row], $school->getKey());
                    if ($validation['errors'] !== []) {
                        foreach ($validation['errors'] as $error) {
                            $errors[] = [...$error, 'row' => $index + 2];
                        }
                    } else {
                        $validated = $validation['valid_rows'][0] ?? [];
                        if ($batch->target === 'students') {
                            $candidate = new Student($validated + ['school_id' => $school->getKey()]);
                            abort_unless($permissions->allowsResourceForAction($actor, StudentManagementController::class.'::import / students create', $candidate, 'branch'), 403, 'Import contains a branch outside your permitted scope.');
                            $subscriptions->assertWithinLimit($tenant, 'students', $tenant->schools()->withCount('students')->get()->sum('students_count'));
                            $students->create($school, $validated, $actor);
                        } else {
                            $school->workspaceRecords()->create([
                                ...$validated,
                                'module' => $batch->module,
                                'screen' => $batch->screen,
                                'status' => $validated['status'] ?? 'draft',
                                'created_by' => $actor->getKey(),
                            ]);
                        }
                        $created++;
                    }
                } catch (Throwable $exception) {
                    $errors[] = [
                        'row' => $index + 2,
                        'field' => 'row',
                        'message' => $exception->getMessage(),
                    ];
                }

                $this->updateBackgroundProgress($index + 1, count($rows), 'Processed '.($index + 1).' of '.count($rows).' rows.');
            }

            $batch->update([
                'status' => ImportBatch::STATUS_COMPLETED,
                'validation_errors' => $errors,
                'valid_rows' => $created,
            ]);
            if ($batch->storage_path) {
                Storage::disk('local')->delete($batch->storage_path);
            }
            $audit->recordByIdentifiers(
                $actor->getKey(),
                $batch->target === 'students' ? 'students.imported' : 'workspace.records.imported',
                $batch->target === 'students' ? Student::class : WorkspaceRecord::class,
                null,
                ['batch_id' => $batch->getKey(), 'created' => $created, 'errors' => count($errors)],
                $school->getKey(),
                $school->tenant_id,
            );
            $this->completeBackgroundTask(
                ['batch_id' => $batch->getKey(), 'created' => $created, 'errors' => $errors],
                $errors === [] ? 'Import completed successfully.' : 'Import completed with row errors.',
            );
        });
    }

    public function failed(?Throwable $exception): void
    {
        ImportBatch::withoutGlobalScopes()->whereKey($this->batchId)->update([
            'status' => ImportBatch::STATUS_FAILED,
            'validation_errors' => [[
                'row' => 0,
                'field' => 'batch',
                'message' => $exception?->getMessage() ?? 'The import could not be completed.',
            ]],
        ]);
        app(BackgroundTaskService::class)->fail($this->backgroundTaskId, $exception ?? 'The import could not be completed.');
    }
}
