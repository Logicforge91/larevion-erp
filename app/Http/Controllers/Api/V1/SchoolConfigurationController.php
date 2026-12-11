<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SchoolConfigurationRequest;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use App\Services\SchoolAdmin\SchoolConfigurationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolConfigurationController extends Controller
{
    public function show(Request $request, TenantContext $context, SchoolConfigurationService $configuration): JsonResponse
    {
        return response()->json(['data' => $configuration->snapshot($this->school($request, $context))]);
    }

    public function update(SchoolConfigurationRequest $request, TenantContext $context, SchoolConfigurationService $configuration, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $configuration->update($school, $request->validated());
        $audit->record($school, 'school.configuration.updated', School::class, $school->getKey());

        return response()->json(['data' => $configuration->snapshot($school->refresh())]);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $user = $request->user();
        if ($user->school_id) {
            return $tenant->schools()->whereKey($user->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'A school must be assigned to this user.');

        return $tenant->schools()->firstOrFail();
    }
}
