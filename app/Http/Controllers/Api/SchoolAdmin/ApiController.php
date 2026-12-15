<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

abstract class ApiController extends Controller
{
    use RespondsWithApi;

    protected function ensureRole(string ...$roles): void
    {
        abort_unless(in_array(request()->user()?->role, $roles, true), 403, 'You are not authorized to perform this action.');
    }

    protected function message(string $message, int $status = 200, array $data = []): JsonResponse
    {
        $payload = ['success' => true, 'message' => $message, 'data' => $data === [] ? null : $data];

        return response()->json(array_merge($payload, $data), $status);
    }
}
