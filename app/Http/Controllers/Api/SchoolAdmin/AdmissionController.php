<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AdmissionApplicationRequest;
use App\Http\Requests\Api\SchoolAdmin\AdmissionFilterRequest;
use App\Http\Resources\AdmissionApplicationResource;
use App\Models\AdmissionApplication;
use App\Models\School;
use App\Services\AdmissionManagementService;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdmissionController extends ApiController
{
    public function index(AdmissionFilterRequest $request, School $school)
    {
        $query = $school->admissionApplications()->with(['guardians', 'applicationDocuments', 'assessments', 'approvals', 'waitingListEntry', 'statusHistory'])->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'student_id', 'student_user_id', 'application_number', 'first_name', 'last_name', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email', 'status', 'payment_status', 'payment_arrangement_status', 'payment_arrangement_amount', 'payment_arrangement_due_date', 'payment_arrangement_notes', 'payment_arrangement_approved_by', 'payment_arrangement_approved_at', 'admission_fee_amount', 'admission_fee_paid', 'admission_fee_refunded', 'submitted_at', 'form_data', 'created_at']);

        $validated = $request->validated();
        foreach (['branch_id', 'academic_year_id', 'class_name', 'status', 'payment_status'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }
        if ($search = data_get($validated, 'search')) {
            $query->where(function ($applicationQuery) use ($search): void {
                $applicationQuery->where('application_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('guardian_name', 'like', "%{$search}%");
            });
        }

        return AdmissionApplicationResource::collection($query->latest()->paginate($this->perPage($request)));
    }

    public function store(AdmissionApplicationRequest $request, School $school, AdmissionManagementService $admissions, AuditService $audit): JsonResponse
    {
        $application = $admissions->createApplication($school, $request->validated(), $request->user());
        $audit->record($school, 'admission_application.created', AdmissionApplication::class, $application->getKey());

        return (new AdmissionApplicationResource($application))->response()->setStatusCode(201);
    }

    public function show(School $school, int $application): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($this->application($school, $application));
    }

    public function update(AdmissionApplicationRequest $request, School $school, int $application, AdmissionManagementService $admissions, AuditService $audit): AdmissionApplicationResource
    {
        $record = $admissions->updateApplication($school, $application, $request->validated(), $request->user());
        $audit->record($school, 'admission_application.updated', AdmissionApplication::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new AdmissionApplicationResource($record->refresh());
    }

    public function decide(Request $request, School $school, int $application, AdmissionManagementService $admissions, AuditService $audit): AdmissionApplicationResource
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $record = $data['status'] === 'approved'
            ? $admissions->approve($school, $application, $request->user(), $data['reason'] ?? null)
            : $admissions->reject($school, $application, $request->user(), $data['reason'] ?? 'Application rejected.');
        $audit->record($school, 'admission_application.'.$data['status'], AdmissionApplication::class, $record->getKey(), ['reason' => $data['reason'] ?? null]);

        return new AdmissionApplicationResource($record->refresh());
    }

    public function approvePaymentArrangement(Request $request, School $school, int $application, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return new AdmissionApplicationResource($admissions->approvePaymentArrangement(
            $school,
            $application,
            $request->user(),
            (float) $data['amount'],
            $data['due_date'],
            $data['notes'] ?? null,
        ));
    }

    private function application(School $school, int $application): AdmissionApplication
    {
        return $school->admissionApplications()->findOrFail($application);
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}
