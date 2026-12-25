<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RecordPerformanceTelemetry
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('db_query_count', 0);
        $request->attributes->set('db_query_time_ms', 0.0);
        $request->attributes->set('db_query_signatures', []);
        $startedAt = hrtime(true);

        $response = $next($request);
        $requestDuration = (hrtime(true) - $startedAt) / 1_000_000;
        $queryCount = (int) $request->attributes->get('db_query_count', 0);
        $queryTime = (float) $request->attributes->get('db_query_time_ms', 0.0);
        $querySignatures = $request->attributes->get('db_query_signatures', []);
        $duplicateQueryCount = collect($querySignatures)
            ->sum(fn (int $count): int => max(0, $count - 1));
        $slowRequestThreshold = (int) config('database.slow_query_ms', 500);

        $response->headers->set('X-DB-Query-Count', (string) $queryCount);
        $response->headers->set('X-DB-Query-Time-ms', (string) round($queryTime, 2));
        $response->headers->set('X-DB-Duplicate-Query-Count', (string) $duplicateQueryCount);
        $response->headers->set('Server-Timing', 'db;dur='.round($queryTime, 2));

        if ($queryTime >= $slowRequestThreshold || $requestDuration >= $slowRequestThreshold) {
            Log::warning('performance.slow_request', [
                'request_id' => $request->attributes->get('request_id'),
                'route' => $request->route()?->getName(),
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'status' => $response->getStatusCode(),
                'duration_ms' => round($requestDuration, 2),
                'db_time_ms' => round($queryTime, 2),
                'db_query_count' => $queryCount,
                'duplicate_query_count' => $duplicateQueryCount,
            ]);
        }

        return $response;
    }
}
