<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class AuditActivityService
{
    /**
     * @var list<string>
     */
    private const MODULES = [
        'admissions', 'approvals', 'attendance', 'academics', 'communications', 'events', 'examinations',
        'finance', 'front-office', 'health', 'inventory', 'marketplace', 'notifications', 'payroll',
        'payments', 'roles', 'schools', 'students', 'subscriptions', 'support', 'system', 'teachers',
        'tenants', 'users', 'vendors',
    ];

    public function record(
        ?int $actorId,
        string $action,
        ?Model $entity = null,
        array $metadata = [],
        ?int $schoolId = null,
        ?int $tenantId = null,
        ?string $ipAddress = null,
    ): AuditLog {
        $resolvedSchoolId = $schoolId ?? $this->nullableInt($entity?->getAttribute('school_id'));

        return $this->recordByIdentifiers(
            $actorId,
            $action,
            $entity?->getMorphClass(),
            $entity?->getKey() === null ? null : (int) $entity->getKey(),
            $metadata,
            $resolvedSchoolId,
            $tenantId ?? $this->tenantIdFor($entity, $resolvedSchoolId),
            $ipAddress,
        );
    }

    public function recordByIdentifiers(
        ?int $actorId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = [],
        ?int $schoolId = null,
        ?int $tenantId = null,
        ?string $ipAddress = null,
    ): AuditLog {
        $tenantId ??= $schoolId === null
            ? null
            : $this->nullableInt(School::withoutGlobalScopes()->whereKey($schoolId)->value('tenant_id'));

        return AuditLog::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId,
            'school_id' => $schoolId,
            'user_id' => $actorId,
            'module' => $this->moduleForAction($action),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata,
            'ip_address' => $ipAddress,
        ]);
    }

    public function recordFromRequest(Request $request, string $action, ?Model $entity = null, array $metadata = []): AuditLog
    {
        return $this->record($request->user()?->getAuthIdentifier(), $action, $entity, $metadata, null, null, $request->ip());
    }

    /** @param array<string, mixed> $filters */
    public function query(array $filters = []): Builder
    {
        return AuditLog::withoutGlobalScopes()->with([
            'tenant:id,name',
            'school' => fn ($relation) => $relation->withoutGlobalScopes()->select(['id', 'name']),
            'user' => fn ($relation) => $relation->withoutGlobalScopes()->select(['id', 'name', 'email']),
        ])->when($filters['user_id'] ?? null, fn (Builder $query, mixed $userId): Builder => $query->where('user_id', $userId))
            ->when($filters['tenant_id'] ?? null, fn (Builder $query, mixed $tenantId): Builder => $query->where('tenant_id', $tenantId))
            ->when($filters['module'] ?? null, fn (Builder $query, mixed $module): Builder => $query->where('module', $module))
            ->when($filters['action'] ?? null, function (Builder $query, mixed $action): Builder {
                $pattern = '%'.$action.'%';

                return $query->where(function (Builder $searchQuery) use ($pattern): void {
                    $searchQuery->whereLike('action', $pattern)
                        ->orWhereLike('entity_type', $pattern)
                        ->orWhereLike('entity_id', $pattern)
                        ->orWhereLike('ip_address', $pattern)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->withoutGlobalScopes()->whereLike('name', $pattern)->orWhereLike('email', $pattern))
                        ->orWhereHas('school', fn ($schoolQuery) => $schoolQuery->withoutGlobalScopes()->whereLike('name', $pattern))
                        ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery->whereLike('name', $pattern));
                });
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, mixed $date): Builder => $query->where('created_at', '>=', CarbonImmutable::parse($date)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn (Builder $query, mixed $date): Builder => $query->where('created_at', '<=', CarbonImmutable::parse($date)->endOfDay()))
            ->latest();
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($perPage)->withQueryString();
    }

    /** @return list<string> */
    public function modules(): array
    {
        return self::MODULES;
    }

    public function moduleForAction(string $action): string
    {
        $parts = explode('.', Str::lower($action));
        $subject = $parts[0] ?? 'system';
        if ($subject === 'platform') {
            $subject = $parts[1] ?? 'system';
        }

        return match ($subject) {
            'admission', 'admissions', 'admission_application' => 'admissions',
            'approval', 'approvals' => 'approvals',
            'academic', 'academics' => 'academics',
            'attendance' => 'attendance',
            'communication', 'communications' => 'communications',
            'event', 'events' => 'events',
            'examination', 'examinations' => 'examinations',
            'fee_invoice', 'fee_discount', 'fee_adjustment', 'finance', 'scholarship' => 'finance',
            'front_office' => 'front-office',
            'health' => 'health',
            'inventory' => 'inventory',
            'payroll' => 'payroll',
            'fee_payment', 'payment', 'payments', 'refund', 'reconciliation' => 'payments',
            'role', 'roles' => 'roles',
            'school', 'school_document', 'branch' => 'schools',
            'subscription', 'subscriptions', 'subscription_invoice', 'subscription_plan', 'subscription_coupon', 'invoice', 'transaction' => 'subscriptions',
            'subscription_payment' => 'payments',
            'student' => 'students',
            'teacher' => 'teachers',
            'tenant', 'tenants' => 'tenants',
            'user', 'users' => 'users',
            'vendor' => 'vendors',
            'support_ticket' => 'support',
            'commission_rule', 'product_category' => 'marketplace',
            default => $this->fallbackModule($subject),
        };
    }

    private function tenantIdFor(?Model $entity, ?int $schoolId): ?int
    {
        $tenantId = $this->nullableInt($entity?->getAttribute('tenant_id'));
        if ($tenantId !== null) {
            return $tenantId;
        }
        if ($entity instanceof Tenant) {
            return $this->nullableInt($entity->getKey());
        }
        if ($schoolId === null) {
            return null;
        }

        return $this->nullableInt(School::withoutGlobalScopes()->whereKey($schoolId)->value('tenant_id'));
    }

    private function fallbackModule(string $subject): string
    {
        $module = Str::plural(str_replace('_', '-', $subject));

        return in_array($module, self::MODULES, true) ? $module : 'system';
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
