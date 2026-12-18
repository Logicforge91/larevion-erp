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

class BulkWorkspaceRecordsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param list<int> $ids */
    public function __construct(
        public readonly int $schoolId,
        public readonly string $module,
        public readonly string $screen,
        public readonly string $action,
        public readonly ?string $status,
        public readonly array $ids,
        public readonly int $actorId,
        public readonly string $backgroundTaskId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('bulk');
    }

    public function uniqueId(): string
    {
        return 'workspace-bulk:'.($this->tenantId ?? 'unknown').':'.$this->backgroundTaskId;
    }

    public function handle(AuditActivityService $audit): void
    {
        $this->runInTenantContext(function () use ($audit): void {
            $this->startBackgroundTask('Applying bulk action.');
            $school = School::query()->findOrFail($this->schoolId);
            $query = $school->workspaceRecords()->where('module', $this->module)->where('screen', $this->screen)->whereIn('id', $this->ids);
            $count = $query->count();
            if ($this->action === 'delete') {
                $query->delete();
            } else {
                $query->update(['status' => $this->status]);
            }
            $this->updateBackgroundProgress($count, $count, 'Updated '.$count.' records.');
            $audit->recordByIdentifiers($this->actorId, 'workspace.records.bulk_updated', WorkspaceRecord::class, null, ['module' => $this->module, 'screen' => $this->screen, 'action' => $this->action, 'count' => $count], $school->getKey(), $school->tenant_id);
            $this->completeBackgroundTask(['count' => $count], $count.' record(s) updated successfully.');
        });
    }
}
