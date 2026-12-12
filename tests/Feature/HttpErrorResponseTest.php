<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class HttpErrorResponseTest extends TestCase
{
    #[DataProvider('errorStatuses')]
    public function test_api_errors_are_safe_json_even_without_an_accept_header(int $status, string $message): void
    {
        config(['app.debug' => true]);
        Route::get('/api/test/http-error', fn () => abort($status, 'Internal exception details.', ['Retry-After' => '60']));

        $this->get('/api/test/http-error')
            ->assertStatus($status)
            ->assertHeader('Retry-After', '60')
            ->assertExactJson(['success' => false, 'message' => $message]);
    }

    public function test_api_validation_preserves_field_errors(): void
    {
        Route::post('/api/test/validation-error', fn () => throw ValidationException::withMessages([
            'email' => 'The email address is already registered.',
        ]));

        $this->post('/api/test/validation-error')
            ->assertUnprocessable()
            ->assertExactJson([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => ['email' => ['The email address is already registered.']],
            ]);
    }

    public function test_unexpected_production_failure_is_logged_without_sensitive_details(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        Route::get('/api/test/server-error', fn () => throw new RuntimeException('SQL and credentials must stay private.'))->name('test.server-error');
        $reference = null;
        Log::shouldReceive('error')->once()->with('Application request failed.', Mockery::on(function (array $context) use (&$reference): bool {
            $reference = $context['reference'];

            return $context === [
                'exception_type' => RuntimeException::class,
                'status' => 500,
                'reference' => $reference,
                'route' => 'test.server-error',
                'method' => 'GET',
            ] && is_string($reference);
        }));

        $response = $this->get('/api/test/server-error');

        $response->assertInternalServerError()
            ->assertHeader('X-Error-Reference', $reference)
            ->assertExactJson([
                'success' => false,
                'message' => 'Something went wrong. Please try again.',
                'reference' => $reference,
            ]);
    }

    public function test_browser_receives_a_friendly_error_page(): void
    {
        $this->get('/not-a-workspace-page')
            ->assertNotFound()
            ->assertSeeText('Page or record not found')
            ->assertSeeText('Return home');
    }

    public static function errorStatuses(): array
    {
        return [
            'invalid request' => [400, 'Check your request and try again.'],
            'authentication' => [401, 'Your session may have expired. Please sign in and try again.'],
            'permission' => [403, 'You do not have permission to perform this action.'],
            'missing record' => [404, 'Check the address or return to the home page.'],
            'conflict' => [409, 'The record already exists or the update conflicts with its current state. Refresh and try again.'],
            'expired session' => [419, 'Reload the form and try again. Sign in again if prompted.'],
            'rate limit' => [429, 'Wait a moment before trying again.'],
            'server failure' => [500, 'Something went wrong. Please try again.'],
            'service unavailable' => [503, 'Please try again shortly.'],
        ];
    }
}
