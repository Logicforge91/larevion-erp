<?php

namespace App\Jobs;

use App\Models\AssignmentAttachment;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessAssignmentAttachment implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $attachmentId) {}

    public function uniqueId(): string
    {
        return 'assignment-attachment:'.$this->attachmentId;
    }

    public function handle(): void
    {
        $attachment = AssignmentAttachment::query()->withoutGlobalScopes()->find($this->attachmentId);
        if (! $attachment) {
            return;
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            $attachment->update(['processing_status' => 'failed', 'metadata' => ['error' => 'Stored file is missing.']]);

            return;
        }

        $attachment->update([
            'processing_status' => 'ready',
            'metadata' => ['verified_mime_type' => Storage::disk($attachment->disk)->mimeType($attachment->path)],
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        AssignmentAttachment::query()->withoutGlobalScopes()->whereKey($this->attachmentId)->update([
            'processing_status' => 'failed',
            'metadata' => ['error' => $exception?->getMessage() ?? 'Attachment processing failed.'],
        ]);
    }
}
