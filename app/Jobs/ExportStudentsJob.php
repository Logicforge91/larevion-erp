<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExportStudentsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param list<int>|null $branchIds */
    /** @param list<int>|null $resourceIds */
    /** @param list<int>|null $classIds */
    public function __construct(
        public readonly int $schoolId,
        public readonly ?array $branchIds,
        public readonly ?array $resourceIds,
        public readonly ?array $classIds,
        public readonly int $actorId,
        public readonly string $backgroundTaskId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('exports');
    }

    public function uniqueId(): string
    {
        return 'students-export:'.($this->tenantId ?? 'unknown').':'.$this->backgroundTaskId;
    }

    public function handle(TenantService $tenantFiles): void
    {
        $this->runInTenantContext(function () use ($tenantFiles): void {
            $this->startBackgroundTask('Preparing student export.');
            $school = School::query()->findOrFail($this->schoolId);
            $query = $school->students()->orderBy('id');
            if ($this->branchIds !== null) {
                $query->whereIn('branch_id', $this->branchIds);
            }
            if ($this->resourceIds !== null) {
                $query->whereIn('id', $this->resourceIds);
            }
            if ($this->classIds !== null) {
                $query->whereIn('class_name', $school->academicClasses()->whereIn('id', $this->classIds)->pluck('name'));
            }

            $total = $query->count();
            $path = $tenantFiles->storagePathForSchool($school, 'exports/students-'.$this->backgroundTaskId.'.csv');
            $disk = Storage::disk('local');
            $disk->makeDirectory(dirname($path));
            $stream = fopen($disk->path($path), 'wb');
            if ($stream === false) {
                throw new \RuntimeException('The student export file could not be opened.');
            }
            fputcsv($stream, ['admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status']);

            $processed = 0;
            $query->chunkById(500, function ($students) use ($stream, $total, &$processed): void {
                foreach ($students as $student) {
                    fputcsv($stream, [$student->admission_number, $student->first_name, $student->last_name, $student->date_of_birth?->toDateString(), $student->gender, $student->class_name, $student->section, $student->roll_number, $student->status]);
                    $processed++;
                }
                $this->updateBackgroundProgress($processed, $total, 'Exported '.$processed.' of '.$total.' students.');
            });
            fclose($stream);

            $this->completeBackgroundTask(['file_path' => $path, 'file_name' => 'students-'.$school->id.'-'.now()->format('Ymd').'.csv'], 'Student export is ready.');
        });
    }
}
