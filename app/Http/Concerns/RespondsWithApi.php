<?php

namespace App\Http\Concerns;

use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

/**
 * Shared API controller helpers: envelope responses, clamped pagination
 * and allow-listed filtering/sorting/search. Opt-in per controller;
 * endpoints that do not use it are still normalized by the api
 * middleware (NormalizeApiResponse).
 */
trait RespondsWithApi
{
    protected function success(mixed $data = null, ?string $message = null, int $status = 200, array $meta = []): JsonResponse
    {
        return ApiResponse::success($data, $message, $status, $meta);
    }

    protected function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return ApiResponse::created($data, $message);
    }

    protected function successMessage(string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::message($message, $status);
    }

    /**
     * Paginated list: items under `data`, pagination facts under `meta`.
     * Honours ?fields=id,name sparse fieldsets when $transform is null.
     */
    protected function paginatedResponse(LengthAwarePaginator $paginator, ?callable $transform = null): JsonResponse
    {
        $fields = $this->requestedFields(request());

        if ($fields !== []) {
            $inner = $transform;
            $transform = function (mixed $item) use ($fields, $inner): mixed {
                $value = $inner === null ? $item : $inner($item);
                $array = is_array($value) ? $value : (method_exists($value, 'toArray') ? $value->toArray() : (array) $value);

                return ApiResponse::onlyFields($array, $fields);
            };
        }

        return ApiResponse::paginated($paginator, $transform);
    }

    /**
     * Filter + sort + paginate a query in one call.
     *
     * @param  array{exact?: list<string>, boolean?: list<string>, search?: list<string>, sortable?: list<string>, default_sort?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    protected function paginatedQuery(EloquentBuilder|QueryBuilder|Relation $query, Request $request, array $filters = [], ?callable $transform = null, ?int $perPage = null): JsonResponse
    {
        $query = $this->applyApiFilters($query, $request, $filters);

        return $this->paginatedResponse($query->paginate($perPage ?? $this->apiPerPage($request)), $transform);
    }

    /**
     * Clamped per-page value: never below 1, never above the configured
     * cap, so ?per_page=0/-1/99999 cannot error or dump a whole table.
     */
    protected function apiPerPage(Request $request, ?int $default = null, ?int $max = null, int $min = 1): int
    {
        $default ??= (int) Config::get('api.pagination.default_per_page', 25);
        $max ??= (int) Config::get('api.pagination.max_per_page', 100);
        $min = max(1, min($min, $max));

        return max($min, min($max, $request->integer('per_page', $default)));
    }

    protected function lookupPerPage(Request $request, ?int $default = null, ?int $max = null): int
    {
        $default ??= (int) Config::get('api.pagination.lookup_default_per_page', 100);
        $max ??= (int) Config::get('api.pagination.lookup_max_per_page', 500);

        return $this->apiPerPage($request, $default, $max);
    }

    /**
     * Apply allow-listed exact filters, boolean filters, a `search` term,
     * date_from/date_to range and `sort` (-column = descending) to a query.
     * Anything not listed in $filters is ignored, so clients cannot sort
     * or filter on arbitrary columns.
     *
     * @param  array{exact?: list<string>, boolean?: list<string>, search?: list<string>, sortable?: list<string>, default_sort?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    protected function applyApiFilters(EloquentBuilder|QueryBuilder|Relation $query, Request $request, array $filters = []): EloquentBuilder|QueryBuilder|Relation
    {
        foreach ($filters['exact'] ?? [] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, $request->input($column)));
        }

        foreach ($filters['boolean'] ?? [] as $column) {
            $query->when($request->filled($column), fn ($q) => $q->where($column, filter_var($request->input($column), FILTER_VALIDATE_BOOLEAN)));
        }

        $searchColumns = $filters['search'] ?? [];
        if ($searchColumns !== [] && $request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(function ($q) use ($searchColumns, $term): void {
                foreach ($searchColumns as $column) {
                    $q->orWhere($column, 'like', $term);
                }
            });
        }

        if (! empty($filters['date_from']) && $request->filled('date_from')) {
            $query->where($filters['date_from'], '>=', $request->date('date_from'));
        }

        if (! empty($filters['date_to']) && $request->filled('date_to')) {
            $query->where($filters['date_to'], '<=', $request->date('date_to'));
        }

        $sortable = $filters['sortable'] ?? [];
        $sort = $request->input('sort') ?? $filters['default_sort'] ?? null;
        if (is_string($sort) && $sort !== '' && $sortable !== []) {
            $descending = str_starts_with($sort, '-');
            $column = ltrim($sort, '-');
            if (in_array($column, $sortable, true)) {
                if (! $descending && $request->filled('direction')) {
                    $descending = strtolower((string) $request->input('direction')) === 'desc';
                }
                $query->orderBy($column, $descending ? 'desc' : 'asc');
            }
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    protected function requestedFields(Request $request): array
    {
        return ApiResponse::requestedFields($request->query('fields'));
    }
}
