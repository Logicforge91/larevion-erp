<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/**
 * Single builder for the API success envelope.
 *
 * Shape: {success: true, message?: string, data: mixed, meta?: array}
 * Error responses (see HttpErrorResponse) mirror it with success: false
 * and data: null, so clients can rely on one shape for every response.
 * Keys are additive-only: `message` and `meta` appear only when set.
 */
class ApiResponse
{
    public static function success(mixed $data = null, ?string $message = null, int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json(self::envelope($data, $message, $meta), $status);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function message(string $message, int $status = 200): JsonResponse
    {
        return self::success(null, $message, $status);
    }

    public static function paginated(LengthAwarePaginator $paginator, ?callable $transform = null, ?string $message = null): JsonResponse
    {
        $items = $transform === null
            ? $paginator->items()
            : array_map($transform, $paginator->items());

        return self::success(array_values($items), $message, 200, self::paginationMeta($paginator));
    }

    /**
     * @return array{current_page: int, per_page: int, from: int, to: int, total: int, last_page: int}
     */
    public static function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }

    /**
     * Build the envelope array without wrapping it in a response.
     *
     * @return array<string, mixed>
     */
    public static function envelope(mixed $data = null, ?string $message = null, array $meta = []): array
    {
        $payload = ['success' => true];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        $payload['data'] = $data;

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return $payload;
    }

    /**
     * Sparse-fieldset projection: keep only $fields (plus `id` when present)
     * so clients can request ?fields=id,name instead of full records.
     *
     * @param  array<string, mixed>  $item
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function onlyFields(array $item, array $fields): array
    {
        if ($fields === []) {
            return $item;
        }

        $keep = array_unique([...$fields, 'id']);

        return Arr::only($item, $keep);
    }

    /**
     * @return list<string>
     */
    public static function requestedFields(mixed $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
