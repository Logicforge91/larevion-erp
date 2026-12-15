<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\IdCardService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class IdCardGenerationJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(
        public readonly int $schoolId,
        public readonly array $studentIds,
        public readonly int $actorId,
        ?int $tenantId = null,
    ) {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
    }

    public function uniqueId(): string
    {
        return 'id-cards:'.($this->tenantId ?? 'unknown').':'.md5(implode(',', $this->studentIds));
    }

    public function handle(IdCardService $idCards): void
    {
        $this->runInTenantContext(function () use ($idCards): void {
            $school = School::query()->findOrFail($this->schoolId);
            $students = Student::query()->whereIn('id', $this->studentIds)->get();
            $actor = User::query()->findOrFail($this->actorId);
            $idCards->generate($school, $students, $actor);
        });
    }

    public function failed(Throwable $exception): void
    {
        // Log the failure; ID card regeneration can be triggered manually.
    }
}
