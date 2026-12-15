<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * API version negotiation for the /api/v1 surface.
 *
 * Clients may pin a major version via an Accept header such as
 * "application/vnd.edunexa.v1+json" or an X-Api-Version header.
 * Unsupported majors are rejected with a 406 envelope; every response
 * advertises the supported version in X-Api-Version so clients can
 * detect drift before a future v2 ships.
 */
class EnsureSupportedApiVersion
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = (int) Config::get('api.version', 1);
        $requested = $this->requestedVersion($request);

        if ($requested !== null && $requested !== $supported) {
            return response()->json([
                'success' => false,
                'message' => "Unsupported API version {$requested}. Supported version is {$supported}.",
                'data' => null,
            ], 406, ['X-Api-Version' => (string) $supported]);
        }

        $response = $next($request);
        $response->headers->set('X-Api-Version', (string) $supported);

        return $response;
    }

    private function requestedVersion(Request $request): ?int
    {
        $header = (string) $request->headers->get('X-Api-Version', '');
        if ($header !== '' && ctype_digit(trim($header))) {
            return (int) $header;
        }

        $accept = (string) $request->headers->get('Accept', '');
        if (preg_match('#application/vnd\.[a-z0-9_.-]+\.v(\d+)\+json#i', $accept, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
