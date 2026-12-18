<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Jobs\Concerns\UsesTenantContext;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditActivityService;
use App\Services\PermissionService;
use App\Services\StudentService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportStudentsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask, UsesTenantContext;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public ?string $backgroundTaskId = null;

    /** @param list<array<string, string|null>> $rows */
    public function __construct(
        public readonly int $schoolId,
        public readonly array $rows,
        public readonly int $actorId,
        ?string $backgroundTaskId = null,
        ?int $tenantId = null,
    ) {
        $this->backgroundTaskId = $backgroundTaskId;
        $this->tenantId = $tenantId ?? app(TenantContext::class)->id();
        $this->onQueue('imports');
    }

    public function uniqueId(): string
    {
        return 'students-import:'.($this->tenantId ?? 'platform').':'.($this->backgroundTaskId ?? md5(serialize($this->rows)));
    }

    public function handle(StudentService $students, PermissionService $permissions, SubscriptionService $subscriptions, AuditActivityService $audit): void
    {
        $this->runInTenantContext(function () use ($students, $permissions, $subscriptions, $audit): void {
            $this->startBackgroundTask('Validating student rows.');
            $school = School::query()->findOrFail($this->schoolId);
            $actor = User::query()->findOrFail($this->actorId);
            $tenant = app(TenantContext::class)->get() ?? Tenant::query()->findOrFail($school->tenant_id);
            $errors = [];
            $created = 0;

            foreach ($this->rows as $index => $item) {
                try {
                    $validated = validator($item, [
                        'first_name' => ['required', 'string', 'max:100'],
                        'last_name' => ['required', 'string', 'max:100'],
                        'date_of_birth' => ['nullable', 'date', 'before:today'],
                        'gender' => ['nullable', 'string', 'max:30'],
                        'blood_group' => ['nullable', 'string', 'max:10'],
                        'admission_date' => ['nullable', 'date'],
                        'class_name' => ['required', 'string', 'max:80'],
                        'section' => ['nullable', 'string', 'max:30'],
                        'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
                        'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
                        'guardian_name' => ['nullable', 'string', 'max:150'],
                        'guardian_phone' => ['nullable', 'string', 'max:40'],
                        'guardian_email' => ['nullable', 'email', 'max:150'],
                    ])->validate();
                    $candidate = new Student($validated + ['school_id' => $school->id]);
                    abort_unless($permissions->allowsResourceForAction($actor, self::class.'::handle / students create', $candidate, 'branch'), 403, 'Import contains a branch outside your permitted scope.');
                    $subscriptions->assertWithinLimit($tenant, 'students', $tenant->schools()->withCount('students')->get()->sum('students_count'));
                    $students->create($school, $validated, $actor);
                    $created++;
                } catch (Throwable $exception) {
                    $errors[] = [
                        'row' => $index + 2,
                        'message' => $exception instanceof ValidationException ? $exception->getMessage() : $exception->getMessage(),
                    ];
                }

                $this->updateBackgroundProgress($index + 1, count($this->rows), 'Imported '.($index + 1).' of '.count($this->rows).' rows.');
            }

            $audit->recordByIdentifiers($actor->getKey(), 'students.imported', Student::class, null, ['created' => $created, 'errors' => count($errors)], $school->getKey(), $school->tenant_id);
            $this->completeBackgroundTask(['created' => $created, 'errors' => $errors], $errors === [] ? 'Student import completed.' : 'Student import completed with row errors.');
        });
    }
}
