<?php

namespace App\Http\Controllers;

use App\Jobs\BulkWorkspaceRecordsJob;
use App\Jobs\ImportWorkspaceRecordsJob;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\AuthorizationService;
use App\Services\BackgroundTaskService;
use App\Services\Operations\ScreenDataService;
use App\Services\Operations\ScreenRowsService;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\SchoolAdmin\SchoolConfigurationService;
use App\Services\SchoolAdmin\SettingsService;
use App\Services\SubscriptionService;
use App\Support\OperationsRegistry;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OperationsController extends Controller
{
    /** @var array<string, string> Roles an admin may invite into a school workspace. */
    private const STAFF_ROLES = [
        'teacher' => 'Teacher',
        'principal' => 'Principal',
        'accountant' => 'Accountant',
        'hr' => 'HR',
        'librarian' => 'Librarian',
        'transport_manager' => 'Transport manager',
    ];

    /** @var array<string, string> */
    private const GRADING_OPTIONS = [
        'marks' => 'Marks',
        'grades' => 'Grades',
        'percentage' => 'Percentage',
        'letter' => 'Letter grades',
        'gpa' => 'GPA',
    ];

    /** @var array<string, string> */
    private const PROMOTION_OPTIONS = [
        'manual' => 'Manual approval',
        'automatic' => 'Automatic',
    ];

    /** @var array<string, string> */
    private const LANGUAGE_OPTIONS = [
        'en' => 'English',
        'si' => 'සිංහල',
        'ta' => 'தமிழ்',
    ];

    /** @var array<string, string> */
    private const NOTIFICATION_CHANNELS = [
        'email' => 'Email',
        'sms' => 'SMS',
        'push' => 'Push notifications',
        'whatsapp' => 'WhatsApp',
    ];

    /** Maximum entries per homepage content group, shared by form and public page. */
    private const HOMEPAGE_LIMITS = ['testimonials' => 3, 'faqs' => 4, 'admissions_timeline' => 4];

    /** @var array<string, string> */
    private const CREATE_ACTION_ROUTES = [
        'communication|announcements' => 'school-admin.communication.announcements.store',
        'communication|compose' => 'school-admin.communication.messages.store',
        'events|create-event' => 'school-admin.events.events.store',
        'front-office|visitors' => 'school-admin.front-office.visitor-passes.store',
        'health|student-profile' => 'school-admin.health.medical-records.store',
        'help-desk|tickets' => 'school-admin.help-desk.tickets.store',
        'help-desk|create-ticket' => 'school-admin.help-desk.tickets.store',
        'hostel|allocation' => 'school-admin.hostel.allocations.store',
        'hr|create-employee' => 'school-admin.users.store',
        'hr|designations' => 'school-admin.hr.designations.store',
        'inventory|items' => 'school-admin.inventory.items.store',
        'library|catalogue' => 'school-admin.library.books.store',
        'library|add-book' => 'school-admin.library.books.store',
        'library|issue' => 'school-admin.library.loans.issue',
        'payroll|salary-structure' => 'school-admin.payroll.structures.store',
    ];

    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly PermissionService $permissions,
        private readonly RoleService $roles,
        private readonly SettingsService $settings,
        private readonly ScreenDataService $screenData,
        private readonly ScreenRowsService $screenRows,
    ) {}

    public static function modules(): array
    {
        return OperationsRegistry::modules();
    }

    public function index(Request $request, string $module): View|RedirectResponse
    {
        // Unified /{module} dispatcher: platform modules and school
        // operations modules share one clean URL space, told apart by
        // ?workspace=platform. Platform-only modules always render the
        // platform module; `settings` exists in both workspaces, so it
        // follows the workspace parameter (bare visits by platform users
        // from platform links stay in the platform workspace).
        $inOperations = in_array($module, self::modules(), true);
        $inPlatform = in_array($module, SuperAdminController::modules(), true);
        $workspace = $request->query('workspace');
        $user = $request->user();
        $platformAccess = $user && $this->permissions->hasPlatformAccess($user);
        $platformRequested = $workspace === 'platform'
            || (($workspace === null || $workspace === '') && $platformAccess);

        if ($inPlatform && (! $inOperations || $platformRequested)) {
            if (! $platformAccess) {
                if ($user) {
                    abort(403);
                }

                return redirect()->route('login', ['module' => 'platform']);
            }

            $authorization = app(AuthorizationService::class);
            foreach ($authorization->platformModulePermissions($module, $request) as $permission) {
                abort_unless($authorization->allowsPlatform($user, $permission), 403, 'Permission denied.');
            }

            return app(SuperAdminController::class)->show($request, $module);
        }

        return $this->render($module, $this->moduleConfig($module)['default']);
    }

    public function show(string $module, string $screen): View|RedirectResponse
    {
        if ($module === 'settings' && in_array($screen, ['payment', 'documents', 'custom-fields', 'subscription', 'data-management', 'integrations'], true)) {
            return redirect()->route('school-admin.settings.workflow', ['screen' => $screen]);
        }

        if ($module === 'settings' && $screen === 'roles-permissions') {
            $user = auth()->user();
            $target = $user instanceof User && $this->permissions->allowsAnyScopeForAction($user, __CLASS__.'::show / roles view')
                ? 'roles'
                : 'permissions';
            abort_unless($user instanceof User && $this->permissions->allowsAnyScope($user, $target.'.view'), 403, 'Permission denied.');

            return redirect()->route('school-admin.operations.screen', ['module' => 'settings', 'screen' => $target]);
        }

        return $this->render($module, $screen);
    }

    public function showBranch(int $branch): View
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before viewing a branch.');

        $record = $school->branches()->withCount('students')->findOrFail($branch);

        return view('operations.branch', [
            'school' => $school,
            'branch' => $record,
        ]);
    }

    public function showUser(int $user): View
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before viewing a user.');

        $record = $school->users()->with(['department', 'designation'])->findOrFail($user);
        $viewer = auth()->user();
        $roleData = $this->roleData($school);

        return view('operations.user', [
            'school' => $school,
            'user' => $record,
            'roles' => $roleData['roles'],
            'canAssignRoles' => $viewer instanceof User
                && $this->permissions->allowsForAction($viewer, __CLASS__.'::assignUserRoles / users assign roles'),
            'canManageStatus' => $viewer instanceof User
                && $this->permissions->allowsForAction($viewer, __CLASS__.'::updateUserStatus / settings update')
                && ! $viewer->is($record)
                && ($record->role !== 'school_admin' || $permissionService->hasPlatformAccess($viewer)),
        ]);
    }

    public function storeRecord(Request $request, string $module, string $screen, AuditService $audit): RedirectResponse
    {
        $this->authorizeRecordAction($request, $module, 'create');
        $this->moduleConfig($module)['screens'][$screen] ?? abort(404);
        abort_unless($this->usesGenericRecords($module, $screen), 404);
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before creating a record.');
        $data = $this->validateRecord($request);
        $record = $school->workspaceRecords()->create([...$data, 'module' => $module, 'screen' => $screen, 'created_by' => $request->user()->getKey()]);
        $audit->record($school, 'workspace.record.created', WorkspaceRecord::class, $record->getKey(), ['module' => $module, 'screen' => $screen]);

        return back()->with('status', 'Record created successfully.');
    }

    public function importRecords(Request $request, string $module, string $screen, AuditService $audit): RedirectResponse
    {
        $this->authorizeRecordAction($request, $module, 'create');
        $this->moduleConfig($module)['screens'][$screen] ?? abort(404);
        abort_unless($this->usesGenericRecords($module, $screen), 404);
        $school = $this->workspace->current();
        $data = $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv,txt']]);
        $handle = fopen($data['file']->getRealPath(), 'rb');
        abort_unless(is_resource($handle), 422, 'The import file could not be read.');
        $headers = fgetcsv($handle);
        $headers = is_array($headers) ? array_map(fn ($header): string => str($header)->trim()->lower()->replace(' ', '_')->toString(), $headers) : [];
        abort_unless(in_array('name', $headers, true), 422, 'The CSV must contain a name column.');
        if (! app()->environment('testing') && config('queue.default') !== 'sync') {
            $total = 0;
            while (($values = fgetcsv($handle)) !== false) {
                if (count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) > 0) {
                    $total++;
                }
            }
            $path = $data['file']->store('background-tasks/'.$school->tenant_id, 'local');
            abort_unless(is_string($path), 500, 'The import file could not be stored for background processing.');
            $task = app(BackgroundTaskService::class)->create('workspace_import', $request->user(), $school->tenant_id, $school->getKey(), $total);
            ImportWorkspaceRecordsJob::dispatch($school->getKey(), $module, $screen, $path, $headers, $request->user()->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();
            fclose($handle);

            return back()->with('status', 'Import queued. Track its progress from the background tasks panel.');
        }

        $imported = 0;

        DB::transaction(function () use ($handle, $headers, $school, $module, $screen, $request, &$imported): void {
            while (($values = fgetcsv($handle)) !== false) {
                if (count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                $row = array_pad($values, count($headers), null);
                $record = array_combine($headers, array_slice($row, 0, count($headers)));
                if (! is_array($record)) {
                    continue;
                }
                $validated = validator($record, [
                    'name' => ['required', 'string', 'max:180'],
                    'detail' => ['nullable', 'string', 'max:255'],
                    'owner' => ['nullable', 'string', 'max:180'],
                    'effective_date' => ['nullable', 'date'],
                    'status' => ['nullable', Rule::in($this->recordStatuses())],
                    'notes' => ['nullable', 'string', 'max:5000'],
                ])->validate();
                $school->workspaceRecords()->create([
                    ...$validated,
                    'module' => $module,
                    'screen' => $screen,
                    'status' => $validated['status'] ?? 'draft',
                    'created_by' => $request->user()->getKey(),
                ]);
                $imported++;
            }
        });
        fclose($handle);
        $audit->record($school, 'workspace.records.imported', WorkspaceRecord::class, null, ['module' => $module, 'screen' => $screen, 'count' => $imported]);

        return back()->with('status', $imported.' record(s) imported successfully.');
    }

    public function updateRecord(Request $request, string $module, string $screen, int $record, AuditService $audit): RedirectResponse
    {
        $this->authorizeRecordAction($request, $module, 'update');
        $this->moduleConfig($module)['screens'][$screen] ?? abort(404);
        abort_unless($this->usesGenericRecords($module, $screen), 404);
        $school = $this->workspace->current();
        $workspaceRecord = $school->workspaceRecords()->where('module', $module)->where('screen', $screen)->findOrFail($record);
        $workspaceRecord->update($this->validateRecord($request));
        $audit->record($school, 'workspace.record.updated', WorkspaceRecord::class, $workspaceRecord->getKey(), ['module' => $module, 'screen' => $screen]);

        return back()->with('status', 'Record updated successfully.');
    }

    public function destroyRecord(Request $request, string $module, string $screen, int $record, AuditService $audit): RedirectResponse
    {
        $this->authorizeRecordAction($request, $module, 'delete');
        $this->moduleConfig($module)['screens'][$screen] ?? abort(404);
        abort_unless($this->usesGenericRecords($module, $screen), 404);
        $school = $this->workspace->current();
        $workspaceRecord = $school->workspaceRecords()->where('module', $module)->where('screen', $screen)->findOrFail($record);
        $workspaceRecord->delete();
        $audit->record($school, 'workspace.record.deleted', WorkspaceRecord::class, $record, ['module' => $module, 'screen' => $screen]);

        return back()->with('status', 'Record deleted successfully.');
    }

    public function bulkRecords(Request $request, string $module, string $screen, AuditService $audit): RedirectResponse
    {
        $action = $request->input('action');
        $this->authorizeRecordAction($request, $module, $action === 'delete' ? 'delete' : 'update');
        $this->moduleConfig($module)['screens'][$screen] ?? abort(404);
        abort_unless($this->usesGenericRecords($module, $screen), 404);
        $school = $this->workspace->current();
        $data = $request->validate([
            'action' => ['required', Rule::in(['delete', 'status'])],
            'status' => ['required_if:action,status', Rule::in($this->recordStatuses())],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        $query = $school->workspaceRecords()->where('module', $module)->where('screen', $screen)->whereIn('id', $data['ids']);
        $count = $query->count();
        if (! app()->environment('testing') && config('queue.default') !== 'sync') {
            $task = app(BackgroundTaskService::class)->create('workspace_bulk', $request->user(), $school->tenant_id, $school->getKey(), $count);
            BulkWorkspaceRecordsJob::dispatch($school->getKey(), $module, $screen, $data['action'], $data['status'] ?? null, array_map('intval', $data['ids']), $request->user()->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

            return back()->with('status', 'Bulk action queued. Track its progress from the background tasks panel.');
        }

        if ($data['action'] === 'delete') {
            $query->delete();
        } else {
            $query->update(['status' => $data['status']]);
        }
        $audit->record($school, 'workspace.records.bulk_updated', WorkspaceRecord::class, null, ['module' => $module, 'screen' => $screen, 'action' => $data['action'], 'count' => $count]);

        return back()->with('status', $count.' record(s) updated successfully.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::storeUser / users invite');
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before creating users.');
        $tenant = Tenant::query()->findOrFail($school->tenant_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::STAFF_ROLES))],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            'return_to' => ['nullable', Rule::in(['settings', 'hr'])],
        ]);

        DB::transaction(function () use ($data, $school, $tenant, $request): void {
            $user = $school->users()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'department_id' => $data['department_id'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]);
            TenantMembership::query()->create(['tenant_id' => $tenant->getKey(), 'user_id' => $user->getKey(), 'role' => $data['role'], 'status' => 'active']);
            $role = Role::query()->withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', $data['role'])->firstOrFail();
            $this->roles->assign($tenant, $user, [$role->id], $request->user());
        });

        $destination = ($data['return_to'] ?? 'settings') === 'hr'
            ? ['module' => 'hr', 'screen' => 'employee-list']
            : ['module' => 'settings', 'screen' => 'users'];

        return redirect()->route('school-admin.operations.screen', $destination)->with('status', 'User account created. Share the login details securely.');
    }

    public function storeBranch(Request $request, AuditService $audit, SubscriptionService $subscriptions): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::storeBranch / settings update');
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before creating a branch.');
        $tenant = Tenant::query()->findOrFail($school->tenant_id);
        $subscriptions->assertWithinLimit($tenant, 'branches', Branch::query()->whereIn('school_id', $tenant->schools()->pluck('id'))->count());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('branches', 'code')->where('school_id', $school->getKey())],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $branch = $school->branches()->create([...$data, 'code' => strtoupper($data['code'])]);
        $audit->record($school, 'branch.created', Branch::class, $branch->getKey());

        return back()->with('status', 'Branch created successfully.');
    }

    public function updateBranch(Request $request, int $branch, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateBranch / settings update');
        $school = $this->workspace->current();
        $record = $school->branches()->findOrFail($branch);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('branches', 'code')->where('school_id', $school->getKey())->ignore($record->getKey())],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);
        $record->update([...$data, 'code' => strtoupper($data['code'])]);
        $audit->record($school, 'branch.updated', Branch::class, $record->getKey());

        return back()->with('status', 'Branch updated successfully.');
    }

    public function destroyBranch(Request $request, int $branch, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::destroyBranch / settings update');
        $school = $this->workspace->current();
        $record = $school->branches()->findOrFail($branch);
        abort_if($record->students()->exists(), 422, 'Move the branch students before deleting this branch.');
        $record->delete();
        $audit->record($school, 'branch.deleted', Branch::class, $branch);

        return back()->with('status', 'Branch deleted successfully.');
    }

    public function storeDepartment(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::storeDepartment / settings update');
        $school = $this->workspace->current();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('departments', 'code')->where('school_id', $school->getKey())],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $department = $school->departments()->create([...$data, 'code' => strtoupper($data['code'])]);
        $audit->record($school, 'department.created', Department::class, $department->getKey());

        return back()->with('status', 'Department created successfully.');
    }

    public function updateDepartment(Request $request, int $department, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateDepartment / settings update');
        $school = $this->workspace->current();
        $record = $school->departments()->findOrFail($department);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('departments', 'code')->where('school_id', $school->getKey())->ignore($record->getKey())],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $record->update([...$data, 'code' => strtoupper($data['code'])]);
        $audit->record($school, 'department.updated', Department::class, $record->getKey());

        return back()->with('status', 'Department updated successfully.');
    }

    public function destroyDepartment(Request $request, int $department, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::destroyDepartment / settings update');
        $school = $this->workspace->current();
        $record = $school->departments()->findOrFail($department);
        abort_if($record->users()->exists(), 422, 'Move employees out of this department before deleting it.');
        $record->delete();
        $audit->record($school, 'department.deleted', Department::class, $department);

        return back()->with('status', 'Department deleted successfully.');
    }

    public function updateSchoolProfile(Request $request, SettingsService $settings, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateSchoolProfile / settings update');
        $school = $this->workspace->current();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'string', 'size:3'],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        $school->update($data);
        $settings->update($school, [
            ['key' => 'profile.name', 'value' => $data['name']],
            ['key' => 'profile.address', 'value' => $data['address']],
            ['key' => 'profile.phone', 'value' => $data['phone']],
            ['key' => 'profile.email', 'value' => $data['email']],
            ['key' => 'general.timezone', 'value' => $data['timezone']],
            ['key' => 'general.currency', 'value' => strtoupper($data['currency'])],
        ]);
        $audit->record($school, 'school.profile.updated', $school::class, $school->getKey());

        return back()->with('status', 'School profile updated successfully.');
    }

    public function updateBranding(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateBranding / settings update');
        $school = $this->workspace->current();
        $data = $request->validate([
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'hero_title' => ['nullable', 'string', 'max:180'],
            'hero_description' => ['nullable', 'string', 'max:500'],
            'about_description' => ['nullable', 'string', 'max:1000'],
            'admissions_open' => ['nullable', 'boolean'],
            'admissions_note' => ['nullable', 'string', 'max:300'],
            'testimonials' => ['nullable', 'array', 'max:3'],
            'testimonials.*' => ['array'],
            'testimonials.*.quote' => ['nullable', 'string', 'max:500'],
            'testimonials.*.name' => ['nullable', 'string', 'max:120'],
            'testimonials.*.role' => ['nullable', 'string', 'max:120'],
            'faqs' => ['nullable', 'array', 'max:4'],
            'faqs.*' => ['array'],
            'faqs.*.question' => ['nullable', 'string', 'max:180'],
            'faqs.*.answer' => ['nullable', 'string', 'max:500'],
            'admissions_timeline' => ['nullable', 'array', 'max:4'],
            'admissions_timeline.*' => ['array'],
            'admissions_timeline.*.title' => ['nullable', 'string', 'max:120'],
            'admissions_timeline.*.date' => ['nullable', 'string', 'max:80'],
            'admissions_timeline.*.description' => ['nullable', 'string', 'max:240'],
            'open_house_title' => ['nullable', 'string', 'max:120'],
            'open_house_date' => ['nullable', 'date'],
            'open_house_note' => ['nullable', 'string', 'max:240'],
        ]);
        $brandingData = collect($data)->only(['primary_color', 'secondary_color'])->all();
        $existingSettings = is_array($school->branding?->settings) ? $school->branding->settings : [];
        $brandingData['settings'] = $this->homepageSettings($data, $existingSettings);
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('school-branding/'.$school->getKey(), 'public');
            $brandingData['logo_path'] = $path;
            $school->update(['logo_path' => $path]);
        }
        $school->branding()->updateOrCreate([], $brandingData);
        $this->settings->update($school, [
            ['key' => 'branding.primary_color', 'value' => $data['primary_color']],
            ['key' => 'branding.secondary_color', 'value' => $data['secondary_color']],
        ]);
        $audit->record($school, 'school.branding.updated', $school::class, $school->getKey());

        return back()->with('status', 'School branding updated successfully.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $existingSettings
     * @return array<string, mixed>
     */
    private function homepageSettings(array $data, array $existingSettings): array
    {
        $settings = $existingSettings;
        $simpleKeys = ['tagline', 'hero_title', 'hero_description', 'about_description', 'admissions_note'];

        foreach ($simpleKeys as $key) {
            if (array_key_exists($key, $data)) {
                $settings[$key] = trim((string) ($data[$key] ?? ''));
            }
        }

        if (array_key_exists('admissions_open', $data)) {
            $settings['admissions_open'] = (bool) $data['admissions_open'];
        }

        if (array_key_exists('testimonials', $data)) {
            $settings['testimonials'] = collect($data['testimonials'] ?? [])
                ->filter(fn (array $testimonial): bool => trim((string) ($testimonial['quote'] ?? '')) !== '')
                ->map(fn (array $testimonial): array => [
                    'quote' => trim((string) ($testimonial['quote'] ?? '')),
                    'name' => trim((string) ($testimonial['name'] ?? '')),
                    'role' => trim((string) ($testimonial['role'] ?? '')),
                ])
                ->values()
                ->all();
        }

        if (array_key_exists('faqs', $data)) {
            $settings['faqs'] = collect($data['faqs'] ?? [])
                ->filter(fn (array $faq): bool => trim((string) ($faq['question'] ?? '')) !== '')
                ->map(fn (array $faq): array => [
                    'question' => trim((string) ($faq['question'] ?? '')),
                    'answer' => trim((string) ($faq['answer'] ?? '')),
                ])
                ->values()
                ->all();
        }

        if (array_key_exists('admissions_timeline', $data)) {
            $settings['admissions_timeline'] = collect($data['admissions_timeline'] ?? [])
                ->filter(fn (array $timelineStep): bool => trim((string) ($timelineStep['title'] ?? '')) !== '')
                ->map(fn (array $timelineStep): array => [
                    'title' => trim((string) ($timelineStep['title'] ?? '')),
                    'date' => trim((string) ($timelineStep['date'] ?? '')),
                    'description' => trim((string) ($timelineStep['description'] ?? '')),
                ])
                ->values()
                ->all();
        }

        if (array_key_exists('open_house_title', $data) || array_key_exists('open_house_date', $data) || array_key_exists('open_house_note', $data)) {
            $openHouseTitle = trim((string) ($data['open_house_title'] ?? ''));
            $settings['open_house'] = $openHouseTitle === '' ? [] : [
                'title' => $openHouseTitle,
                'date' => trim((string) ($data['open_house_date'] ?? '')),
                'note' => trim((string) ($data['open_house_note'] ?? '')),
            ];
        }

        return $settings;
    }

    public function updateSchoolSettings(Request $request, string $screen, SettingsService $settings, SchoolConfigurationService $configuration, AuditService $audit): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateSchoolSettings / settings update');
        $school = $this->workspace->current();
        $rules = match ($screen) {
            'general' => ['timezone' => ['required', 'timezone'], 'language' => ['required', Rule::in(array_keys(self::LANGUAGE_OPTIONS))], 'currency' => ['required', 'string', 'size:3']],
            'notifications' => collect(array_keys(self::NOTIFICATION_CHANNELS))->mapWithKeys(fn (string $channel): array => [$channel => ['sometimes', 'boolean']])->all(),
            'security' => ['mfa_required' => ['sometimes', 'boolean'], 'session_timeout' => ['required', 'integer', 'min:15', 'max:1440']],
            'academic' => [
                'grading' => ['required', Rule::in(array_keys(self::GRADING_OPTIONS))],
                'promotion' => ['required', Rule::in(array_keys(self::PROMOTION_OPTIONS))],
                'curriculum' => ['required', Rule::in(SchoolConfigurationService::CURRICULUMS)],
                'working_days' => ['required', 'array', 'min:1', 'distinct'],
                'working_days.*' => ['integer', 'between:1,7'],
                'school_start_time' => ['required', 'date_format:H:i'],
                'school_end_time' => ['required', 'date_format:H:i', 'after:school_start_time'],
            ],
            default => abort(404),
        };
        $data = $request->validate($rules);
        if ($screen === 'academic') {
            $configuration->update($school, ['academic' => $data]);
        } else {
            $settings->update($school, collect($data)->map(fn ($value, $key): array => ['key' => $screen.'.'.$key, 'value' => $value])->values()->all());
        }
        $audit->record($school, 'settings.updated', $school::class, $school->getKey(), ['screen' => $screen, 'keys' => array_keys($data)]);

        return back()->with('status', ucfirst($screen).' settings updated successfully.');
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUserManagement($request, __CLASS__.'::updateUserStatus / settings update');
        $school = $this->workspace->current();
        abort_unless((int) $user->school_id === (int) $school->getKey(), 404);
        abort_if($request->user()->is($user), 422, 'You cannot disable your own account.');
        abort_if($user->role === 'school_admin' && ! $this->permissions->hasPlatformAccess($request->user()), 403);

        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        if (! $data['is_active'] && $user->role === 'school_admin') {
            $activeAdministrators = $school->users()->where('role', 'school_admin')->where('is_active', true)->count();
            abort_if($activeAdministrators <= 1, 422, 'The last active school administrator cannot be disabled.');
        }

        $user->update(['is_active' => $data['is_active']]);

        return back()->with('status', $data['is_active'] ? 'User account enabled.' : 'User account disabled.');
    }

    public function createRole(Request $request): RedirectResponse
    {
        abort_unless($this->permissions->allowsForAction($request->user(), __CLASS__.'::createRole / roles manage'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000']]);
        $this->roles->create(Tenant::query()->findOrFail($school->tenant_id), $data, $request->user());

        return back()->with('status', 'Role created successfully.');
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        abort_unless($this->permissions->allowsForAction($request->user(), __CLASS__.'::updateRolePermissions / roles manage'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        $tenant = Tenant::query()->findOrFail($school->tenant_id);
        $role = Role::query()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->getKey())->findOrFail($role->getKey());
        $data = $request->validate(['permissions' => ['present', 'array'], 'permissions.*' => ['required', 'string', 'distinct']]);
        $this->roles->syncPermissions($tenant, $role, $data['permissions'], $request->user());

        return back()->with('status', 'Role permissions updated.');
    }

    public function assignUserRoles(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->permissions->allowsForAction($request->user(), __CLASS__.'::assignUserRoles / users assign roles'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        abort_unless((int) $user->school_id === (int) $school->getKey(), 404);
        $tenant = Tenant::query()->findOrFail($school->tenant_id);
        $data = $request->validate(['roles' => ['required', 'array'], 'roles.*' => ['required', 'integer', 'distinct']]);
        $this->roles->assign($tenant, $user, $data['roles'], $request->user());

        return back()->with('status', 'User roles updated.');
    }

    private function render(string $module, string $screen): View
    {
        $config = $this->moduleConfig($module);
        abort_unless(isset($config['screens'][$screen]), 404);
        if ($module === 'settings' && $screen === 'users') {
            abort_unless(auth()->check(), 401);
            abort_unless(in_array(auth()->user()->role, ['school_admin', 'school_owner', 'super_admin', 'principal'], true), 403);
        }
        $school = $this->workspace->current();
        $rows = $this->rows($module, $screen, $school);

        $screenData = $this->screenData->data($module, $screen, $school);

        $columns = $module === 'settings' && $screen === 'users'
            ? [['key' => 'name', 'label' => 'Name'], ['key' => 'detail', 'label' => 'Email'], ['key' => 'owner', 'label' => 'Role'], ['key' => 'updated', 'label' => 'Last sign-in'], ['key' => 'status', 'label' => 'Account']]
            : $this->columns($module);

        $roleData = $module === 'settings' && in_array($screen, ['roles', 'permissions', 'users'], true) ? $this->roleData($school) : ['roles' => [], 'permissions' => []];
        $needsSettingsData = $module === 'settings';
        $departments = $needsSettingsData && $school->exists ? $school->departments()->orderBy('name')->get() : collect();
        $branding = $needsSettingsData && $school->exists ? $school->branding : null;
        $schoolSettings = $needsSettingsData && $school->exists
            ? $school->settings()->get()->mapWithKeys(fn ($setting): array => [$setting->key => $setting->value])->all()
            : [];

        $user = auth()->user();
        $canManageRoles = $user instanceof User && $this->permissions->allowsForAction($user, __CLASS__.'::render / roles manage');
        $canAssignRoles = $user instanceof User && $this->permissions->allowsForAction($user, __CLASS__.'::render / users assign roles');
        $canViewRoles = $user instanceof User && $this->permissions->allowsAnyScopeForAction($user, __CLASS__.'::render / roles view');
        $canViewPermissions = $user instanceof User && $this->permissions->allowsAnyScopeForAction($user, __CLASS__.'::render / permissions view');

        $recordStatuses = WorkspaceRecord::STATUSES;
        $rowStatusOptions = collect($rows instanceof Paginator ? $rows->items() : $rows)
            ->map(fn (array $row): string => strtolower(str_replace(' ', '_', (string) ($row['status'] ?? ''))))
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $status): array => [$status => ucfirst(str_replace('_', ' ', $status))])
            ->all();

        $homepageSettings = is_array($branding?->settings) ? $branding->settings : [];
        $homepageGroup = function (string $key) use ($homepageSettings): array {
            $values = is_array(data_get($homepageSettings, $key)) ? data_get($homepageSettings, $key) : [];

            return array_pad(array_slice($values, 0, self::HOMEPAGE_LIMITS[$key]), self::HOMEPAGE_LIMITS[$key], []);
        };

        $rowsTotals = $rows instanceof Paginator
            ? $this->screenRows->paginatedTotals($module, $screen, $school)
            : null;

        return view('operations.index', array_merge([
            'school' => $school,
            'module' => $module,
            'screen' => $screen,
            'moduleConfig' => $config,
            'screenConfig' => $config['screens'][$screen],
            'screenKind' => $config['screens'][$screen]['kind'] ?? 'list',
            'createActionRoute' => $this->createActionRoute($module, $screen),
            'stats' => $this->stats($module, $rows, $rowsTotals),
            'rowsTotal' => $rowsTotals[0] ?? ($rows instanceof Paginator ? $rows->total() : count($rows)),
            'columns' => $columns,
            'rows' => $rows,
            'fields' => $this->fields($module, $screen),
            'detailBlocks' => $this->detailBlocks($module, $screen, $rows),
            'reportCategories' => [],
            'reportFilters' => [],
            'settingsSections' => $this->settingsSections($canViewRoles, $canViewPermissions),
            'permissionMatrix' => [],
            'roles' => $roleData['roles'],
            'permissions' => $roleData['permissions'],
            'departments' => $departments,
            'branding' => $branding,
            'schoolSettings' => $schoolSettings,
            'curriculumOptions' => SchoolConfigurationService::CURRICULUMS,
            'workingDayOptions' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'],
            'configuredWorkingDays' => $schoolSettings['academic.working_days'] ?? [1, 2, 3, 4, 5],
            'schoolStartTime' => $schoolSettings['academic.school_start_time'] ?? '',
            'schoolEndTime' => $schoolSettings['academic.school_end_time'] ?? '',
            'canManageRoles' => $canManageRoles,
            'canViewRoles' => $canViewRoles,
            'canViewPermissions' => $canViewPermissions,
            'canAssignRoles' => $canAssignRoles,
            'genericCrud' => $this->usesGenericRecords($module, $screen),
            'recordStatuses' => $recordStatuses,
            'rowStatusOptions' => $rowStatusOptions,
            'staffRoles' => self::STAFF_ROLES,
            'gradingOptions' => self::GRADING_OPTIONS,
            'promotionOptions' => self::PROMOTION_OPTIONS,
            'languageOptions' => self::LANGUAGE_OPTIONS,
            'notificationChannels' => self::NOTIFICATION_CHANNELS,
            'gradingModel' => $schoolSettings['academic.grading'] ?? 'percentage',
            'promotionWorkflow' => $schoolSettings['academic.promotion'] ?? 'manual',
            'generalTimezone' => $schoolSettings['general.timezone'] ?? $school->timezone,
            'generalLanguage' => $schoolSettings['general.language'] ?? 'en',
            'generalCurrency' => $schoolSettings['general.currency'] ?? $school->currency,
            'mfaRequired' => (bool) ($schoolSettings['security.mfa_required'] ?? false),
            'sessionTimeout' => $schoolSettings['security.session_timeout'] ?? 480,
            'homepageSettings' => $homepageSettings,
            'homepageTestimonials' => $homepageGroup('testimonials'),
            'homepageFaqs' => $homepageGroup('faqs'),
            'homepageTimeline' => $homepageGroup('admissions_timeline'),
            'homepageOpenHouse' => is_array(data_get($homepageSettings, 'open_house')) ? data_get($homepageSettings, 'open_house') : [],
            'activeSidebarKey' => $module === 'payroll' ? 'hr' : $module,
        ], $screenData));
    }

    private function moduleConfig(string $module): array
    {
        return OperationsRegistry::moduleConfig($module);
    }

    private function createActionRoute(string $module, string $screen): ?string
    {
        $routeName = self::CREATE_ACTION_ROUTES[$module.'|'.$screen] ?? null;

        return $routeName === null ? null : route($routeName, [], false);
    }

    private function stats(string $module, array|Paginator $rows, ?array $totals = null): array
    {
        $labels = ['Total records', 'Active records', 'Pending records', 'Completed records'];
        $items = $rows instanceof Paginator ? collect($rows->items()) : collect($rows);
        $total = $totals[0] ?? ($rows instanceof Paginator ? $rows->total() : $items->count());
        $active = $totals[1] ?? $items->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['active', 'approved', 'recorded'], true))->count();
        $pending = $totals[2] ?? $items->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['pending', 'submitted', 'open'], true))->count();
        $completed = $totals[3] ?? $items->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['completed', 'paid', 'closed'], true))->count();
        $values = [$total, $active, $pending, $completed];

        return array_map(fn ($label, $index) => ['label' => $label, 'value' => (string) $values[$index], 'hint' => $total ? 'Calculated from live school records' : 'No records available', 'icon' => ['users', 'report', 'check', 'chart'][$index], 'tone' => ['indigo', 'green', 'orange', 'blue'][$index]], $labels, array_keys($labels));
    }

    private function rows(string $module, string $screen, $school): array|Paginator
    {
        return $this->screenRows->rows($module, $screen, $school);
    }

    private function columns(string $module): array
    {
        return OperationsRegistry::columns($module);
    }

    private function fields(string $module, string $screen): array
    {
        return OperationsRegistry::fields($module, $screen);
    }

    private function detailBlocks(string $module, string $screen, array|Paginator $rows): array
    {
        $record = $rows instanceof Paginator ? ($rows->items()[0] ?? null) : ($rows[0] ?? null);

        return OperationsRegistry::detailBlocks($module, $screen, is_array($record) ? $record : null);
    }

    private function usesGenericRecords(string $module, string $screen): bool
    {
        return OperationsRegistry::usesGenericRecords($module, $screen);
    }

    /**
     * @return list<string>
     */
    private function recordStatuses(): array
    {
        return OperationsRegistry::recordStatuses();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRecord(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'detail' => ['nullable', 'string', 'max:255'],
            'owner' => ['nullable', 'string', 'max:180'],
            'effective_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in($this->recordStatuses())],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function authorizeRecordAction(Request $request, string $module, string $action): void
    {
        abort_unless($request->user(), 401);
        $permission = 'Record '.$module.' / '.$action;
        abort_unless($this->permissions->allowsAnyScopeForAction($request->user(), $permission), 403, 'Permission denied.');
    }

    private function settingsSections(bool $canViewRoles = true, bool $canViewPermissions = true): array
    {
        $sections = [
            ['key' => 'profile', 'title' => 'School profile', 'description' => 'Contact details, address and operating timezone.', 'status' => 'Configured', 'icon' => 'school'],
            ['key' => 'branding', 'title' => 'Branding', 'description' => 'Logo and workspace colours used across portals.', 'status' => 'Configured', 'icon' => 'settings'],
            ['key' => 'branches', 'title' => 'Branches', 'description' => 'Create and maintain school branches.', 'status' => 'Live', 'icon' => 'branch'],
            ['key' => 'academic', 'title' => 'Academic settings', 'description' => 'Grading and promotion rules for the school.', 'status' => 'Live', 'icon' => 'book'],
            ['key' => 'general', 'title' => 'General settings', 'description' => 'Language, timezone and currency defaults.', 'status' => 'Live', 'icon' => 'settings'],
            ['key' => 'notifications', 'title' => 'Notification settings', 'description' => 'Choose the channels used for school notices.', 'status' => 'Live', 'icon' => 'bell'],
            ['key' => 'security', 'title' => 'Security', 'description' => 'MFA and session protection defaults.', 'status' => 'Live', 'icon' => 'shield'],
        ];

        if ($canViewRoles) {
            $sections[] = ['key' => 'roles', 'title' => 'Roles', 'description' => 'Manage workspace roles and who is assigned to them.', 'status' => 'Protected', 'icon' => 'users'];
        }
        if ($canViewPermissions) {
            $sections[] = ['key' => 'permissions', 'title' => 'Permissions', 'description' => 'Manage module permissions granted to each role.', 'status' => 'Protected', 'icon' => 'shield'];
        }

        $sections[] = ['key' => 'users', 'title' => 'User management', 'description' => 'Invite and manage staff workspace accounts.', 'status' => 'Live', 'icon' => 'users'];
        $sections[] = ['key' => 'payment', 'title' => 'Payment settings', 'description' => 'Configure gateways and signed payment callbacks.', 'status' => 'Live', 'icon' => 'credit-card'];
        $sections[] = ['key' => 'documents', 'title' => 'Document templates', 'description' => 'Version templates for certificates, receipts, and payslips.', 'status' => 'Live', 'icon' => 'document'];
        $sections[] = ['key' => 'custom-fields', 'title' => 'Custom fields', 'description' => 'Define typed fields for student, employee, and invoice records.', 'status' => 'Live', 'icon' => 'settings'];
        $sections[] = ['key' => 'subscription', 'title' => 'Subscription', 'description' => 'Review plan entitlements, features, and usage limits.', 'status' => 'Live', 'icon' => 'chart'];
        $sections[] = ['key' => 'data-management', 'title' => 'Data management', 'description' => 'Queue imports, exports, backups, and review background tasks.', 'status' => 'Protected', 'icon' => 'download'];
        $sections[] = ['key' => 'integrations', 'title' => 'Integrations', 'description' => 'Manage external connections and signed webhook events.', 'status' => 'Protected', 'icon' => 'link'];
        $sections[] = ['key' => 'audit-logs', 'title' => 'Audit logs', 'description' => 'Review configuration and access changes.', 'status' => 'Recorded', 'icon' => 'report'];

        return $sections;
    }

    private function roleData($school): array
    {
        if (! $school->exists || ! $school->tenant_id) {
            return ['roles' => [], 'permissions' => []];
        }

        return [
            'roles' => Role::query()->withoutGlobalScope(TenantScope::class)->where(fn ($query) => $query->where('tenant_id', $school->tenant_id)->orWhereNull('tenant_id'))->with('permissions')->orderBy('name')->get(),
            'permissions' => Permission::query()->orderBy('module')->orderBy('action')->get(),
        ];
    }

    private function authorizeUserManagement(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $hasManagementRole = collect(['school_admin', 'school_owner', 'super_admin'])
            ->contains(fn (string $role): bool => $this->permissions->hasRoleForTenant($user, $role));

        abort_unless($hasManagementRole, 403);
        abort_unless($this->permissions->allowsForAction($user, $permission), 403, 'Permission denied.');
    }
}
