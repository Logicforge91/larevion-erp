<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\SettingsRequest;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use App\Services\SchoolAdmin\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SettingsController extends ApiController
{
    public function index(School $school, SettingsService $settings): array
    {
        return ['data' => $settings->all($school)];
    }

    public function update(SettingsRequest $request, School $school, SettingsService $settings, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'super_admin');
        DB::transaction(function () use ($school, $settings, $request, $audit): void {
            $settings->update($school, $request->validated('settings'));
            $audit->record($school, 'settings.updated', School::class, $school->getKey(), ['keys' => collect($request->validated('settings'))->pluck('key')->values()->all()]);
        });

        return $this->message('Settings updated.', 200, ['data' => $settings->all($school)]);
    }
}
