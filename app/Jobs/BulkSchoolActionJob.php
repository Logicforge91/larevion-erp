<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Services\AuditActivityService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;

class BulkSchoolActionJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param list<int> $ids */
    public function __construct(public readonly string $action, public readonly array $ids, public readonly int $actorId, public readonly string $backgroundTaskId)
    {
        $this->onQueue('bulk');
    }

    public function uniqueId(): string
    {
        return 'schools-bulk:'.$this->backgroundTaskId;
    }

    public function handle(AuditActivityService $audit): void
    {
        $this->startBackgroundTask('Applying school bulk action.');
        $schools = School::withoutGlobalScope(TenantScope::class)->whereIn('id', $this->ids)->get();
        $processed = 0;
        foreach ($schools as $school) {
            if ($this->action === 'delete') {
                $deleteBlockReason = $this->schoolDeletionBlockReason($school);
                if ($deleteBlockReason !== null) {
                    throw ValidationException::withMessages(['schools' => $school->name.': '.$deleteBlockReason]);
                }
                $audit->recordByIdentifiers($this->actorId, 'platform.school.deleted', School::class, $school->getKey(), ['bulk' => true], null, $school->tenant_id);
                $school->delete();
            } else {
                $school->update(['status' => $this->action === 'archive' ? 'inactive' : 'active']);
                $audit->recordByIdentifiers($this->actorId, 'platform.school.status_changed', School::class, $school->getKey(), ['status' => $school->status, 'bulk' => true], null, $school->tenant_id);
            }
            $processed++;
            $this->updateBackgroundProgress($processed, $schools->count(), 'Updated '.$processed.' of '.$schools->count().' schools.');
        }
        $this->completeBackgroundTask(['count' => $processed], $processed.' school(s) updated.');
    }

    private function schoolDeletionBlockReason(School $school): ?string
    {
        if ($school->tenant_id) {
            return 'This school has a provisioned workspace. Set its status to inactive or suspended instead.';
        }

        if ($school->students()->withoutGlobalScope(TenantScope::class)->exists()) {
            return 'This school has students. Archive or deactivate it instead.';
        }

        if ($school->users()->withoutGlobalScope(TenantScope::class)->exists()) {
            return 'This school has users. Archive or deactivate it instead.';
        }

        return null;
    }
}
