<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\ExportStudentsJob;
use App\Jobs\RunSettingsBackupJob;
use App\Models\BackgroundTask;
use App\Models\CustomFieldDefinition;
use App\Models\DocumentTemplate;
use App\Models\ImportBatch;
use App\Models\IntegrationWebhookEvent;
use App\Models\School;
use App\Models\SchoolIntegration;
use App\Services\BackgroundTaskService;
use App\Services\PaymentManagementService;
use App\Services\PermissionService;
use App\Services\SubscriptionService;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class SettingsWorkflowController extends Controller
{
    private const SCREENS = ['payment', 'documents', 'custom-fields', 'subscription', 'data-management', 'integrations'];

    public function __construct(private readonly SchoolWorkspace $workspace, private readonly PermissionService $permissions) {}

    public function show(Request $request, string $screen, SubscriptionService $subscriptions): View
    {
        abort_unless(in_array($screen, self::SCREENS, true), 404);
        $this->authorizeSettings($request, false);
        $school = $this->workspace->current();
        $data = ['school' => $school, 'screen' => $screen];
        if ($screen === 'payment') {
            $data['gateways'] = $school->exists ? app(PaymentManagementService::class)->gatewayAccounts($school) : collect();
            $data['branches'] = $school->exists ? $school->branches()->orderBy('name')->get() : collect();
        } elseif ($screen === 'documents') {
            $data['templates'] = $school->exists ? DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->get() : collect();
        } elseif ($screen === 'custom-fields') {
            $data['definitions'] = $school->exists ? CustomFieldDefinition::query()->where('school_id', $school->getKey())->orderBy('entity')->orderBy('sort_order')->orderBy('label')->get() : collect();
        } elseif ($screen === 'subscription') {
            $school->loadMissing('tenant');
            $tenant = $school->tenant;
            $data['subscription'] = $tenant ? $subscriptions->current($tenant) : null;
            $data['usage'] = $tenant ? $subscriptions->usage($tenant) : [];
            $data['tenantFeatures'] = $tenant?->features()->orderBy('feature')->get() ?? collect();
            $data['planFeatures'] = $data['subscription']?->plan?->features?->sortBy('feature')->values() ?? collect();
            $data['planLimits'] = $data['subscription']?->plan?->limits?->sortBy('metric')->values() ?? collect();
        } elseif ($screen === 'data-management') {
            $data += $this->dataManagement($request, $school);
        } else {
            $data['integrations'] = $school->exists ? SchoolIntegration::query()->where('school_id', $school->getKey())->withCount('webhookEvents')->latest()->get() : collect();
            $data['webhookUrl'] = $school->exists ? url('/integrations/'.$school->getKey().'/{integration}/webhook') : null;
        }

        return view('school-admin.settings-workflow', $data);
    }

    public function storeGateway(Request $request, PaymentManagementService $payments): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $data = $request->validate(['account_key' => ['required', 'string', 'max:80', 'alpha_dash'], 'provider' => ['required', 'string', 'max:40', 'alpha_dash'], 'display_name' => ['required', 'string', 'max:120'], 'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())], 'mode' => ['required', Rule::in(['test', 'live'])], 'merchant_id' => ['nullable', 'string', 'max:150'], 'api_key' => ['nullable', 'string', 'max:500'], 'api_secret' => ['nullable', 'string', 'max:500'], 'webhook_secret' => ['nullable', 'string', 'max:500'], 'is_active' => ['sometimes', 'boolean']]);
        $payments->createGatewayAccount($school, [...$data, 'credentials' => array_filter(['api_key' => $data['api_key'] ?? null, 'api_secret' => $data['api_secret'] ?? null]), 'is_active' => $request->boolean('is_active', true)]);

        return back()->with('status', 'Payment gateway configuration saved.');
    }

    public function destroyGateway(Request $request, int $gateway): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $this->workspace->current()->paymentGatewayAccounts()->findOrFail($gateway)->delete();

        return back()->with('status', 'Payment gateway removed.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $data = $this->templateData($request, $school);
        DocumentTemplate::query()->create(['tenant_id' => $this->tenantId($school), 'school_id' => $school->getKey(), 'created_by' => $request->user()->getKey(), 'updated_by' => $request->user()->getKey(), 'code' => $data['code'], 'name' => $data['name'], 'type' => $data['type'], 'status' => 'active', 'content' => $data['content'], 'version' => 1]);

        return back()->with('status', 'Document template created.');
    }

    public function updateTemplate(Request $request, int $template): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $record = DocumentTemplate::query()->where('school_id', $school->getKey())->findOrFail($template);
        $data = $this->templateData($request, $school, $record->getKey());
        $record->update(['name' => $data['name'], 'type' => $data['type'], 'content' => $data['content'], 'status' => $data['status'], 'updated_by' => $request->user()->getKey(), 'version' => (int) $record->getAttribute('version') + 1]);

        return back()->with('status', 'Document template updated.');
    }

    public function storeCustomField(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        CustomFieldDefinition::query()->create(['tenant_id' => $this->tenantId($school), 'school_id' => $school->getKey(), ...$this->customFieldData($request, $school)]);

        return back()->with('status', 'Custom field created. It is available to student forms and validation.');
    }

    public function updateCustomField(Request $request, int $field): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $record = CustomFieldDefinition::query()->where('school_id', $school->getKey())->findOrFail($field);
        $record->update($this->customFieldData($request, $school, $record->getKey()));

        return back()->with('status', 'Custom field updated.');
    }

    public function destroyCustomField(Request $request, int $field): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        CustomFieldDefinition::query()->where('school_id', $this->workspace->current()->getKey())->findOrFail($field)->delete();

        return back()->with('status', 'Custom field removed.');
    }

    public function storeIntegration(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $data = $this->integrationData($request);
        $attributes = ['tenant_id' => $this->tenantId($school), ...$data];
        if ($attributes['credentials'] === []) {
            unset($attributes['credentials']);
        }
        if (blank($attributes['webhook_secret'])) {
            unset($attributes['webhook_secret']);
        }
        SchoolIntegration::query()->updateOrCreate(['school_id' => $school->getKey(), 'provider' => $data['provider'], 'name' => $data['name']], $attributes);

        return back()->with('status', 'Integration configuration saved.');
    }

    public function destroyIntegration(Request $request, int $integration): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        SchoolIntegration::query()->where('school_id', $this->workspace->current()->getKey())->findOrFail($integration)->delete();

        return back()->with('status', 'Integration removed.');
    }

    public function backup(Request $request, BackgroundTaskService $tasks): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        $school = $this->workspace->current();
        $task = $tasks->create('settings_backup', $request->user(), $this->tenantId($school), $school->getKey());
        RunSettingsBackupJob::dispatch($task->getKey())->afterCommit();

        return back()->with('status', 'Backup queued. Track its progress below.');
    }

    public function exportStudents(Request $request, BackgroundTaskService $tasks): RedirectResponse
    {
        $this->authorizeSettings($request, true);
        abort_unless($this->permissions->allowsAnyScope($request->user(), 'students.export'), 403, 'You do not have permission to export students.');
        $school = $this->workspace->current();
        $tenantId = $this->tenantId($school);
        $task = $tasks->create('students_export', $request->user(), $tenantId, $school->getKey(), $school->students()->count());
        ExportStudentsJob::dispatch($school->getKey(), null, null, null, $request->user()->getKey(), $task->getKey(), $tenantId)->afterCommit();

        return back()->with('status', 'Student export queued. Download it from the task list when it completes.');
    }

    public function webhook(Request $request, int $school, int $integration): JsonResponse
    {
        $record = SchoolIntegration::query()->withoutGlobalScopes()->where('school_id', $school)->whereKey($integration)->where('is_active', true)->firstOrFail();
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-Integration-Signature', '');
        $webhookSecret = (string) $record->getAttribute('webhook_secret');
        $expected = hash_hmac('sha256', $rawPayload, $webhookSecret);
        $providedSignature = preg_replace('/^sha256=/', '', $signature) ?? '';
        abort_unless($webhookSecret !== '' && $providedSignature !== '' && hash_equals($expected, $providedSignature), 422, 'Webhook signature verification failed.');
        $payload = $request->json()->all();
        abort_unless(is_array($payload) && $payload !== [], 422, 'Webhook payload must be a non-empty JSON object.');
        $eventType = (string) data_get($payload, 'type', data_get($payload, 'event', ''));
        $allowedEvents = $record->getAttribute('events') ?? [];
        abort_unless($allowedEvents === [] || in_array($eventType, $allowedEvents, true), 422, 'This event is not enabled for the integration.');
        $event = IntegrationWebhookEvent::query()->withoutGlobalScopes()->firstOrCreate(['school_integration_id' => $record->getKey(), 'event_id' => (string) $request->header('X-Event-ID', Str::uuid())], ['tenant_id' => $record->getAttribute('tenant_id'), 'school_id' => $record->getAttribute('school_id'), 'event_type' => $eventType ?: null, 'signature' => $signature, 'payload' => $payload, 'status' => 'received', 'attempts' => 1, 'received_at' => now()]);

        return response()->json(['data' => ['event_id' => $event->getAttribute('event_id'), 'status' => $event->getAttribute('status')]]);
    }

    /** @return array<string, mixed> */
    private function dataManagement(Request $request, School $school): array
    {
        $backups = [];
        try {
            $disk = Storage::disk((string) config('backup.disk', 'local'));
            foreach ($disk->files(trim((string) config('backup.path', 'backups'), '/')) as $path) {
                if (Str::endsWith($path, ['.gz', '.sha256'])) {
                    $backups[] = ['path' => $path, 'size' => $disk->size($path), 'updated' => $disk->lastModified($path)];
                }
            }
            usort($backups, fn (array $left, array $right): int => $right['updated'] <=> $left['updated']);
        } catch (Throwable) {
        }

        return ['imports' => $school->exists ? ImportBatch::query()->where('user_id', $request->user()->getKey())->latest()->limit(10)->get() : collect(), 'tasks' => $school->exists ? BackgroundTask::query()->where('school_id', $school->getKey())->latest()->limit(10)->get() : collect(), 'backups' => $backups];
    }

    /** @return array{code: string, name: string, type: string, status: string, content: array<string, string>} */
    private function templateData(Request $request, School $school, ?int $ignore = null): array
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('document_templates', 'code')->where('school_id', $school->getKey())->ignore($ignore)], 'name' => ['required', 'string', 'max:150'], 'type' => ['required', 'in:certificate,id-card,receipt,payslip'], 'status' => ['sometimes', 'in:draft,active,archived'], 'content.title' => ['required', 'string', 'max:180'], 'content.body' => ['nullable', 'string', 'max:10000'], 'content.footer' => ['nullable', 'string', 'max:500']]);

        return ['code' => $data['code'], 'name' => $data['name'], 'type' => $data['type'], 'status' => $data['status'] ?? 'active', 'content' => $data['content']];
    }

    /** @return array<string, mixed> */
    private function customFieldData(Request $request, School $school, ?int $ignore = null): array
    {
        $data = $request->validate(['entity' => ['required', 'in:student,employee,invoice'], 'key' => ['required', 'string', 'max:80', 'alpha_dash'], 'label' => ['required', 'string', 'max:150'], 'field_type' => ['required', 'in:text,number,date,boolean,select'], 'options' => ['nullable', 'string', 'max:3000'], 'is_required' => ['sometimes', 'boolean'], 'is_active' => ['sometimes', 'boolean'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535']]);
        $query = CustomFieldDefinition::query()->where('school_id', $school->getKey())->where('entity', $data['entity'])->where('key', $data['key']);
        if ($ignore !== null) {
            $query->where('id', '!=', $ignore);
        }
        abort_if($query->exists(), 422, 'A field with this key already exists for the selected entity.');
        $options = collect(preg_split('/\r?\n|,/', (string) ($data['options'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->mapWithKeys(fn (string $value): array => [trim($value) => trim($value)])->all();

        return [...$data, 'options' => $data['field_type'] === 'select' ? $options : null, 'is_required' => $request->boolean('is_required'), 'is_active' => $request->boolean('is_active', true)];
    }

    /** @return array<string, mixed> */
    private function integrationData(Request $request): array
    {
        $data = $request->validate(['provider' => ['required', 'string', 'max:60', 'alpha_dash'], 'name' => ['required', 'string', 'max:120'], 'api_key' => ['nullable', 'string', 'max:500'], 'api_secret' => ['nullable', 'string', 'max:500'], 'endpoint_url' => ['nullable', 'url', 'max:500'], 'webhook_secret' => ['nullable', 'string', 'max:500'], 'events' => ['nullable', 'string', 'max:2000'], 'is_active' => ['sometimes', 'boolean']]);

        return ['credentials' => array_filter(['api_key' => $data['api_key'] ?? null, 'api_secret' => $data['api_secret'] ?? null]), 'settings' => ['endpoint_url' => $data['endpoint_url'] ?? null], 'webhook_secret' => $data['webhook_secret'] ?? null, 'events' => collect(preg_split('/\r?\n|,/', (string) ($data['events'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->map(fn (string $event): string => trim($event))->filter()->values()->all(), 'provider' => $data['provider'], 'name' => $data['name'], 'is_active' => $request->boolean('is_active', true)];
    }

    private function authorizeSettings(Request $request, bool $write): void
    {
        abort_unless($request->user(), 401);
        abort_unless($this->permissions->allowsAnyScope($request->user(), $write ? 'settings.update' : 'settings.view'), 403, 'Permission denied.');
    }

    private function tenantId(School $school): ?int
    {
        $tenantId = $school->getAttribute('tenant_id');

        return $tenantId === null ? null : (int) $tenantId;
    }
}
