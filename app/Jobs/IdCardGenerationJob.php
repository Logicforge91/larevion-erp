<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\IdCardService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IdCardGenerationJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public ?string $backgroundTaskId = null;

    public function __construct(
        public readonly int $schoolId,
        public readonly array $studentIds,
        public readonly int $actorId,
        ?string $backgroundTaskId = null,
        ?int $tenantId = null,
    ) {
        $this->backgroundTaskId = $backgroundTaskId;
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('pdf');
    }

    public function uniqueId(): string
    {
        return 'id-cards:'.($this->tenantId ?? 'unknown').':'.md5(implode(',', $this->studentIds));
    }

    public function handle(IdCardService $idCards): void
    {
        $this->runInTenantContext(function () use ($idCards): void {
            $this->startBackgroundTask('Generating ID-card PDF.');
            $school = School::query()->findOrFail($this->schoolId);
            $students = Student::query()->whereIn('id', $this->studentIds)->get();
            $actor = User::query()->findOrFail($this->actorId);
            $path = $idCards->generate($school, $students, $actor);
            $this->completeBackgroundTask(['file_path' => $path, 'file_name' => 'student-id-cards.pdf'], 'ID-card PDF is ready.');
        });
    }
}
