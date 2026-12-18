<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class TablePreferenceService
{
    private const MAX_SAVED_VIEWS = 20;

    /**
     * @var array<string, array{filters: list<string>, columns: list<string>}>
     */
    private const TABLES = [
        'schools-directory' => [
            'filters' => ['search', 'status', 'branch', 'plan', 'sort', 'direction', 'per_page'],
            'columns' => ['name', 'branch', 'students', 'plan', 'status', 'updated'],
        ],
    ];

    /**
     * @return array<string, array{key: string, name: string, state: array<string, mixed>, updated_at: string|null}>
     */
    public function savedViews(User $user, string $table): array
    {
        $this->tableDefinition($table);
        $savedViews = data_get($user->preferences ?? [], "tables.{$table}.saved_views", []);

        if (! is_array($savedViews)) {
            return [];
        }

        return collect($savedViews)
            ->filter(fn (mixed $view): bool => is_array($view) && isset($view['name'], $view['state']))
            ->map(fn (array $view, string $key): array => [
                'key' => $key,
                'name' => (string) $view['name'],
                'state' => is_array($view['state']) ? $this->normalizeState($table, $view['state']) : [],
                'updated_at' => isset($view['updated_at']) ? (string) $view['updated_at'] : null,
            ])
            ->all();
    }

    /**
     * @return list<string>
     */
    public function columns(User $user, string $table): array
    {
        $definition = $this->tableDefinition($table);
        $columns = data_get($user->preferences ?? [], "tables.{$table}.columns", $definition['columns']);

        if (! is_array($columns)) {
            return $definition['columns'];
        }

        $columns = array_values(array_intersect($columns, $definition['columns']));

        return $columns === [] ? $definition['columns'] : $columns;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  list<string>|null  $columns
     */
    public function save(User $user, string $table, string $name, array $state, ?array $columns = null): void
    {
        $definition = $this->tableDefinition($table);
        $key = Str::slug($name);
        $key = $key !== '' ? $key : 'saved-view';
        $savedViews = data_get($user->preferences ?? [], "tables.{$table}.saved_views", []);
        $savedViews = is_array($savedViews) ? $savedViews : [];
        $savedViews[$key] = [
            'name' => trim($name),
            'state' => $this->normalizeState($table, $state),
            'updated_at' => now()->toIso8601String(),
        ];

        if ($columns !== null) {
            $savedViews[$key]['state']['columns'] = $this->normalizeColumns($columns, $definition['columns']);
        }

        $savedViews = array_slice($savedViews, -self::MAX_SAVED_VIEWS, null, true);
        $preferences = $user->preferences ?? [];
        $preferences['tables'][$table]['saved_views'] = $savedViews;

        if ($columns !== null) {
            $preferences['tables'][$table]['columns'] = $this->normalizeColumns($columns, $definition['columns']);
        }

        $user->forceFill(['preferences' => $preferences])->save();
    }

    public function forget(User $user, string $table, string $key): void
    {
        $this->tableDefinition($table);
        $preferences = $user->preferences ?? [];
        $savedViews = data_get($preferences, "tables.{$table}.saved_views", []);

        if (! is_array($savedViews)) {
            return;
        }

        unset($savedViews[$key]);
        $preferences['tables'][$table]['saved_views'] = $savedViews;
        $user->forceFill(['preferences' => $preferences])->save();
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function normalizeState(string $table, array $state): array
    {
        $definition = $this->tableDefinition($table);
        $normalized = [];

        foreach ($definition['filters'] as $filter) {
            $value = $state[$filter] ?? null;
            if (is_scalar($value) && (string) $value !== '') {
                $normalized[$filter] = (string) $value;
            }
        }

        if (isset($state['columns']) && is_array($state['columns'])) {
            $normalized['columns'] = $this->normalizeColumns($state['columns'], $definition['columns']);
        }

        return $normalized;
    }

    /**
     * @param  list<mixed>  $columns
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private function normalizeColumns(array $columns, array $allowed): array
    {
        $normalized = array_values(array_intersect(array_map('strval', $columns), $allowed));

        return $normalized === [] ? $allowed : $normalized;
    }

    /**
     * @return array{filters: list<string>, columns: list<string>}
     */
    private function tableDefinition(string $table): array
    {
        abort_unless(isset(self::TABLES[$table]), 404, 'Unknown table preference set.');

        return self::TABLES[$table];
    }
}
