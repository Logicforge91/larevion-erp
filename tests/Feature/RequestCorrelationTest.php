<?php

namespace Tests\Feature;

use Tests\TestCase;

class RequestCorrelationTest extends TestCase
{
    public function test_web_responses_include_a_generated_request_id(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertHeader('X-Request-ID');
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f-]{36}$/',
            (string) $response->headers->get('X-Request-ID'),
        );
    }

    public function test_valid_request_id_is_preserved_across_web_responses(): void
    {
        $this->get('/', ['X-Request-ID' => 'trace-2026.12.21'])
            ->assertOk()
            ->assertHeader('X-Request-ID', 'trace-2026.12.21');
    }

    public function test_invalid_request_id_is_replaced_and_api_errors_include_it(): void
    {
        $response = $this->getJson('/api/v1/subjects', ['X-Request-ID' => 'trace id']);

        $response->assertUnauthorized()->assertHeader('X-Request-ID');
        $this->assertNotSame('trace id', $response->headers->get('X-Request-ID'));
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f-]{36}$/',
            (string) $response->headers->get('X-Request-ID'),
        );
    }
}
