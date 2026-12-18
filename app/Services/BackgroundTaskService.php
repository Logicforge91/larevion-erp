<?php

namespace App\Services;

use App\Models\BackgroundTask;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Throwable;

class BackgroundTaskService
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /** @param array<string, mixed> $result */
    public function create(string $type, ?User $user = null, ?int $tenantId = null, ?int $schoolId = null, ?int $total = null, array $result = []): BackgroundTask
    {
        $tenantId ??= $this->tenantContext->id();

        return BackgroundTask::withoutGlobalScopes()->create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'school_id' => $schoolId,
            'user_id' => $user?->getKey(),
            'type' => $type,
            'status' => BackgroundTask::STATUS_QUEUED,
            'progress' => 0,
            'total' => $total,
            'processed' => 0,
            'result' => $result === [] ? null : $result,
        ]);
    }

    public function start(BackgroundTask|string $task, ?string $message = null): void
    {
        $this->update($task, ['status' => BackgroundTask::STATUS_RUNNING, 'message' => $message, 'started_at' => now()]);
    }

    public function progress(BackgroundTask|string $task, int $processed, ?int $total = null, ?string $message = null): void
    {
        $record = $this->record($task);
        $total ??= $record->total;
        $progress = $total && $total > 0 ? min(99, (int) floor(($processed / $total) * 100)) : $record->progress;

        $this->update($record, [
            'status' => BackgroundTask::STATUS_RUNNING,
            'progress' => max(0, $progress),
            'total' => $total,
            'processed' => max(0, $processed),
            'message' => $message,
            'started_at' => $record->started_at ?? now(),
        ]);
    }

    /** @param array<string, mixed> $result */
    public function complete(BackgroundTask|string $task, array $result = [], ?string $message = null): void
    {
        $record = $this->record($task);
        $resolvedResult = $result === [] ? ($record->result ?? []) : $result;
        $this->update($record, [
            'status' => BackgroundTask::STATUS_COMPLETED,
            'progress' => 100,
            'processed' => $record->total ?? $record->processed,
            'message' => $message ?? 'Completed successfully.',
            'result' => $resolvedResult,
            'file_path' => $resolvedResult['file_path'] ?? $record->file_path,
            'file_name' => $resolvedResult['file_name'] ?? $record->file_name,
            'finished_at' => now(),
        ]);
    }

    public function fail(BackgroundTask|string $task, Throwable|string $error): void
    {
        $message = $error instanceof Throwable ? $error->getMessage() : $error;
        $this->update($task, [
            'status' => BackgroundTask::STATUS_FAILED,
            'message' => 'The background operation failed.',
            'error' => Str::limit($message, 5000),
            'failed_at' => now(),
            'finished_at' => now(),
        ]);
    }

    public function forUser(string $id, User $user, ?int $tenantId = null): BackgroundTask
    {
        return $this->queryForTenant($tenantId)->whereKey($id)->where('user_id', $user->getKey())->firstOrFail();
    }

    /** @return Builder<BackgroundTask> */
    public function queryForTenant(?int $tenantId = null): Builder
    {
        $tenantId ??= $this->tenantContext->id();

        return BackgroundTask::withoutGlobalScopes()->where(function (Builder $query) use ($tenantId): void {
            if ($tenantId === null) {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $tenantId);
            }
        });
    }

    private function record(BackgroundTask|string $task): BackgroundTask
    {
        return $task instanceof BackgroundTask ? $task : BackgroundTask::withoutGlobalScopes()->whereKey($task)->firstOrFail();
    }

    /** @param array<string, mixed> $attributes */
    private function update(BackgroundTask|string $task, array $attributes): void
    {
        $this->record($task)->forceFill($attributes)->save();
    }
}
