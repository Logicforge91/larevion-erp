<?php

namespace App\Jobs;

use App\Jobs\Concerns\TracksBackgroundTask;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Services\AuditActivityService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ImportSchoolsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, TracksBackgroundTask;

    public int $tries = 3;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    /** @param list<array<string, string|null>> $rows */
    public function __construct(public readonly array $rows, public readonly int $actorId, public readonly string $backgroundTaskId)
    {
        $this->onQueue('imports');
    }

    public function uniqueId(): string
    {
        return 'schools-import:'.$this->backgroundTaskId;
    }

    public function handle(AuditActivityService $audit): void
    {
        $this->startBackgroundTask('Importing schools.');
        $created = 0;
        foreach ($this->rows as $index => $row) {
            $validator = validator($row, [
                'name' => ['required', 'string', 'max:180'],
                'slug' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:2000'],
                'phone' => ['nullable', 'string', 'max:40'],
                'email' => ['nullable', 'email', 'max:255'],
                'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['file' => array_map(fn (string $error): string => 'CSV row '.($index + 2).': '.$error, $validator->errors()->all())]);
            }
            $data = $validator->validated();
            School::withoutGlobalScope(TenantScope::class)->create([...$data, 'slug' => $this->schoolSlug($data['slug'] ?? $data['name']), 'status' => $data['status'] ?? 'active']);
            $created++;
            $this->updateBackgroundProgress($index + 1, count($this->rows), 'Imported '.($index + 1).' of '.count($this->rows).' schools.');
        }
        if ($created === 0) {
            throw ValidationException::withMessages(['file' => 'The CSV file has no school records to import.']);
        }
        $audit->recordByIdentifiers($this->actorId, 'platform.school.imported', School::class, null, ['count' => $created]);
        $this->completeBackgroundTask(['count' => $created], $created.' school(s) imported.');
    }

    private function schoolSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'school';
        $slug = $base;
        $suffix = 2;
        while (School::withoutGlobalScope(TenantScope::class)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
