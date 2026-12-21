<?php

namespace App\Services;

use App\Models\SiteContent;
use App\Support\TenantCache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Resolves public-facing site copy.
 *
 * Defaults live in config/site-content.php; active rows in the
 * site_contents table override them so platform administrators can edit
 * public pages and feature detail pages from Super Admin → Settings without
 * a code deploy.
 * Every lookup degrades gracefully to the config default when the
 * database (or the table) is unavailable.
 */
class SiteContentService
{
    /**
     * TenantCache group for platform site copy. Platform scope by design:
     * public pages are shared across every tenant.
     */
    private const CACHE_GROUP = 'site-content';

    private const CACHE_MINUTES = 5;

    public function __construct(
        private readonly ConfigurationService $config,
        private readonly TenantCache $tenantCache,
    ) {}

    /**
     * Flattened config defaults keyed by storage key, e.g.
     * 'pages.features.title' => 'Everything your school needs'.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $flat = [];

        foreach ((array) $this->config->siteContentPages() as $page => $fields) {
            foreach ((array) $fields as $field => $value) {
                $flat["pages.{$page}.{$field}"] = $value;
            }
        }

        foreach (['home', 'platform_owner'] as $section) {
            foreach ((array) $this->config->siteContentSection($section) as $field => $value) {
                $flat["{$section}.{$field}"] = $value;
            }
        }

        foreach ((array) $this->config->siteContentSection('features') as $slug => $fields) {
            foreach ((array) $fields as $field => $value) {
                $flat["features.{$slug}.{$field}"] = $value;
            }
        }

        return $flat;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        try {
            return $this->tenantCache->rememberForScope('platform', self::CACHE_GROUP, now()->addMinutes(self::CACHE_MINUTES), function () use ($key, $default) {
                if (! Schema::hasTable('site_contents')) {
                    return $default;
                }

                $row = SiteContent::query()->where('key', $key)->where('is_active', true)->first();

                return $row !== null ? $row->value : $default;
            }, [$key]);
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * One website-page payload (label/title/summary/cards + optional
     * primary call-to-action) with database overrides applied.
     *
     * @return array{label: string, title: string, summary: string, cards: array, primaryUrl?: string, primaryLabel?: string}
     */
    public function page(string $key): array
    {
        $defaults = (array) $this->config->siteContentSection("pages.{$key}");

        $page = [
            'label' => $this->get("pages.{$key}.label", $defaults['label'] ?? $key),
            'title' => $this->get("pages.{$key}.title", $defaults['title'] ?? ''),
            'summary' => $this->get("pages.{$key}.summary", $defaults['summary'] ?? ''),
            'cards' => $this->get("pages.{$key}.cards", $defaults['cards'] ?? []),
        ];

        if (isset($defaults['primary_url'])) {
            $page['primaryUrl'] = $this->get("pages.{$key}.primary_url", $defaults['primary_url']);
            $page['primaryLabel'] = $this->get("pages.{$key}.primary_label", $defaults['primary_label'] ?? 'Get started');
        }

        return $page;
    }

    /**
     * All feature detail pages with their effective database-backed values.
     *
     * @return array<string, array<string, mixed>>
     */
    public function features(): array
    {
        $features = [];

        foreach ($this->featureSlugs() as $slug) {
            $features[$slug] = $this->feature($slug);
        }

        return $features;
    }

    /**
     * One feature detail payload with active site-content overrides applied.
     * Stored feature keys are included so a configured feature can gain new
     * display fields without requiring a code change.
     *
     * @return array<string, mixed>
     */
    public function feature(string $slug): array
    {
        $prefix = "features.{$slug}.";
        $defaults = (array) $this->config->siteContentSection("features.{$slug}");
        $stored = $this->storedValues();
        $fields = array_keys($defaults);

        foreach (array_keys($stored) as $key) {
            if (str_starts_with($key, $prefix)) {
                $fields[] = substr($key, strlen($prefix));
            }
        }

        $feature = [];

        foreach (array_unique($fields) as $field) {
            $feature[$field] = $this->get($prefix.$field, $defaults[$field] ?? null);
        }

        return $feature;
    }

    /**
     * Feature slugs declared by the application content catalog. Active
     * site-content rows override these definitions but cannot expose a
     * partially configured route that the feature view cannot render.
     *
     * @return list<string>
     */
    public function featureSlugs(): array
    {
        return array_keys((array) $this->config->siteContentSection('features'));
    }

    /**
     * A whole config section (home, platform_owner) with overrides applied.
     *
     * @return array<string, mixed>
     */
    public function section(string $section): array
    {
        $values = [];

        foreach ((array) $this->config->siteContentSection($section) as $field => $default) {
            $values[$field] = $this->get("{$section}.{$field}", $default);
        }

        return $values;
    }

    /**
     * Every editable field with its current effective value rendered for
     * the Super Admin settings form (JSON values as pretty JSON text).
     *
     * @return list<array{key: string, label: string, value: string, is_json: bool}>
     */
    public function editableFields(): array
    {
        $stored = $this->storedValues();
        $fields = [];

        foreach ($this->defaults() as $key => $default) {
            $value = array_key_exists($key, $stored) ? $stored[$key] : $default;
            $isJson = is_array($value);

            $fields[] = [
                'key' => $key,
                'label' => ucwords(str_replace(['.', '_', '-'], ' ', $key)),
                'value' => $isJson
                    ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                    : (string) $value,
                'is_json' => $isJson,
            ];
        }

        return $fields;
    }

    /**
     * Persist already-decoded values (strings stay strings, JSON fields
     * arrive as arrays) and bust the read cache for each key.
     *
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            SiteContent::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'is_active' => true],
            );
            $this->tenantCache->forgetForScope('platform', self::CACHE_GROUP, [$key]);
        }

        // Belt and braces: a group bump also drops any key written
        // outside setMany() since the last explicit forget above.
        $this->tenantCache->bumpVersionForScope('platform', self::CACHE_GROUP);
    }

    /**
     * @return array<string, mixed>
     */
    private function storedValues(): array
    {
        try {
            if (! Schema::hasTable('site_contents')) {
                return [];
            }

            return SiteContent::query()->where('is_active', true)->pluck('value', 'key')->all();
        } catch (Throwable) {
            return [];
        }
    }
}
