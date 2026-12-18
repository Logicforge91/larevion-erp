<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\BackgroundTask;
use App\Services\BackgroundTaskService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackgroundTaskController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly BackgroundTaskService $tasks) {}

    public function index(Request $request, TenantContext $context): JsonResponse
    {
        $paginator = $this->tasks->queryForTenant($context->id())
            ->where('user_id', $request->user()->getKey())
            ->latest()
            ->paginate($this->apiPerPage($request));

        return $this->paginatedResponse($paginator, fn (BackgroundTask $task): array => $this->taskData($task));
    }

    public function show(Request $request, string $task, TenantContext $context): JsonResponse
    {
        return $this->success($this->taskData($this->tasks->forUser($task, $request->user(), $context->id())));
    }

    public function download(Request $request, string $task, TenantContext $context): StreamedResponse
    {
        $record = $this->tasks->forUser($task, $request->user(), $context->id());
        abort_unless($record->status === BackgroundTask::STATUS_COMPLETED && filled($record->file_path), 409, 'The background file is not ready.');
        abort_unless(Storage::disk('local')->exists($record->file_path), 404, 'The background file is no longer available.');

        return Storage::disk('local')->download($record->file_path, $record->file_name ?: basename($record->file_path));
    }

    /** @return array<string, mixed> */
    private function taskData(BackgroundTask $task): array
    {
        return [
            'id' => $task->getKey(),
            'type' => $task->type,
            'status' => $task->status,
            'progress' => (int) $task->progress,
            'processed' => (int) $task->processed,
            'total' => $task->total,
            'message' => $task->message,
            'error' => $task->error,
            'result' => $task->result,
            'status_url' => route('api.v1.background-tasks.show', ['task' => $task->getKey()]),
            'download_url' => $task->file_path && $task->status === BackgroundTask::STATUS_COMPLETED
                ? route('api.v1.background-tasks.download', ['task' => $task->getKey()])
                : null,
            'started_at' => $task->started_at,
            'finished_at' => $task->finished_at,
            'failed_at' => $task->failed_at,
        ];
    }
}
