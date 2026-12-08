<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantSettingsController extends Controller
{
    public function index(TenantContext $context): JsonResponse
    {
        return response()->json(['data' => $context->get()->settings()->orderBy('key')->get()->mapWithKeys(fn (TenantSetting $setting): array => [$setting->key => $setting->is_sensitive ? ['configured' => filled($setting->value)] : $setting->value])]);
    }

    public function update(Request $request, TenantContext $context): JsonResponse
    {
        $data = $request->validate(['settings' => ['required', 'array', 'min:1'], 'settings.*.key' => ['required', 'string', 'max:100'], 'settings.*.value' => ['nullable'], 'settings.*.is_sensitive' => ['sometimes', 'boolean']]);
        $tenant = $context->get();
        foreach ($data['settings'] as $setting) {
            $tenant->settings()->updateOrCreate(['key' => $setting['key']], ['value' => $setting['value'], 'is_sensitive' => $setting['is_sensitive'] ?? false]);
        }

        return $this->index($context);
    }
}
