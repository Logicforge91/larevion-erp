<?php

namespace App\Jobs;

use App\Models\Lesson;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessCourseMedia implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $lessonId) {}

    public function handle(): void
    {
        $lesson = Lesson::query()->withoutGlobalScopes()->find($this->lessonId);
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
    }

    public function uniqueId(): string
    {
        return 'course-media:'.$this->lessonId;
    }

    public function failed(?Throwable $exception): void
    {
        Lesson::query()->withoutGlobalScopes()->whereKey($this->lessonId)->update(['media_processing_status' => 'failed', 'metadata' => ['media_error' => $exception?->getMessage() ?? 'Media processing failed.']]);
    }
}
