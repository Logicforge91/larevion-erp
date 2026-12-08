<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AdmissionApplicationRequest;
use App\Http\Resources\AdmissionApplicationResource;
use App\Models\AdmissionApplication;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionController extends ApiController
{
    public function index(Request $request, School $school)
    {
        $query = $school->admissionApplications()->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'application_number', 'first_name', 'last_name', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email', 'status', 'payment_status', 'submitted_at', 'documents', 'created_at']);

        foreach (['branch_id', 'academic_year_id', 'class_name', 'status', 'payment_status'] as $filter) {
            if ($request->filled($filter)) $query->where($filter, $request->input($filter));
        }
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($applicationQuery) use ($search): void {
                $applicationQuery->where('application_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('guardian_name', 'like', "%{$search}%");
            });
        }

        return AdmissionApplicationResource::collection($query->latest()->paginate(min(max($request->integer('per_page', 25), 10), 100)));
    }

    public function store(AdmissionApplicationRequest $request, School $school, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $application = DB::transaction(fn (): AdmissionApplication => $school->admissionApplications()->create($request->validated()));
        $audit->record($school, 'admission_application.created', AdmissionApplication::class, $application->getKey());

        return (new AdmissionApplicationResource($application))->response()->setStatusCode(201);
    }

    public function show(School $school, int $application): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($this->application($school, $application));
    }

    public function update(AdmissionApplicationRequest $request, School $school, int $application, AuditService $audit): AdmissionApplicationResource
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $record = $this->application($school, $application);
        $record->update($request->validated());
        $audit->record($school, 'admission_application.updated', AdmissionApplication::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new AdmissionApplicationResource($record->refresh());
    }

    public function decide(Request $request, School $school, int $application, AuditService $audit): AdmissionApplicationResource
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $record = $this->application($school, $application);
        $record->update(['status' => $data['status'], 'metadata' => array_merge($record->metadata ?? [], ['decision_reason' => $data['reason'] ?? null])]);
        $audit->record($school, 'admission_application.'.$data['status'], AdmissionApplication::class, $record->getKey(), ['reason' => $data['reason'] ?? null]);

        return new AdmissionApplicationResource($record->refresh());
    }

    private function application(School $school, int $application): AdmissionApplication
    {
        return $school->admissionApplications()->findOrFail($application);
    }
}
