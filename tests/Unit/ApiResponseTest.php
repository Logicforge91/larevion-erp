<?php

namespace Tests\Unit;

use App\Http\Concerns\RespondsWithApi;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_envelope_has_consistent_shape(): void
    {
        $payload = ApiResponse::envelope(['id' => 1]);

        $this->assertSame(['success' => true, 'data' => ['id' => 1]], $payload);
    }

    public function test_envelope_includes_message_and_meta_only_when_set(): void
    {
        $payload = ApiResponse::envelope(null, 'Deleted.', ['total' => 0]);

        $this->assertSame('Deleted.', $payload['message']);
        $this->assertSame(['total' => 0], $payload['meta']);
        $this->assertNull($payload['data']);
    }

    public function test_created_uses_201_status(): void
    {
        $this->assertSame(201, ApiResponse::created(['id' => 1])->getStatusCode());
    }

    public function test_paginated_items_and_meta(): void
    {
        $paginator = new LengthAwarePaginator([['id' => 1], ['id' => 2]], 5, 2, 1);

        $payload = ApiResponse::paginated($paginator)->getData(true);

        $this->assertTrue($payload['success']);
        $this->assertSame([['id' => 1], ['id' => 2]], $payload['data']);
        $this->assertSame(5, $payload['meta']['total']);
        $this->assertSame(2, $payload['meta']['per_page']);
        $this->assertSame(3, $payload['meta']['last_page']);
    }

    public function test_only_fields_keeps_id_and_requested_keys(): void
    {
        $item = ApiResponse::onlyFields(['id' => 7, 'name' => 'Math', 'secret' => 'x'], ['name']);

        $this->assertSame(['id' => 7, 'name' => 'Math'], $item);
    }

    public function test_requested_fields_parsing(): void
    {
        $this->assertSame(['id', 'name'], ApiResponse::requestedFields('id, name'));
        $this->assertSame([], ApiResponse::requestedFields(null));
        $this->assertSame([], ApiResponse::requestedFields(''));
    }

    public function test_per_page_is_clamped_between_one_and_max(): void
    {
        $controller = new class
        {
            use RespondsWithApi;

            public function perPageFor(array $query): int
            {
                return $this->apiPerPage(Request::create('/api/v1/subjects', 'GET', $query));
            }
        };

        $this->assertSame(25, $controller->perPageFor([]));
        $this->assertSame(1, $controller->perPageFor(['per_page' => 0]));
        $this->assertSame(1, $controller->perPageFor(['per_page' => -5]));
        $this->assertSame(100, $controller->perPageFor(['per_page' => 99999]));
        $this->assertSame(10, $controller->perPageFor(['per_page' => 10]));
    }

    public function test_per_page_honours_custom_minimum(): void
    {
        $controller = new class
        {
            use RespondsWithApi;

            public function perPageFor(array $query): int
            {
                return $this->apiPerPage(Request::create('/api/v1/students', 'GET', $query), 25, 100, 10);
            }
        };

        $this->assertSame(10, $controller->perPageFor(['per_page' => 5]));
        $this->assertSame(50, $controller->perPageFor(['per_page' => 50]));
        $this->assertSame(100, $controller->perPageFor(['per_page' => 99999]));
    }

    public function test_lookup_per_page_uses_lookup_caps(): void
    {
        $controller = new class
        {
            use RespondsWithApi;

            public function lookupFor(array $query): int
            {
                return $this->lookupPerPage(Request::create('/api/v1/subjects', 'GET', $query));
            }
        };

        $this->assertSame(100, $controller->lookupFor([]));
        $this->assertSame(500, $controller->lookupFor(['per_page' => 99999]));
    }
}
