<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePaymentReceiptPdfJob;
use App\Jobs\IdCardGenerationJob;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\FileAccessLog;
use App\Models\PaymentReceipt;
use App\Services\BackgroundTaskService;
use App\Services\CertificateService;
use App\Services\FileStorageService;
use App\Services\IdCardService;
use App\Services\PaymentReceiptPdfService;
use App\Services\PermissionService;
use App\Services\TenantService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentLibraryController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public function index(Request $request, PermissionService $permissions): View
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 409, 'Select an active school workspace first.');
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::index / documents view') || $permissions->allowsForAction($request->user(), __CLASS__.'::index / certificates view'), 403);
        $query = Document::query()->where('school_id', $school->id)->with(['student:id,first_name,last_name,admission_number'])->latest();
        if (! $permissions->allowsForAction($request->user(), __CLASS__.'::index / documents view')) {
            $query->whereRaw('1 = 0');
        } elseif (! app(PermissionService::class)->hasPlatformAccess($request->user())) {
            $branchIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / documents view', 'branch');
            if ($branchIds !== null) {
                $query->whereIn('branch_id', $branchIds);
            }
            $resourceIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / documents view', 'resource');
            if ($resourceIds !== null) {
                $query->whereIn('id', $resourceIds);
            }
            $classIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / documents view', 'class');
            if ($classIds !== null) {
                $classNames = DB::table('academic_classes')->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name');
                $query->whereHas('student', fn ($studentQuery) => $studentQuery->whereIn('class_name', $classNames));
            }
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        $students = $school->students()->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'admission_number']);
        $templates = $permissions->allowsForAction($request->user(), __CLASS__.'::index / certificates view') || $permissions->allowsForAction($request->user(), __CLASS__.'::index / documents manage templates')
            ? DocumentTemplate::query()->where('school_id', $school->id)->orderBy('name')->get()
            : collect();
        $historyDocument = $request->filled('document') ? (clone $query)->whereKey($request->integer('document'))->with('versions')->firstOrFail() : null;
        $certificates = $permissions->allowsForAction($request->user(), __CLASS__.'::index / certificates view')
            ? Certificate::query()->where('school_id', $school->id)->with('student:id,first_name,last_name,admission_number')->latest()->limit(50)->get()
            : collect();
        $receipts = $permissions->allowsForAction($request->user(), __CLASS__.'::index / fees view')
            ? PaymentReceipt::query()->where('school_id', $school->id)->with(['payment.student', 'invoice'])->latest('issued_at')->limit(50)->get()
            : collect();

        return view('documents.index', [
            'school' => $school,
            'documents' => $query->paginate(20)->withQueryString(),
            'historyDocument' => $historyDocument,
            'students' => $students,
            'templates' => $templates,
            'certificateTemplates' => $templates->where('type', 'certificate')->where('status', 'active'),
            'certificates' => $certificates,
            'receipts' => $receipts,

            'activeSidebarKey' => 'certificates',
        ]);
    }

    public function store(Request $request, FileStorageService $files): RedirectResponse
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 409);
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::store / documents upload'), 403);
        $data = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'title' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:'.config('documents.max_size_kb', 10240)],
            'expires_on' => ['nullable', 'date'],
        ]);
        if (isset($data['student_id'])) {
            $student = $school->students()->findOrFail($data['student_id']);
            abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::store / documents upload', $student, 'branch'), 403);
            if ($data['type'] === 'medical') {
                abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::store / students medical manage', $student, 'branch'), 403);
            }
            $data['student_id'] = $student->id;
        }
        if ($data['type'] === 'staff-record') {
            abort_unless($request->user()->role === 'hr' || app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::store / hr view'), 403);
        }
        if ($data['type'] === 'medical' && ! isset($data['student_id'])) {
            abort(422, 'Medical documents must be linked to an authorized student record.');
        }
        $files->store($school, $request->file('file'), $data, $request->user());

        return back()->with('status', 'Document uploaded for verification.');
    }

    public function review(Request $request, string $id): RedirectResponse
    {
        $school = $this->workspace->current();
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::review / documents verify', $document, 'branch'), 403);
        $data = $request->validate(['status' => ['required', 'in:verified,rejected'], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $document->forceFill(['status' => $data['status'], 'verified_by' => $request->user()->id, 'verified_at' => now(), 'review_note' => $data['review_note'] ?? null])->save();

        return back()->with('status', 'Document review saved.');
    }

    public function download(Request $request, string $id): StreamedResponse
    {
        $school = $this->workspace->current();
        $document = Document::query()->where('school_id', $school->id)->findOrFail($id);
        abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::download / documents view', $document, 'branch'), 403);
        if ($document->type === 'medical') {
            abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::download / students medical view', $document, 'branch'), 403);
        }
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);
        FileAccessLog::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->id, 'document_id' => $document->id, 'actor_id' => $request->user()->id, 'action' => 'download', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'created_at' => now()]);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function downloadCertificate(Request $request, string $id): StreamedResponse
    {
        $school = $this->workspace->current();
        $certificate = Certificate::query()->where('school_id', $school->id)->findOrFail($id);
        $permissions = app(PermissionService::class);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::downloadCertificate / certificates view', $certificate, 'branch'), 403);
        abort_unless($certificate->path && Storage::disk($certificate->disk)->exists($certificate->path), 404);
        FileAccessLog::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->id, 'certificate_id' => $certificate->id, 'actor_id' => $request->user()->id, 'action' => 'certificate_download', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'created_at' => now()]);

        return Storage::disk($certificate->disk)->download($certificate->path, $certificate->certificate_number.'.pdf');
    }

    public function downloadReceipt(Request $request, string $id, PaymentReceiptPdfService $pdf): Response|JsonResponse
    {
        $school = $this->workspace->current();
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::downloadReceipt / fees view'), 403);
        $receipt = PaymentReceipt::query()->where('school_id', $school->id)->with(['payment.student', 'invoice'])->findOrFail($id);
        $student = $receipt->payment?->student;
        if ($student) {
            abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::downloadReceipt / fees view', $student, 'branch'), 403);
        }
        if ($request->boolean('async') || $request->routeIs('school-admin.payment-receipts.queue')) {
            $task = app(BackgroundTaskService::class)->create('payment_receipt_pdf', $request->user(), $school->tenant_id, $school->getKey(), 1);
            GeneratePaymentReceiptPdfJob::dispatch($school->getKey(), $receipt->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

            return response()->json(['data' => ['task_id' => $task->getKey(), 'status_url' => route('api.v1.background-tasks.show', ['task' => $task->getKey()])]], 202);
        }
        FileAccessLog::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->id, 'actor_id' => $request->user()->id, 'action' => 'receipt_download', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'created_at' => now()]);

        return response($pdf->render($receipt, $school), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$receipt->receipt_number.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadVersion(Request $request, string $documentId, string $versionId): StreamedResponse
    {
        $school = $this->workspace->current();
        $document = Document::query()->where('school_id', $school->id)->findOrFail($documentId);
        abort_unless(app(PermissionService::class)->allowsResourceForAction($request->user(), __CLASS__.'::downloadVersion / documents view', $document, 'branch'), 403);
        $version = $document->versions()->findOrFail($versionId);
        abort_unless(Storage::disk($version->disk)->exists($version->path), 404);
        FileAccessLog::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->id, 'document_id' => $document->id, 'actor_id' => $request->user()->id, 'action' => 'version_download', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'created_at' => now()]);

        return Storage::disk($version->disk)->download($version->path, $version->original_name);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $school = $this->workspace->current();
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::storeTemplate / documents manage templates'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:document_templates,code,NULL,id,school_id,'.$school->id],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:certificate,id-card,receipt,payslip'],
            'content.title' => ['required', 'string', 'max:180'],
            'content.body' => ['nullable', 'string', 'max:10000'],
            'content.footer' => ['nullable', 'string', 'max:500'],
        ]);
        DocumentTemplate::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'status' => 'active',
            'content' => $data['content'],
            'version' => 1,
        ]);

        return back()->with('status', 'Template created.');
    }

    public function generateCertificate(Request $request, CertificateService $certificates): RedirectResponse
    {
        $school = $this->workspace->current();
        $permissions = app(PermissionService::class);
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::generateCertificate / certificates generate'), 403);
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:students,id'], 'template_id' => ['nullable', 'integer', 'exists:document_templates,id'], 'certificate_type' => ['required', 'string', 'max:50', 'alpha_dash'], 'issued_on' => ['nullable', 'date'], 'idempotency_key' => ['nullable', 'string', 'max:100', 'alpha_dash']]);
        $student = $school->students()->findOrFail($data['student_id']);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::generateCertificate / certificates generate', $student, 'branch'), 403);
        $data['idempotency_key'] = $data['idempotency_key'] ?? 'cert-'.Str::uuid();
        $certificates->generate($school, $student, $request->user(), $data);

        return back()->with('status', 'Certificate generation queued. It will appear when the PDF is ready.');
    }

    public function generateIdCards(Request $request, IdCardService $idCards): RedirectResponse
    {
        $school = $this->workspace->current();
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::generateIdCards / certificates generate'), 403);
        $data = $request->validate(['student_ids' => ['required', 'array', 'min:1', 'max:200'], 'student_ids.*' => ['required', 'integer', 'distinct']]);
        $students = $school->students()->whereIn('id', $data['student_ids'])->get();
        abort_unless($students->count() === count($data['student_ids']), 422, 'One or more students do not belong to this school.');
        $permissions = app(PermissionService::class);
        foreach ($students as $student) {
            abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::generateIdCards / certificates generate', $student, 'branch'), 403);
        }

        if (app()->environment('testing') || config('queue.default') === 'sync') {
            $path = $idCards->generate($school, $students, $request->user());

            return redirect()->route('school-admin.id-cards.preview.show', ['file' => basename($path)]);
        }

        $task = app(BackgroundTaskService::class)->create('id_cards_pdf', $request->user(), $school->tenant_id, $school->getKey(), $students->count());
        IdCardGenerationJob::dispatch($school->getKey(), $students->modelKeys(), $request->user()->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

        return back()->with('status', 'ID card generation queued. It will appear when the PDF is ready.');
    }

    public function showIdCards(Request $request, string $file): StreamedResponse
    {
        $school = $this->workspace->current();
        $path = app(TenantService::class)->storagePathForSchool($school, 'id-cards/'.$request->user()->id.'/'.$file);
        abort_unless(preg_match('/^[a-f0-9-]{36}\.pdf$/', $file) === 1 && Storage::disk('local')->exists($path), 404);
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::showIdCards / certificates generate'), 403);
        FileAccessLog::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'actor_id' => $request->user()->id,
            'action' => 'id_card_preview',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        return response()->stream(static function () use ($path): void {
            $stream = Storage::disk('local')->readStream($path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="student-id-cards.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
