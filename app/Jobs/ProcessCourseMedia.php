<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\Lesson;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessCourseMedia implements ShouldBeUnique, ShouldQueue
{
    use Queueable, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 180;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $lessonId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $lesson = Lesson::query()->find($this->lessonId);
            if (! $lesson || ! $lesson->media_path) {
                return;
            }
            if (! Storage::disk('local')->exists($lesson->media_path)) {
                $lesson->update(['media_processing_status' => 'failed', 'metadata' => ['media_error' => 'Stored media is missing.']]);

                return;
            }
            $lesson->update([
                'media_processing_status' => 'ready',
                'metadata' => array_merge($lesson->metadata ?? [], ['media_mime_type' => Storage::disk('local')->mimeType($lesson->media_path)]),
            ]);
        });
    }

    public function uniqueId(): string
    {
        return 'course-media:'.($this->tenantId ?? 'unknown').':'.$this->lessonId;
    }

    public function failed(?Throwable $exception): void
    {
        $this->runInTenantContext(function () use ($exception): void {
            Lesson::query()->whereKey($this->lessonId)->update(['media_processing_status' => 'failed', 'metadata' => ['media_error' => $exception?->getMessage() ?? 'Media processing failed.']]);
        });
    }
}
