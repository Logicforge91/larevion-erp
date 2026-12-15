<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Tenant-aware cache facade.
 *
 * Every key produced here is prefixed with the active tenant scope so a
 * cached payload can never leak across tenants sharing one Redis
 * database. Platform-wide data (menus, site copy, the platform school
 * list) uses the `platform` scope; per-user data uses an explicit
 * `user:{id}` scope via {@see keyForScope()}.
 *
 * Invalidation strategies (in order of preference):
 *
 *  1. Version counters — {@see bumpVersion()} increments a per-group
 *     counter embedded in every key of that group. Old keys are abandoned
 *     and expire by TTL, so invalidation is O(1) on every cache store
 *     (Redis, database, array) without relying on cache tags/scans.
 *  2. Tenant-wide flush — {@see flushTenant()} bumps a scope-wide
 *     version included in *all* of that scope's keys.
 *  3. Explicit forget — {@see forget()} for entries whose exact key is
 *     known (small, enumerable key spaces such as site-content fields).
 *  4. Short TTLs as the backstop for writers that bypass this service.
 *
 * Authentication secrets (MFA/OTP challenges) deliberately do NOT use
 * this service: their keys are globally-unique user/token hashes with a
 * short TTL and forget-on-use semantics, and a version bump must never
 * invalidate an in-flight login challenge.
 */
final class TenantCache
{
    /** @var array<string, int> in-process memo of version counters, keyed by "{scope}|{group}" */
    private array $versionMemo = [];

    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Fully-qualified cache key for the current (or given) tenant scope.
     *
     * @param  array<int, scalar|null>  $parts
     */
    public function key(string $segment, array $parts = [], ?int $tenantId = null): string
    {
        return $this->keyForScope($this->scope($tenantId), $segment, $parts);
    }

    /**
     * Fully-qualified cache key for an explicit scope string such as
     * `platform`, `tenant:{id}` or `user:{id}`. Both version components
     * are scoped to this exact string, so platform/user entries never
     * move when an unrelated tenant is resolved.
     *
     * @param  array<int, scalar|null>  $parts
     */
    public function keyForScope(string $scope, string $segment, array $parts = []): string
    {
        $scope = self::sanitizeScope($scope);

        $key = $scope.':v'.$this->versionForScope($scope, '__tenant__')
            .':'.self::sanitizeSegment($segment)
            .':v'.$this->versionForScope($scope, $segment);

        foreach ($parts as $part) {
            $key .= ':'.self::sanitizePart($part);
        }

        return $key;
    }

    /**
     * Scope identifier for a tenant: `tenant:{id}` when a tenant is
     * resolved, otherwise the shared `platform` scope.
     */
    public function scope(?int $tenantId = null): string
    {
        $tenantId ??= $this->tenantContext->id();

        return $tenantId !== null && $tenantId > 0 ? 'tenant:'.$tenantId : 'platform';
    }

    /**
     * Read-through cache for the current (or given) tenant scope.
     *
     * @param  array<int, scalar|null>  $parts
     */
    public function remember(string $segment, mixed $ttl, Closure $callback, array $parts = [], ?int $tenantId = null): mixed
    {
        return $this->repository()->remember($this->key($segment, $parts, $tenantId), $ttl, $callback);
    }

    /**
     * Read-through cache for an explicit scope (see {@see keyForScope()}).
     *
     * @param  array<int, scalar|null>  $parts
     */
    public function rememberForScope(string $scope, string $segment, mixed $ttl, Closure $callback, array $parts = []): mixed
    {
        return $this->repository()->remember($this->keyForScope($scope, $segment, $parts), $ttl, $callback);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository()->get($key, $default);
    }

    public function put(string $key, mixed $value, mixed $ttl = null): bool
    {
        return $this->repository()->put($key, $value, $ttl);
    }

    public function has(string $key): bool
    {
        return $this->repository()->has($key);
    }

    /**
     * Forget one entry addressed by segment + parts, e.g. a single
     * site-content field. Preferred over version bumps when the key
     * space is small and enumerable.
     *
     * @param  array<int, scalar|null>  $parts
     */
    public function forget(string $segment, array $parts = [], ?int $tenantId = null): bool
    {
        return $this->forgetKey($this->key($segment, $parts, $tenantId));
    }

    public function forgetForScope(string $scope, string $segment, array $parts = []): bool
    {
        return $this->forgetKey($this->keyForScope($scope, $segment, $parts));
    }

    public function forgetKey(string $key): bool
    {
        return $this->repository()->forget($key);
    }

    /**
     * Current version of a cache group (segment) in the given tenant
     * scope. Versions start at 1 and only ever increase.
     */
    public function version(string $group, ?int $tenantId = null): int
    {
        return $this->versionForScope($this->scope($tenantId), $group);
    }

    public function versionForScope(string $scope, string $group): int
    {
        $scope = self::sanitizeScope($scope);
        $memoKey = $scope.'|'.self::sanitizeSegment($group);
        if (isset($this->versionMemo[$memoKey])) {
            return $this->versionMemo[$memoKey];
        }

        $version = (int) $this->repository()->get($this->versionKey($scope, $group), 1);

        return $this->versionMemo[$memoKey] = max(1, $version);
    }

    /**
     * Invalidate every entry of a group by advancing its version
     * counter. Abandoned entries expire by their original TTL.
     */
    public function bumpVersion(string $group, ?int $tenantId = null): int
    {
        return $this->bumpVersionForScope($this->scope($tenantId), $group);
    }

    public function bumpVersionForScope(string $scope, string $group): int
    {
        $scope = self::sanitizeScope($scope);
        $key = $this->versionKey($scope, $group);
        $repository = $this->repository();

        // Atomic increment where the store supports it; fall back to a
        // read-modify-write for stores without INCR semantics.
        $next = $repository->increment($key);
        if ($next === false || $next === null) {
            $next = (int) $repository->get($key, 1) + 1;
            $repository->forever($key, $next);
        }
        $next = (int) $next;
        if ($next < 2) {
            // INCR on a missing key yields 1; a bump must always move
            // past the implicit starting version of 1.
            $next = 2;
            $repository->forever($key, $next);
        }

        unset($this->versionMemo[$scope.'|'.self::sanitizeSegment($group)]);

        return $next;
    }

    /**
     * Invalidate *every* cached entry belonging to a tenant (or the
     * platform scope when no tenant is given) in O(1).
     */
    public function flushTenant(?int $tenantId = null): void
    {
        $this->bumpVersionForScope($this->scope($tenantId), '__tenant__');
    }

    public function flushScope(string $scope): void
    {
        $this->bumpVersionForScope($scope, '__tenant__');
    }

    private function versionKey(string $scope, string $group): string
    {
        return $scope.':version:'.self::sanitizeSegment($group);
    }

    private function repository(): CacheRepository
    {
        return Cache::store();
    }

    private static function sanitizeScope(string $scope): string
    {
        if (trim($scope) === '') {
            throw new InvalidArgumentException('Cache scope must not be empty.');
        }

        return preg_replace('/[^A-Za-z0-9:_-]/', '-', trim($scope)) ?? $scope;
    }

    private static function sanitizeSegment(string $segment): string
    {
        $segment = trim($segment);
        if ($segment === '') {
            throw new InvalidArgumentException('Cache segment must not be empty.');
        }

        return preg_replace('/[^A-Za-z0-9._-]/', '-', $segment) ?? $segment;
    }

    private static function sanitizePart(string|int|float|bool|null $part): string
    {
        if ($part === null || $part === '') {
            return '_';
        }

        return preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $part) ?? '_';
    }
}
