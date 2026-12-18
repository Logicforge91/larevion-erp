<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Services\Platform\SchoolDirectoryService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExportSchoolsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param array<string, mixed> $filters */
    public function __construct(public readonly array $filters, public readonly string $backgroundTaskId, public readonly int $actorId)
    {
        $this->onQueue('exports');
    }

    public function uniqueId(): string
    {
        return 'schools-export:'.$this->backgroundTaskId;
    }

    public function handle(SchoolDirectoryService $directory): void
    {
        $this->startBackgroundTask('Preparing school directory export.');
        $query = $directory->query($this->filters);
        $total = (clone $query)->count('schools.id');
        $path = 'background-tasks/platform/schools-'.$this->backgroundTaskId.'.csv';
        $disk = Storage::disk('local');
        $disk->makeDirectory('background-tasks/platform');
        $stream = fopen($disk->path($path), 'wb');
        if ($stream === false) {
            throw new \RuntimeException('The school export file could not be opened.');
        }
        fputcsv($stream, ['School', 'Branch', 'Students', 'Plan', 'Status', 'Last updated']);
        $processed = 0;
        $query->chunk(500, function ($schools) use ($directory, $stream, $total, &$processed): void {
            foreach ($schools as $school) {
                $row = $directory->present($school);
                fputcsv($stream, [$row['name'], $row['branch'], $row['students'], $row['plan'], $row['status'], $row['updated']]);
                $processed++;
            }
            $this->updateBackgroundProgress($processed, $total, 'Exported '.$processed.' of '.$total.' schools.');
        });
        fclose($stream);
        $this->completeBackgroundTask(['file_path' => $path, 'file_name' => 'schools-'.now()->format('Y-m-d-His').'.csv'], 'School export is ready.');
    }
}
