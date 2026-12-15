<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateCertificateRequest;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\StoreDocumentTemplateRequest;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\FileAccessLog;
use App\Models\School;
use App\Services\CertificateService;
use App\Services\FileStorageService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentManagementController extends Controller
{
    use RespondsWithApi;

    public function index(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = Document::query()->where('school_id', $school->id)->with(['student:id,first_name,last_name,admission_number', 'documentType:id,name'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }
        $documents = $query->paginate($this->apiPerPage($request, 25, 100, 10));
        $documents->getCollection()->transform(function (Document $document) use ($request, $permissions): array {
            $this->authorizeDocument($request, $permissions, $document, __CLASS__.'::index / documents view');

            return $document->only(['id', 'student_id', 'user_id', 'title', 'type', 'original_name', 'mime_type', 'size', 'status', 'current_version', 'expires_on', 'verified_at', 'created_at']) + [
                'student' => $document->student?->only(['id', 'first_name', 'last_name', 'admission_number']),
                'document_type' => $document->documentType?->name,
            ];
        });

        return response()->json($documents);
    }

    public function store(StoreDocumentRequest $request, TenantContext $context, FileStorageService $files, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = isset($request->validated()['student_id']) ? $school->students()->findOrFail($request->validated()['student_id']) : null;
        if ($student) {
            abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::store / documents upload', $student, 'branch'), 403);
        }
        if ($request->validated()['type'] === 'staff-record') {
            abort_unless($request->user()->role === 'hr' || $permissions->allowsForAction($request->user(), __CLASS__.'::store / hr view'), 403);
        }
        if ($request->validated()['type'] === 'medical' && ! $student) {
            abort(422, 'Medical documents must be linked to an authorized student record.');
        }
        if ($request->validated()['type'] === 'medical' && $student) {
            abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::store / students medical manage', $student, 'branch'), 403);
        }
        $document = $files->store($school, $request->file('file'), $request->validated(), $request->user());

        return response()->json(['data' => $document->only(['id', 'student_id', 'user_id', 'title', 'type', 'original_name', 'mime_type', 'size', 'status', 'current_version', 'expires_on'])], 201);
    }

    public function download(Request $request, string $id, TenantContext $context, PermissionService $permissions): StreamedResponse
    {
        $school = $this->school($request, $context);
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        $this->authorizeDocument($request, $permissions, $document, __CLASS__.'::download / documents view');
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);
        FileAccessLog::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'document_id' => $document->id,
            'actor_id' => $request->user()->id,
            'action' => 'download',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function review(Request $request, string $id, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        $this->authorizeDocument($request, $permissions, $document, __CLASS__.'::review / documents verify');
        abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()) || $permissions->allowsResourceForAction($request->user(), __CLASS__.'::review / documents verify', $document, 'branch'), 403);
        $data = $request->validate(['status' => ['required', 'in:verified,rejected'], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $document->forceFill(['status' => $data['status'], 'verified_by' => $request->user()->id, 'verified_at' => now(), 'review_note' => $data['review_note'] ?? null])->save();

        return response()->json(['data' => $document->only(['id', 'status', 'verified_at', 'review_note'])]);
    }

    public function addVersion(Request $request, string $id, TenantContext $context, FileStorageService $files, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::addVersion / documents upload', $document, 'branch'), 403);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:'.config('documents.max_size_kb', 10240)]]);
        $updated = $files->addVersion($document, $data['file'], $request->user());

        return response()->json(['data' => $updated->only(['id', 'current_version', 'original_name', 'mime_type', 'size', 'status'])], 201);
    }

    public function versions(Request $request, string $id, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        $this->authorizeDocument($request, $permissions, $document, __CLASS__.'::versions / documents view');

        return response()->json(['data' => $document->versions()->get(['id', 'version', 'original_name', 'mime_type', 'size', 'created_at'])]);
    }

    public function templates(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => DocumentTemplate::query()->where('school_id', $school->id)->orderBy('type')->orderBy('name')->get(['id', 'code', 'name', 'type', 'status', 'version', 'updated_at'])]);
    }

    public function storeTemplate(StoreDocumentTemplateRequest $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validated();
        $template = DocumentTemplate::query()->create($data + [
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $template->only(['id', 'code', 'name', 'type', 'status', 'content', 'version'])], 201);
    }

    public function updateTemplate(StoreDocumentTemplateRequest $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $template = DocumentTemplate::query()->where('school_id', $school->id)->findOrFail($id);
        $template->fill($request->validated());
        $template->version++;
        $template->updated_by = $request->user()->id;
        $template->save();

        return response()->json(['data' => $template->only(['id', 'code', 'name', 'type', 'status', 'content', 'version'])]);
    }

    public function generate(GenerateCertificateRequest $request, TenantContext $context, CertificateService $certificates, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($request->validated('student_id'));
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::generate / certificates generate', $student, 'branch'), 403);
        $attributes = $request->validated();
        if (isset($attributes['template_id'])) {
            abort_unless(DocumentTemplate::query()->where('school_id', $school->id)->where('type', 'certificate')->where('status', 'active')->whereKey($attributes['template_id'])->exists(), 404);
        }
        $certificate = $certificates->generate($school, $student, $request->user(), $attributes);

        $result = $certificate->only(['id', 'certificate_type', 'certificate_number', 'status', 'issued_on']);
        if ($certificate->wasRecentlyCreated) {
            $result['verification_code'] = $certificate->getAttribute('verification_code');
            $result['verification_url'] = route('api.certificates.verify', ['code' => $result['verification_code']]);
        }

        return response()->json(['data' => $result], $certificate->wasRecentlyCreated ? 201 : 200);
    }

    public function downloadCertificate(Request $request, string $id, TenantContext $context, PermissionService $permissions): StreamedResponse
    {
        $school = $this->school($request, $context);
        $certificate = Certificate::query()->where('school_id', $school->id)->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::downloadCertificate / certificates view', $certificate, 'branch'), 403);
        abort_unless($certificate->path && Storage::disk($certificate->disk)->exists($certificate->path), 404);
        FileAccessLog::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->id, 'certificate_id' => $certificate->id, 'actor_id' => $request->user()->id, 'action' => 'certificate_download', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'created_at' => now()]);

        return Storage::disk($certificate->disk)->download($certificate->path, $certificate->certificate_number.'.pdf');
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'Select a school workspace before managing documents.');

        return $tenant->schools()->firstOrFail();
    }

    private function authorizeDocument(Request $request, PermissionService $permissions, Document $document, string $permission): void
    {
        if (app(PermissionService::class)->hasPlatformAccess($request->user())) {
            return;
        }
        abort_unless($permissions->allowsResourceForAction($request->user(), $permission, $document, 'branch'), 403);
        if ($document->type === 'medical') {
            $medicalPermission = __METHOD__.' / medical record';
            abort_unless($permissions->allowsResourceForAction($request->user(), $medicalPermission, $document, 'branch'), 403);
        }
        if ($document->type === 'staff-record') {
            abort_unless($request->user()->role === 'hr' || $permissions->allowsForAction($request->user(), __CLASS__.'::authorizeDocument / hr view'), 403);
        }
    }
}
