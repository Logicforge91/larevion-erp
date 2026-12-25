<?php

namespace App\Services;

use App\Models\PerformanceMetric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PerformanceTelemetryService
{
    public function record(Request $request, ?Response $response, float $durationMs, bool $failed): void
    {
        if (! config('performance.enabled', true)) {
            return;
        }

        $queryCount = (int) $request->attributes->get('db_query_count', 0);
        $dbTimeMs = (float) $request->attributes->get('db_query_time_ms', 0.0);
        $duplicateQueryCount = $this->duplicateQueryCount($request->attributes->get('db_query_signatures', []));
        $requestThreshold = (int) config('performance.request_threshold_ms', config('database.slow_query_ms', 500));
        $status = $response?->getStatusCode() ?? 500;
        $isSlow = $durationMs >= $requestThreshold || $dbTimeMs >= (int) config('database.slow_query_ms', 500);
        $isError = $failed || $status >= 500;
        $route = $request->route()?->getName() ?: $request->route()?->uri();

        if ($isSlow) {
            Log::warning('performance.slow_request', [
                'request_id' => $request->attributes->get('request_id'),
                'route' => $route,
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'status' => $status,
                'duration_ms' => round($durationMs, 2),
                'db_time_ms' => round($dbTimeMs, 2),
                'db_query_count' => $queryCount,
                'duplicate_query_count' => $duplicateQueryCount,
            ]);
        }

        if (! $this->shouldSample()) {
            return;
        }

        try {
            PerformanceMetric::query()->create([
                'occurred_at' => now(),
                'environment' => (string) app()->environment(),
                'route' => $route,
                'method' => $request->method(),
                'status' => $status,
                'duration_ms' => round($durationMs, 2),
                'db_time_ms' => round($dbTimeMs, 2),
                'db_query_count' => $queryCount,
                'duplicate_query_count' => $duplicateQueryCount,
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'request_id' => $request->attributes->get('request_id'),
                'query_signatures' => $this->duplicateQuerySignatures($request->attributes->get('db_query_signatures', [])),
                'slow_queries' => $request->attributes->get('slow_queries', []),
                'is_slow' => $isSlow,
                'is_error' => $isError,
            ]);
        } catch (Throwable $exception) {
            Log::warning('performance.metric_store_failed', [
                'message' => $exception->getMessage(),
                'route' => $route,
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function dashboard(int $hours): array
    {
        $hours = max(1, min($hours, 168));
        $query = PerformanceMetric::query()->where('occurred_at', '>=', now()->subHours($hours));
        $samples = (clone $query)
            ->select([
                'occurred_at', 'route', 'duration_ms', 'db_time_ms', 'db_query_count',
                'duplicate_query_count', 'query_signatures', 'is_slow', 'is_error',
                'slow_queries',
            ])
            ->orderBy('occurred_at')
            ->limit(max(1, (int) config('performance.dashboard_max_samples', 100000)))
            ->get();

        $timeline = [];
        $routes = [];
        $duplicateQueries = [];
        $slowQueries = [];

        foreach ($samples as $sample) {
            $bucket = $sample->occurred_at?->format('Y-m-d H:00') ?? 'unknown';
            $timeline[$bucket] ??= ['bucket' => $bucket, 'requests' => 0, 'slow_requests' => 0, 'duration_ms' => 0.0];
            $timeline[$bucket]['requests']++;
            $timeline[$bucket]['slow_requests'] += $sample->is_slow ? 1 : 0;
            $timeline[$bucket]['duration_ms'] += (float) $sample->duration_ms;

            $route = $sample->route ?: '(unnamed route)';
            $routes[$route] ??= ['route' => $route, 'requests' => 0, 'slow_requests' => 0, 'errors' => 0, 'duration_ms' => 0.0];
            $routes[$route]['requests']++;
            $routes[$route]['slow_requests'] += $sample->is_slow ? 1 : 0;
            $routes[$route]['errors'] += $sample->is_error ? 1 : 0;
            $routes[$route]['duration_ms'] += (float) $sample->duration_ms;

            foreach ($sample->query_signatures ?? [] as $fingerprint) {
                if (! is_array($fingerprint) || empty($fingerprint['signature'])) {
                    continue;
                }

                $signature = (string) $fingerprint['signature'];
                $duplicateQueries[$signature] = ($duplicateQueries[$signature] ?? 0) + (int) ($fingerprint['count'] ?? 0);
            }

            foreach ($sample->slow_queries ?? [] as $slowQuery) {
                if (! is_array($slowQuery) || empty($slowQuery['signature'])) {
                    continue;
                }

                $signature = (string) $slowQuery['signature'];
                $slowQueries[$signature] ??= ['signature' => $signature, 'count' => 0, 'duration_ms' => 0.0];
                $slowQueries[$signature]['count']++;
                $slowQueries[$signature]['duration_ms'] += (float) ($slowQuery['duration_ms'] ?? 0);
            }
        }

        $timeline = collect($timeline)->map(function (array $point): array {
            $point['average_duration_ms'] = $point['requests'] > 0
                ? round($point['duration_ms'] / $point['requests'], 2)
                : 0.0;
            unset($point['duration_ms']);

            return $point;
        })->values()->all();

        $routeRows = collect($routes)->map(function (array $route): array {
            $route['average_duration_ms'] = $route['requests'] > 0
                ? round($route['duration_ms'] / $route['requests'], 2)
                : 0.0;
            unset($route['duration_ms']);

            return $route;
        })->sortByDesc(fn (array $route): array => [$route['slow_requests'], $route['average_duration_ms']])->take(15)->values()->all();

        $duplicateRows = collect($duplicateQueries)
            ->map(fn (int $count, string $signature): array => ['signature' => $signature, 'count' => $count])
            ->sortByDesc('count')
            ->take(15)
            ->values()
            ->all();
        $slowQueryRows = collect($slowQueries)
            ->map(function (array $query): array {
                $query['average_duration_ms'] = $query['count'] > 0
                    ? round($query['duration_ms'] / $query['count'], 2)
                    : 0.0;
                unset($query['duration_ms']);

                return $query;
            })
            ->sortByDesc('average_duration_ms')
            ->take(15)
            ->values()
            ->all();

        return [
            'hours' => $hours,
            'summary' => $this->summarizeQuery($query),
            'timeline' => $timeline,
            'routes' => $routeRows,
            'duplicate_queries' => $duplicateRows,
            'slow_queries' => $slowQueryRows,
        ];
    }

    /** @return array<string, float|int> */
    public function summary(int $minutes): array
    {
        $query = PerformanceMetric::query()->where('occurred_at', '>=', now()->subMinutes(max(1, $minutes)));

        return $this->summarizeQuery($query);
    }

    /** @return array<string, float|int> */
    private function summarizeQuery(Builder $query): array
    {
        $total = (clone $query)->count();
        $p95Position = max(0, (int) ceil($total * 0.95) - 1);
        $p95 = $total > 0
            ? (float) ((clone $query)->orderBy('duration_ms')->skip($p95Position)->value('duration_ms') ?? 0)
            : 0.0;
        $slowRequests = (clone $query)->where('is_slow', true)->count();
        $errorRequests = (clone $query)->where('is_error', true)->count();

        return [
            'requests' => $total,
            'slow_requests' => $slowRequests,
            'error_requests' => $errorRequests,
            'slow_rate_percent' => $total > 0 ? round(($slowRequests / $total) * 100, 2) : 0.0,
            'error_rate_percent' => $total > 0 ? round(($errorRequests / $total) * 100, 2) : 0.0,
            'average_duration_ms' => round((float) ((clone $query)->avg('duration_ms') ?? 0), 2),
            'p95_duration_ms' => round($p95, 2),
            'max_duration_ms' => round((float) ((clone $query)->max('duration_ms') ?? 0), 2),
            'average_db_time_ms' => round((float) ((clone $query)->avg('db_time_ms') ?? 0), 2),
            'duplicate_queries' => (int) ((clone $query)->sum('duplicate_query_count') ?? 0),
        ];
    }

    /** @return array{summary: array<string, float|int>, alerts: list<string>} */
    public function report(int $minutes): array
    {
        $summary = $this->summary($minutes);
        $alerts = [];

        if (! config('performance.alerts.enabled', true) || $summary['requests'] === 0) {
            return ['summary' => $summary, 'alerts' => $alerts];
        }

        if ($summary['slow_requests'] >= (int) config('performance.alerts.slow_requests', 10)) {
            $alerts[] = "{$summary['slow_requests']} slow requests recorded in the last {$minutes} minutes.";
        }

        if ($summary['error_rate_percent'] >= (float) config('performance.alerts.error_rate_percent', 5)) {
            $alerts[] = "Error rate reached {$summary['error_rate_percent']}% in the last {$minutes} minutes.";
        }

        if ($summary['duplicate_queries'] >= (int) config('performance.alerts.duplicate_queries', 25)) {
            $alerts[] = "{$summary['duplicate_queries']} duplicate query executions recorded in the last {$minutes} minutes.";
        }

        if ($alerts !== []) {
            Log::critical('performance.alert', ['window_minutes' => $minutes, 'alerts' => $alerts, 'summary' => $summary]);
        }

        return ['summary' => $summary, 'alerts' => $alerts];
    }

    public function prune(int $days): int
    {
        return PerformanceMetric::query()
            ->where('occurred_at', '<', now()->subDays(max(1, $days)))
            ->delete();
    }

    private function shouldSample(): bool
    {
        $rate = max(0.0, min(1.0, (float) config('performance.sample_rate', 1.0)));

        return $rate >= 1 || ($rate > 0 && random_int(1, 1000000) <= (int) round($rate * 1000000));
    }

    private function duplicateQueryCount(mixed $signatures): int
    {
        if (! is_array($signatures)) {
            return 0;
        }

        return collect($signatures)->sum(fn (mixed $count): int => max(0, (int) $count - 1));
    }

    /** @return list<array{signature: string, count: int}> */
    private function duplicateQuerySignatures(mixed $signatures): array
    {
        if (! is_array($signatures)) {
            return [];
        }

        return collect($signatures)
            ->filter(fn (mixed $count): bool => (int) $count > 1)
            ->map(fn (mixed $count, mixed $signature): array => [
                'signature' => substr((string) $signature, 0, 500),
                'count' => (int) $count,
            ])
            ->sortByDesc('count')
            ->take(10)
            ->values()
            ->all();
    }
}
