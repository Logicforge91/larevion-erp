<?php

namespace App\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class HttpErrorResponse
{
    public static function wantsJson(Request $request): bool
    {
        return $request->is('api', 'api/*') || $request->expectsJson();
    }

    public static function render(Response $response, Throwable $exception, Request $request): Response
    {
        $status = $exception instanceof UniqueConstraintViolationException ? 409 : $response->getStatusCode();
        if ($status < 400) {
            return $response;
        }

        [$title, $message] = match ($status) {
            400 => ['Invalid request', 'Check your request and try again.'],
            401 => ['Sign in required', 'Your session may have expired. Please sign in and try again.'],
            403 => ['Permission denied', 'You do not have permission to perform this action.'],
            404 => ['Page or record not found', 'Check the address or return to the home page.'],
            405 => ['Action unavailable', 'This address does not support that action.'],
            409 => ['Conflict', 'The record already exists or the update conflicts with its current state. Refresh and try again.'],
            413 => ['Upload too large', 'Reduce the file size and try again.'],
            419 => ['Session expired', 'Reload the form and try again. Sign in again if prompted.'],
            422 => ['Validation failed', 'Review the information you entered and try again.'],
            423 => ['Workspace unavailable', 'This workspace is currently locked. Contact your administrator.'],
            429 => ['Too many requests', 'Wait a moment before trying again.'],
            503 => ['Service temporarily unavailable', 'Please try again shortly.'],
            default => $status >= 500
                ? ['Internal server error', 'Something went wrong. Please try again.']
                : ['Request could not be completed', 'Check your request and try again.'],
        };

        $headers = $response->headers->all();
        unset($headers['content-type'], $headers['content-length']);
        $requestId = $request->attributes->get('request_id');
        if (is_string($requestId) && $requestId !== '') {
            $headers['x-request-id'] = $requestId;
        }
        $reference = $status >= 500 && ! $exception instanceof HttpExceptionInterface ? self::reference($request) : null;
        if ($reference !== null) {
            $headers['x-error-reference'] = $reference;
        }

        if (self::wantsJson($request)) {
            $payload = ['success' => false, 'message' => $exception instanceof ValidationException ? 'Validation failed.' : $message, 'data' => null];
            if ($exception instanceof ValidationException) {
                $payload['errors'] = $exception->errors();
            }
            if ($reference !== null) {
                $payload['reference'] = $reference;
            }

            return response()->json($payload, $status, $headers);
        }

        return response()->view('errors.workspace', compact('status', 'title', 'message', 'reference'), $status, $headers);
    }

    public static function report(Throwable $exception): bool
    {
        if (! app()->isProduction()) {
            return false;
        }

        $request = app()->bound('request') ? app('request') : null;
        $status = match (true) {
            $exception instanceof UniqueConstraintViolationException => 409,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };

        Log::error('Application request failed.', [
            'exception_type' => $exception::class,
            'message' => Str::limit($exception->getMessage(), 500, ''),
            'status' => $status,
            'reference' => $request instanceof Request ? self::reference($request) : null,
            'request_id' => $request instanceof Request ? $request->attributes->get('request_id') : null,
            'route' => $request instanceof Request ? $request->route()?->getName() : null,
            'method' => $request instanceof Request ? $request->method() : null,
        ]);

        return true;
    }

    private static function reference(Request $request): string
    {
        $reference = $request->attributes->get('error_reference') ?? (string) Str::uuid();
        $request->attributes->set('error_reference', $reference);

        return $reference;
    }
}
