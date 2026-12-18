<?php

namespace App\Services\Platform;

use App\Models\Branch;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolDirectoryService
{
    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'active' => 'Active',
        'pending' => 'Pending',
        'inactive' => 'Inactive',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'suspended' => 'Suspended',
    ];

    /**
     * @var list<string>
     */
    private const SORTS = ['name', 'students', 'plan', 'status', 'updated'];

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /**
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        $filters = $this->filters($request);
        $schools = $this->query($filters)
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (School $school): array => $this->present($school));

        return [
            'schools' => $schools,
            'filters' => $filters,
            'statusLabels' => self::STATUS_LABELS,
            'branchOptions' => Branch::withoutGlobalScope(TenantScope::class)->orderBy('name')->pluck('name')->unique()->values()->all(),
            'planOptions' => Subscription::withoutGlobalScope(TenantScope::class)
                ->with('plan:id,name')
                ->get()
                ->pluck('plan.name')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $latestPlan = Subscription::withoutGlobalScope(TenantScope::class)
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->whereColumn('subscriptions.school_id', 'schools.id')
            ->select('subscription_plans.name')
            ->latest('subscriptions.id')
            ->limit(1);

        $query = School::withoutGlobalScope(TenantScope::class)
            ->select('schools.*')
            ->addSelect(['directory_plan_name' => $latestPlan])
            ->with([
                'branches' => fn ($relation) => $relation
                    ->withoutGlobalScope(TenantScope::class)
                    ->select(['id', 'school_id', 'name']),
            ])
            ->withCount([
                'students' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'users' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            ])
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('schools.status', $status))
            ->when($filters['branch'] ?? null, fn (Builder $builder, string $branch): Builder => $builder->whereHas('branches', fn ($relation) => $relation
                ->withoutGlobalScope(TenantScope::class)
                ->where('name', $branch)))
            ->when($filters['plan'] ?? null, function (Builder $builder, string $plan): Builder {
                if ($plan === '—') {
                    return $builder->whereDoesntHave('subscriptions', fn ($relation) => $relation->withoutGlobalScope(TenantScope::class));
                }

                return $builder->whereHas('subscriptions', fn ($relation) => $relation
                    ->withoutGlobalScope(TenantScope::class)
                    ->whereHas('plan', fn ($planQuery) => $planQuery->where('name', $plan)));
            })
            ->when($filters['search'] ?? null, function (Builder $builder, string $search): Builder {
                $pattern = '%'.$search.'%';

                return $builder->where(function (Builder $searchQuery) use ($pattern): void {
                    $searchQuery->whereLike('schools.name', $pattern)
                        ->orWhereLike('schools.email', $pattern)
                        ->orWhereLike('schools.slug', $pattern)
                        ->orWhereLike('schools.status', $pattern)
                        ->orWhereHas('branches', fn ($relation) => $relation
                            ->withoutGlobalScope(TenantScope::class)
                            ->whereLike('name', $pattern))
                        ->orWhereHas('subscriptions', fn ($relation) => $relation
                            ->withoutGlobalScope(TenantScope::class)
                            ->whereHas('plan', fn ($planQuery) => $planQuery->whereLike('name', $pattern)));
                });
            });

        $direction = $filters['direction'];
        $sort = $filters['sort'];

        return match ($sort) {
            'students' => $query->orderBy('students_count', $direction)->orderByDesc('schools.id'),
            'plan' => $query->orderBy('directory_plan_name', $direction)->orderByDesc('schools.id'),
            'status' => $query->orderBy('schools.status', $direction)->orderByDesc('schools.id'),
            'updated' => $query->orderBy('schools.updated_at', $direction)->orderByDesc('schools.id'),
            default => $query->orderBy('schools.name', $direction)->orderByDesc('schools.id'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(Request $request): array
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_LABELS))],
            'branch' => ['nullable', 'string', 'max:150'],
            'plan' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
        ]);

        return [
            'search' => trim((string) ($data['search'] ?? '')) ?: null,
            'status' => $data['status'] ?? null,
            'branch' => $data['branch'] ?? null,
            'plan' => $data['plan'] ?? null,
            'sort' => $data['sort'] ?? 'name',
            'direction' => $data['direction'] ?? 'asc',
            'per_page' => (int) ($data['per_page'] ?? 25),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function present(School $school): array
    {
        $deleteReason = $school->tenant_id
            ? 'This school has a provisioned workspace. Set its status to inactive or suspended instead.'
            : ((int) $school->students_count > 0
                ? 'This school has students. Archive or deactivate it instead.'
                : ((int) $school->users_count > 0
                    ? 'This school has users. Archive or deactivate it instead.'
                    : null));

        return [
            'delete_reason' => $deleteReason,
            'can_delete' => $deleteReason === null,
            'id' => $school->id,
            'name' => $school->name,
            'email' => $school->email,
            'phone' => $school->phone,
            'address' => $school->address,
            'branch' => $school->branches->pluck('name')->join(', ') ?: '—',
            'students' => number_format((int) $school->students_count),
            'plan' => $school->directory_plan_name ?: '—',
            'status' => $school->status ?: 'inactive',
            'updated' => $school->updated_at?->format('d M Y, H:i') ?: '—',
            'updated_timestamp' => $school->updated_at?->getTimestamp() ?? 0,
        ];
    }

    /**
     * @return list<int>
     */
    public function perPageOptions(): array
    {
        return self::PER_PAGE_OPTIONS;
    }
}
