<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TenantSetting;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantSettingsController extends Controller
{
    public function index(TenantContext $context, Request $request, PermissionService $permissions): JsonResponse
    {
        abort_unless($context->get(), 404, 'Tenant context is required.');
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::index / tenant settings view'), 403, 'Permission denied.');

        return response()->json(['data' => $context->get()->settings()->orderBy('key')->get()->mapWithKeys(fn (TenantSetting $setting): array => [$setting->key => $setting->is_sensitive ? ['configured' => filled($setting->value)] : $setting->value])]);
    }

    public function update(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        abort_unless($context->get(), 404, 'Tenant context is required.');
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::update / tenant settings update'), 403, 'Permission denied.');
        $data = $request->validate(['settings' => ['required', 'array', 'min:1'], 'settings.*.key' => ['required', 'string', 'max:100'], 'settings.*.value' => ['nullable'], 'settings.*.is_sensitive' => ['sometimes', 'boolean']]);
        $tenant = $context->get();
        DB::transaction(function () use ($data, $tenant): void {
            foreach ($data['settings'] as $setting) {
                $tenant->settings()->updateOrCreate(['key' => $setting['key']], ['value' => $setting['value'], 'is_sensitive' => $setting['is_sensitive'] ?? false]);
            }
        });

        return $this->index($context, $request, $permissions);
    }
}
