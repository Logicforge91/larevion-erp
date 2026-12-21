<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalizes every successful JSON API response to one envelope:
 * {success: true, data: ..., message/meta when present}. Legacy
 * controllers returning bare ['data' => ...], bare paginators, resource
 * collections or message-only payloads all pass through unchanged apart
 * from the additive `success` flag (and list wrapping when there is no
 * `data` key at all), so existing clients keep working.
 *
 * Also honours ?fields=id,name sparse fieldsets and answers conditional
 * GETs with 304 when the client revalidates with If-None-Match.
 */
class NormalizeApiResponse
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse || $response->getStatusCode() >= 400) {
            return $response;
        }

        $payload = $response->getData(true);
        if (! is_array($payload)) {
            return $response;
        }

        if (! array_key_exists('success', $payload)) {
            $payload = array_is_list($payload)
                ? ['success' => true, 'data' => $payload]
                : ['success' => true] + $payload;
        }

        $payload = self::normalizePagination($payload);

        $fields = ApiResponse::requestedFields($request->query('fields'));
        if ($fields !== [] && array_key_exists('data', $payload)) {
            $payload['data'] = self::projectFields($payload['data'], $fields);
        }

        $response->setData($payload);

        return $this->handleConditionalGet($request, $response);
    }

    private static function projectFields(mixed $data, array $fields): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        if (array_is_list($data)) {
            return array_map(
                fn (mixed $item): mixed => is_array($item) ? ApiResponse::onlyFields($item, $fields) : $item,
                $data,
            );
        }

        // A wrapped paginator ({data: [...], current_page: ...}) is left
        // alone here; its inner list is projected when ?fields is used
        // via the trait. Strip only plain single-record payloads.
        if (array_key_exists('current_page', $data) && array_key_exists('data', $data)) {
            return $data;
        }

        return ApiResponse::onlyFields($data, $fields);
    }

    /**
     * Move top-level Laravel paginator keys under `meta` so every
     * paginated response shares one envelope shape:
     * {success, data, meta: {current_page, per_page, ...}}
     */
    private static function normalizePagination(array $payload): array
    {
        if (array_key_exists('meta', $payload)) {
            return $payload;
        }

        $paginationKeys = [
            'current_page', 'per_page', 'from', 'to', 'total', 'last_page',
            'first_page_url', 'last_page_url', 'next_page_url', 'prev_page_url', 'path',
        ];

        $meta = [];
        foreach ($paginationKeys as $key) {
            if (array_key_exists($key, $payload)) {
                $meta[$key] = $payload[$key];
                unset($payload[$key]);
            }
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return $payload;
    }

    private function handleConditionalGet(Request $request, JsonResponse $response): Response
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return $response;
        }

        $content = (string) $response->getContent();
        if ($content === '') {
            return $response;
        }

        $etag = '"'.hash('sha256', $content).'"';
        $response->headers->set('ETag', $etag);

        if (! $response->headers->hasCacheControlDirective('private')) {
            $response->headers->addCacheControlDirective('private', true);
            $response->headers->addCacheControlDirective('must-revalidate', true);
        }

        $ifNoneMatch = (string) $request->headers->get('If-None-Match', '');
        if ($ifNoneMatch === '') {
            return $response;
        }

        $candidates = array_map(
            static fn (string $value): string => trim(str_replace('W/', '', trim($value))),
            explode(',', $ifNoneMatch),
        );

        if (in_array($etag, $candidates, true) || in_array('*', $candidates, true)) {
            return response()->make('', 304, [
                'ETag' => $etag,
                'Cache-Control' => $response->headers->get('Cache-Control', 'private, must-revalidate'),
                'Vary' => 'Authorization, Cookie',
            ]);
        }

        return $response;
    }
}
