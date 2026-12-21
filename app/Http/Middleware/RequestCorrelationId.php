<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestCorrelationId
{
    /**
     * Add a safe correlation identifier to the request and response.
     *
     * A caller-provided identifier is accepted only when it contains a
     * conservative set of characters. This prevents response-header
     * injection while allowing distributed clients to preserve their trace
     * identifier across services.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $provided = trim((string) $request->headers->get('X-Request-ID', ''));

        return preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $provided) === 1
            ? $provided
            : (string) Str::uuid();
    }
}
