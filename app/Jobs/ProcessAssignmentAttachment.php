<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\AssignmentAttachment;
use App\Support\TenantContext;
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
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 180;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $attachmentId, ?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'assignment-attachment:'.($this->tenantId ?? 'unknown').':'.$this->attachmentId;
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $attachment = AssignmentAttachment::query()->find($this->attachmentId);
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
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->runInTenantContext(function () use ($exception): void {
            AssignmentAttachment::query()->whereKey($this->attachmentId)->update([
                'processing_status' => 'failed',
                'metadata' => ['error' => $exception?->getMessage() ?? 'Attachment processing failed.'],
            ]);
        });
    }
}
