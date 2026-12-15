<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Permission::query()->select(['id', 'name', 'module', 'action', 'description'])->orderBy('module')->orderBy('action')->get()]);
    }
}
