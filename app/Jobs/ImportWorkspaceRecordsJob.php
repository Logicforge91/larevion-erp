<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Models\WorkspaceRecord;
use App\Services\AuditActivityService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ImportWorkspaceRecordsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param list<string> $headers */
    public function __construct(
        public readonly int $schoolId,
        public readonly string $module,
        public readonly string $screen,
        public readonly string $path,
        public readonly array $headers,
        public readonly int $actorId,
        public readonly string $backgroundTaskId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('imports');
    }

    public function uniqueId(): string
    {
        return 'workspace-import:'.($this->tenantId ?? 'unknown').':'.$this->backgroundTaskId;
    }

    public function handle(AuditActivityService $audit): void
    {
        $this->runInTenantContext(function () use ($audit): void {
            $this->startBackgroundTask('Importing workspace records.');
            $school = School::query()->findOrFail($this->schoolId);
            $stream = Storage::disk('local')->readStream($this->path);
            if (! is_resource($stream)) {
                throw new \RuntimeException('The stored import file could not be read.');
            }
            fgetcsv($stream);
            $created = 0;
            $processed = 0;
            $errors = [];
            while (($values = fgetcsv($stream)) !== false) {
                if (count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                $processed++;
                try {
                    $row = array_combine($this->headers, array_pad($values, count($this->headers), null));
                    $validated = validator(is_array($row) ? $row : [], [
                        'name' => ['required', 'string', 'max:180'],
                        'detail' => ['nullable', 'string', 'max:255'],
                        'owner' => ['nullable', 'string', 'max:180'],
                        'effective_date' => ['nullable', 'date'],
                        'status' => ['nullable', Rule::in(WorkspaceRecord::STATUSES)],
                        'notes' => ['nullable', 'string', 'max:5000'],
                    ])->validate();
                    $school->workspaceRecords()->create([...$validated, 'module' => $this->module, 'screen' => $this->screen, 'status' => $validated['status'] ?? 'draft', 'created_by' => $this->actorId]);
                    $created++;
                } catch (\Throwable $exception) {
                    $errors[] = ['row' => $processed + 1, 'message' => $exception->getMessage()];
                }
                $this->updateBackgroundProgress($processed, null, 'Imported '.$processed.' workspace records.');
            }
            fclose($stream);
            Storage::disk('local')->delete($this->path);
            $audit->recordByIdentifiers($this->actorId, 'workspace.records.imported', WorkspaceRecord::class, null, ['module' => $this->module, 'screen' => $this->screen, 'count' => $created, 'errors' => count($errors)], $school->getKey(), $school->tenant_id);
            $this->completeBackgroundTask(['created' => $created, 'errors' => $errors], 'Workspace record import completed.');
        });
    }
}
