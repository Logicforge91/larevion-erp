<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SchoolAdmin\AdmissionApplicationRequest;
use App\Http\Resources\AdmissionApplicationResource;
use App\Http\Resources\AdmissionEnquiryResource;
use App\Models\FileAccessLog;
use App\Models\School;
use App\Services\AdmissionManagementService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\AdmissionFormConfiguration;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionManagementController extends Controller
{
    use RespondsWithApi;

    public function enquiries(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->admissionEnquiries()->with('branch')->latest();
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

        return response()->json(AdmissionEnquiryResource::collection($query->paginate($this->perPage($request))));
    }

    public function storeEnquiry(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:150'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:80'],
            'class_name' => ['nullable', 'string', 'max:80'],
            'source' => ['nullable', 'string', 'max:50'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $enquiry = DB::transaction(fn () => $school->admissionEnquiries()->create($data + ['status' => 'new']));
        $audit->record($school, 'admission_enquiry.created', $enquiry::class, (int) $enquiry->id);

        return (new AdmissionEnquiryResource($enquiry))->response()->setStatusCode(201);
    }

    public function applications(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->admissionApplications()->with(['guardians', 'applicationDocuments', 'assessments', 'approvals', 'waitingListEntry', 'statusHistory'])->latest();
        foreach (['branch_id', 'academic_year_id', 'class_name', 'status', 'payment_status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($applicationQuery) use ($search): void {
                $applicationQuery->where('application_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('guardian_name', 'like', "%{$search}%");
            });
        }

        return response()->json(AdmissionApplicationResource::collection($query->paginate($this->perPage($request))));
    }

    public function storeApplication(AdmissionApplicationRequest $request, TenantContext $context, AdmissionManagementService $admissions, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $application = $admissions->createApplication($school, $request->validated(), $request->user());
        $audit->record($school, 'admission_application.created', $application::class, (int) $application->id);

        return (new AdmissionApplicationResource($application))->response()->setStatusCode(201);
    }

    public function showApplication(Request $request, string $id, TenantContext $context): AdmissionApplicationResource
    {
        $school = $this->school($request, $context);
        $application = $school->admissionApplications()->with(['guardians', 'applicationDocuments', 'assessments', 'approvals', 'waitingListEntry', 'statusHistory', 'feeTransactions', 'student'])->findOrFail($id);

        return new AdmissionApplicationResource($application);
    }

    public function updateApplication(AdmissionApplicationRequest $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $school = $this->school($request, $context);

        return new AdmissionApplicationResource($admissions->updateApplication($school, (int) $id, $request->validated(), $request->user()));
    }

    public function submitApplication(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($admissions->submit($this->school($request, $context), (int) $id, $request->user()));
    }

    public function approveApplication(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        return new AdmissionApplicationResource($admissions->approve($this->school($request, $context), (int) $id, $request->user(), $data['reason'] ?? null));
    }

    public function rejectApplication(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new AdmissionApplicationResource($admissions->reject($this->school($request, $context), (int) $id, $request->user(), $data['reason']));
    }

    public function enrollApplication(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): JsonResponse
    {
        $result = $admissions->enroll($this->school($request, $context), (int) $id, $request->user());
        if ($result['waitlisted']) {
            return response()->json([
                'success' => false,
                'message' => 'The class filled before enrollment. The application was added to the waiting list.',
                'data' => new AdmissionApplicationResource($result['application']),
            ], 409);
        }

        return response()->json(['data' => ['application' => new AdmissionApplicationResource($result['application']), 'student' => $result['student']]], 201);
    }

    public function cancelApplication(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new AdmissionApplicationResource($admissions->cancel($this->school($request, $context), (int) $id, $request->user(), $data['reason']));
    }

    public function uploadDocuments(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        return new AdmissionApplicationResource($admissions->uploadDocuments($this->school($request, $context), (int) $id, $data['documents']));
    }

    public function downloadDocument(Request $request, string $id, string $document, TenantContext $context): StreamedResponse
    {
        $application = $this->school($request, $context)->admissionApplications()->with('applicationDocuments')->findOrFail($id);
        $record = $application->applicationDocuments()->findOrFail($document);
        abort_unless(Storage::disk($record->disk)->exists($record->path), 404);
        FileAccessLog::query()->create([
            'tenant_id' => $application->school->tenant_id,
            'school_id' => $application->school_id,
            'actor_id' => $request->user()->id,
            'action' => 'admission_document_download',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        return Storage::disk($record->disk)->download($record->path, $record->original_name);
    }

    public function waitingList(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $entries = $school->admissionWaitingLists()->with('application.guardians')->where('status', 'waiting')->orderBy('class_name')->orderBy('position')->paginate($this->perPage($request));

        return response()->json($entries);
    }

    public function addToWaitingList(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($admissions->addToWaitingList($this->school($request, $context), (int) $id, $request->user()));
    }

    public function offerWaitingList(Request $request, string $entry, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($admissions->offerWaitingListEntry($this->school($request, $context), (int) $entry, $request->user()));
    }

    public function collectFee(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method' => ['required', Rule::in(['cash', 'card', 'bank_transfer', 'online', 'other'])],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);

        return new AdmissionApplicationResource($admissions->collectFee($this->school($request, $context), (int) $id, $request->user(), (float) $data['amount'], $data['payment_method'], $data['reference'] ?? null));
    }

    public function approvePaymentArrangement(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): AdmissionApplicationResource
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return new AdmissionApplicationResource($admissions->approvePaymentArrangement(
            $this->school($request, $context),
            (int) $id,
            $request->user(),
            (float) $data['amount'],
            $data['due_date'],
            $data['notes'] ?? null,
        ));
    }

    public function reviewDocument(Request $request, string $id, string $document, TenantContext $context, AdmissionManagementService $admissions): JsonResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:1000']]);
        $record = $admissions->reviewDocument($this->school($request, $context), (int) $id, (int) $document, $request->user(), $data['verified'], $data['note'] ?? null);

        return response()->json(['data' => $record->only(['id', 'document_type', 'original_name', 'status', 'review_note', 'reviewed_at'])]);
    }

    public function createAssessment(Request $request, string $id, TenantContext $context, AdmissionManagementService $admissions): JsonResponse
    {
        $data = $request->validate([
            'assessment_type' => ['required', 'string', 'max:80'],
            'scheduled_at' => ['nullable', 'date'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'status' => ['sometimes', Rule::in(['scheduled', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $assessment = $admissions->createAssessment($this->school($request, $context), (int) $id, $request->user(), $data);

        return response()->json(['data' => $assessment], 201);
    }

    public function assessments(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $application = $school->admissionApplications()->findOrFail($id);

        return response()->json(['data' => $application->assessments()->with('assessor')->orderByDesc('scheduled_at')->get()]);
    }

    public function updateAssessment(Request $request, string $assessment, TenantContext $context, AdmissionManagementService $admissions): JsonResponse
    {
        $data = $request->validate([
            'assessment_type' => ['sometimes', 'string', 'max:80'],
            'scheduled_at' => ['sometimes', 'nullable', 'date'],
            'score' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
            'status' => ['sometimes', Rule::in(['scheduled', 'completed', 'cancelled'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        return response()->json(['data' => $admissions->updateAssessment($this->school($request, $context), (int) $assessment, $data)]);
    }

    public function form(Request $request, TenantContext $context, AdmissionFormConfiguration $form): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => ['sections' => $form->sections($school), 'admission_fee_amount' => $form->feeAmount($school)]]);
    }

    public function updateForm(Request $request, TenantContext $context, AdmissionFormConfiguration $form, AdmissionManagementService $admissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.key' => ['required', Rule::in(['personal', 'guardian', 'academic', 'documents', 'review'])],
            'sections.*.label' => ['required', 'string', 'max:100'],
            'sections.*.description' => ['nullable', 'string', 'max:500'],
            'sections.*.fields' => ['present', 'array'],
            'sections.*.fields.*.name' => ['required', 'string', 'max:60', 'alpha_dash'],
            'sections.*.fields.*.placeholder' => ['sometimes', 'nullable', 'string', 'max:150'],
            'sections.*.fields.*.label' => ['required', 'string', 'max:100'],
            'sections.*.fields.*.type' => ['required', Rule::in(['text', 'email', 'tel', 'date', 'number', 'select', 'textarea', 'file'])],
            'sections.*.fields.*.required' => ['required', 'boolean'],
            'sections.*.fields.*.visible' => ['required', 'boolean'],
            'sections.*.fields.*.options' => ['sometimes', 'array', 'max:100'],
            'sections.*.fields.*.options.*' => ['string', 'max:120'],
            'admission_fee_amount' => ['required', 'numeric', 'min:0', 'max:10000000', 'decimal:0,2'],
        ]);
        $admissions->saveFormConfiguration($school, $data['sections'], (float) $data['admission_fee_amount']);

        return response()->json(['data' => ['sections' => $form->sections($school), 'admission_fee_amount' => $form->feeAmount($school)]]);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage admissions.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}
