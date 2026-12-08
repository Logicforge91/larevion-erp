<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AdmissionEnquiryRequest;
use App\Http\Resources\AdmissionEnquiryResource;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionEnquiryController extends ApiController
{
    public function index(Request $request, School $school)
    {
        $query = $school->admissionEnquiries()->select([
            'id', 'school_id', 'branch_id', 'name', 'guardian_name', 'contact', 'class_name',
            'source', 'follow_up_at', 'status', 'created_at',
        ]);

        foreach (['branch_id', 'class_name', 'source', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($search = $request->string('search')->trim()->value()) {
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
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $enquiry = DB::transaction(fn (): AdmissionEnquiry => $school->admissionEnquiries()->create($request->validated() + ['status' => $request->input('status', 'new')]));
        $audit->record($school, 'admission_enquiry.created', AdmissionEnquiry::class, $enquiry->getKey());

        return (new AdmissionEnquiryResource($enquiry))->response()->setStatusCode(201);
    }

    public function show(School $school, int $enquiry): AdmissionEnquiryResource
    {
        return new AdmissionEnquiryResource($this->enquiry($school, $enquiry));
    }

    public function update(AdmissionEnquiryRequest $request, School $school, int $enquiry, AuditService $audit): AdmissionEnquiryResource
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $record = $this->enquiry($school, $enquiry);
        $record->update($request->validated());
        $audit->record($school, 'admission_enquiry.updated', AdmissionEnquiry::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new AdmissionEnquiryResource($record->refresh());
    }

    public function destroy(School $school, int $enquiry, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $record = $this->enquiry($school, $enquiry);
        $record->update(['status' => 'lost']);
        $audit->record($school, 'admission_enquiry.archived', AdmissionEnquiry::class, $record->getKey());

        return $this->message('Admission enquiry archived.');
    }

    private function enquiry(School $school, int $enquiry): AdmissionEnquiry
    {
        return $school->admissionEnquiries()->findOrFail($enquiry);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 10), 100);
    }
}
