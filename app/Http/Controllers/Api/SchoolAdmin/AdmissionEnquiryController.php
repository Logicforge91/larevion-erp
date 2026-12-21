<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AdmissionEnquiryFilterRequest;
use App\Http\Requests\Api\SchoolAdmin\AdmissionEnquiryRequest;
use App\Http\Resources\AdmissionEnquiryResource;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdmissionEnquiryController extends ApiController
{
    public function index(AdmissionEnquiryFilterRequest $request, School $school)
    {
        $query = $school->admissionEnquiries()->select([
            'id', 'school_id', 'branch_id', 'name', 'guardian_name', 'contact', 'class_name',
            'source', 'follow_up_at', 'status', 'created_at',
        ]);

        $validated = $request->validated();
        foreach (['branch_id', 'class_name', 'source', 'status'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }
        if ($search = data_get($validated, 'search')) {
            $query->where(function ($enquiryQuery) use ($search): void {
                $enquiryQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('guardian_name', 'like', "%{$search}%")
                    ->orWhere('contact', 'like', "%{$search}%");
            });
        }

        return AdmissionEnquiryResource::collection($query->latest()->paginate($this->perPage($request)));
    }

    public function store(AdmissionEnquiryRequest $request, School $school, AuditService $audit): JsonResponse
    {
        $enquiry = DB::transaction(fn (): AdmissionEnquiry => $school->admissionEnquiries()->create($request->validated() + ['status' => 'new']));
        $audit->record($school, 'admission_enquiry.created', AdmissionEnquiry::class, $enquiry->getKey());

        return (new AdmissionEnquiryResource($enquiry))->response()->setStatusCode(201);
    }

    public function show(School $school, int $enquiry): AdmissionEnquiryResource
    {
        return new AdmissionEnquiryResource($this->enquiry($school, $enquiry));
    }

    public function update(AdmissionEnquiryRequest $request, School $school, int $enquiry, AuditService $audit): AdmissionEnquiryResource
    {
        $record = $this->enquiry($school, $enquiry);
        $record->update($request->validated());
        $audit->record($school, 'admission_enquiry.updated', AdmissionEnquiry::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new AdmissionEnquiryResource($record->refresh());
    }

    public function destroy(School $school, int $enquiry, AuditService $audit): JsonResponse
    {
        $record = $this->enquiry($school, $enquiry);
        $record->update(['status' => 'lost']);
        $audit->record($school, 'admission_enquiry.archived', AdmissionEnquiry::class, $record->getKey());

        return $this->message('Admission enquiry archived.');
    }

    private function enquiry(School $school, int $enquiry): AdmissionEnquiry
    {
        return $school->admissionEnquiries()->findOrFail($enquiry);
    }

    private function perPage(AdmissionEnquiryFilterRequest $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}
