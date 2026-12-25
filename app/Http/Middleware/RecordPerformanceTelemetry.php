<?php

namespace App\Http\Middleware;

use App\Services\PerformanceTelemetryService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordPerformanceTelemetry
{
    public function __construct(private readonly PerformanceTelemetryService $telemetry) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('db_query_count', 0);
        $request->attributes->set('db_query_time_ms', 0.0);
        $request->attributes->set('db_query_signatures', []);
        $request->attributes->set('slow_queries', []);
        $startedAt = hrtime(true);
        $response = null;
        $failed = false;

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $failed = true;

            throw $exception;
        } finally {
            $requestDuration = (hrtime(true) - $startedAt) / 1_000_000;
            $this->setPerformanceHeaders($request, $response);
            $this->telemetry->record($request, $response, $requestDuration, $failed);
        }

        return $response;
    }

    private function setPerformanceHeaders(Request $request, ?Response $response): void
    {
        if ($response === null) {
            return;
        }

        $queryTime = (float) $request->attributes->get('db_query_time_ms', 0.0);
        $queryCount = (int) $request->attributes->get('db_query_count', 0);
        $duplicateQueryCount = collect($request->attributes->get('db_query_signatures', []))
            ->sum(fn (mixed $count): int => max(0, (int) $count - 1));
        $response->headers->set('X-DB-Query-Count', (string) $queryCount);
        $response->headers->set('X-DB-Query-Time-ms', (string) round($queryTime, 2));
        $response->headers->set('X-DB-Duplicate-Query-Count', (string) $duplicateQueryCount);
        $response->headers->set('Server-Timing', 'db;dur='.round($queryTime, 2));
    }
}
