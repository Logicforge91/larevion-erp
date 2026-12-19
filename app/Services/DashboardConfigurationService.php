<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;

class DashboardConfigurationService
{
    private const ADMIN_ROLES = ['super_admin', 'school_owner', 'school_admin', 'principal'];

    private const LAYOUTS = [
        'balanced' => 'Balanced',
        'compact' => 'Compact',
        'focus' => 'Focus',
    ];

    public function __construct(private readonly ?PermissionService $permissions = null) {}

    /**
     * Return the selectable dashboard components for a workspace.
     *
     * @return array{layouts: array<string, string>, kpis: list<array{id: string, label: string}>, charts: list<array{id: string, label: string}>, widgets: list<array{id: string, label: string}>}
     */
    public function catalog(string $workspaceKey): array
    {
        $kpis = $workspaceKey === 'platform'
            ? [
                ['id' => 'metric-schools', 'label' => 'Total schools'],
                ['id' => 'metric-vendors', 'label' => 'Active vendors'],
                ['id' => 'metric-subscriptions', 'label' => 'Subscriptions'],
                ['id' => 'metric-mrr', 'label' => 'Revenue'],
                ['id' => 'metric-approvals', 'label' => 'Pending approvals'],
                ['id' => 'metric-tickets', 'label' => 'Support tickets'],
            ]
            : [
                ['id' => 'metric-students', 'label' => 'Students'],
                ['id' => 'metric-staff', 'label' => 'Staff'],
                ['id' => 'metric-applications', 'label' => 'Applications'],
                ['id' => 'metric-collected', 'label' => 'Fees collected'],
                ['id' => 'metric-attendance', 'label' => 'Attendance'],
                ['id' => 'metric-assignments', 'label' => 'Assignments'],
                ['id' => 'metric-overdue', 'label' => 'Overdue invoices'],
                ['id' => 'metric-rate', 'label' => 'Collection rate'],
            ];

        return [
            'layouts' => self::LAYOUTS,
            'kpis' => $kpis,
            'charts' => [
                ['id' => 'primary-chart', 'label' => $workspaceKey === 'platform' ? 'Schools by status' : 'Attendance trend'],
            ],
            'widgets' => [
                ['id' => 'quick-actions', 'label' => 'Quick actions'],
                ['id' => 'recents', 'label' => 'Recently used'],
                ['id' => 'modules', 'label' => $workspaceKey === 'platform' ? 'Admin modules' : 'Module workspace'],
                ['id' => 'workspaces', 'label' => 'Workspace directory'],
                ['id' => 'operational', 'label' => 'Operational panel'],
                ['id' => 'activity', 'label' => 'Recent activity'],
            ],
        ];
    }

    /**
     * @return array{layout: string, kpis: list<string>, charts: list<string>, widgets: list<string>, filters: array<string, int|string|null>}
     */
    public function configuration(User $user, string $workspaceKey): array
    {
        $saved = data_get($user->preferences ?? [], 'dashboards.'.$workspaceKey, []);

        return $this->normalize(is_array($saved) ? $saved : [], $workspaceKey);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{layout: string, kpis: list<string>, charts: list<string>, widgets: list<string>, filters: array<string, int|string|null>}
     */
    public function normalize(array $data, string $workspaceKey): array
    {
        $catalog = $this->catalog($workspaceKey);
        $defaultKpis = array_column($catalog['kpis'], 'id');
        $defaultCharts = array_column($catalog['charts'], 'id');
        $defaultWidgets = array_column($catalog['widgets'], 'id');

        return [
            'layout' => array_key_exists('layout', $data) && array_key_exists((string) $data['layout'], self::LAYOUTS)
                ? (string) $data['layout']
                : 'balanced',
            'kpis' => $this->selected($data, 'kpis', $defaultKpis, $defaultKpis),
            'charts' => $this->selected($data, 'charts', $defaultCharts, $defaultCharts),
            'widgets' => $this->selected($data, 'widgets', $defaultWidgets, $defaultWidgets),
            'filters' => $this->normalizeFilters(Arr::wrap($data['filters'] ?? [])),
        ];
    }

    /**
     * Persist only the whitelisted dashboard settings in the existing user preferences JSON.
     *
     * @param  array<string, mixed>  $data
     * @return array{layout: string, kpis: list<string>, charts: list<string>, widgets: list<string>, filters: array<string, int|string|null>}
     */
    public function update(User $user, string $workspaceKey, array $data): array
    {
        abort_unless($this->canCustomize($user), 403, 'You are not allowed to customize this dashboard.');

        $configuration = $this->normalize($data, $workspaceKey);
        $preferences = $user->preferences ?? [];
        $preferences['dashboards'][$workspaceKey] = $configuration;
        $user->forceFill(['preferences' => $preferences])->save();

        return $configuration;
    }

    public function canCustomize(User $user): bool
    {
        if ($this->permissions === null) {
            return in_array($user->role, self::ADMIN_ROLES, true);
        }

        return collect(self::ADMIN_ROLES)->contains(fn (string $role): bool => $this->permissions->hasRoleForTenant($user, $role));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{date_from: string|null, date_to: string|null, school_id: int|null, branch_id: int|null, role: string|null}
     */
    public function normalizeFilters(array $filters): array
    {
        return [
            'date_from' => filled($filters['date_from'] ?? null) ? (string) $filters['date_from'] : null,
            'date_to' => filled($filters['date_to'] ?? null) ? (string) $filters['date_to'] : null,
            'school_id' => filled($filters['school_id'] ?? null) ? (int) $filters['school_id'] : null,
            'branch_id' => filled($filters['branch_id'] ?? null) ? (int) $filters['branch_id'] : null,
            'role' => filled($filters['role'] ?? null) ? (string) $filters['role'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $allowed
     * @param  list<string>  $default
     * @return list<string>
     */
    private function selected(array $data, string $key, array $allowed, array $default): array
    {
        if (! array_key_exists($key, $data)) {
            return $default;
        }

        return array_values(array_intersect(
            array_map('strval', is_array($data[$key]) ? $data[$key] : []),
            $allowed,
        ));
    }
}
