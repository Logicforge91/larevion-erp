<?php

namespace App\Http\Controllers;

use App\Models\AcademicHoliday;
use App\Models\AdmissionEnquiry;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\Branch;
use App\Models\Certificate;
use App\Models\ClinicVisit;
use App\Models\CommunicationMessage;
use App\Models\CorrespondenceRecord;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DocumentTemplate;
use App\Models\EmergencyContact;
use App\Models\EmployeeCertification;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\EventParticipant;
use App\Models\FeeInvoice;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\GoodsReceipt;
use App\Models\HealthIncident;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelLeaveRequest;
use App\Models\HostelRoom;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\MessMenu;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Permission;
use App\Models\PickupChangeRequest;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\RouteStop;
use App\Models\SalaryStructure;
use App\Models\SchoolAsset;
use App\Models\SchoolEvent;
use App\Models\Scopes\TenantScope;
use App\Models\StockMovement;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Models\StudentTransportAllocation;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Models\VisitorPass;
use App\Models\WorkspaceRecord;
use App\Services\CommunicationService;
use App\Services\LibraryService;
use App\Services\PayrollService;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\SchoolAdmin\SchoolConfigurationService;
use App\Services\SchoolAdmin\SettingsService;
use App\Services\SubscriptionService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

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

    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public static function modules(): array
    {
        return ['front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms', 'communication', 'health', 'events', 'certificates', 'id-cards', 'reports', 'help-desk', 'settings'];
    }

    public function index(string $module): View
    {
        return $this->render($module, $this->moduleConfig($module)['default']);
    }

    public function show(string $module, string $screen): View|RedirectResponse
    {
        if ($module === 'settings' && $screen === 'roles-permissions') {
            $user = auth()->user();
            $permissions = app(PermissionService::class);
            $target = $user instanceof User && $permissions->allowsAnyScopeForAction($user, __CLASS__.'::show / roles view')
                ? 'roles'
                : 'permissions';
            abort_unless($user instanceof User && $permissions->allowsAnyScope($user, $target.'.view'), 403, 'Permission denied.');

            return redirect()->route('school-admin.operations.screen', ['module' => 'settings', 'screen' => $target]);
        }

        return $this->render($module, $screen);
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
            TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $data['role'], 'status' => 'active']);
            $role = Role::query()->withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', $data['role'])->firstOrFail();
            app(RoleService::class)->assign($tenant, $user, [$role->id], $request->user());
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
        $settings = app(SettingsService::class);
        $settings->update($school, [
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
        abort_if($user->role === 'school_admin' && ! app(PermissionService::class)->hasPlatformAccess($request->user()), 403);

        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        if (! $data['is_active'] && $user->role === 'school_admin') {
            $activeAdministrators = $school->users()->where('role', 'school_admin')->where('is_active', true)->count();
            abort_if($activeAdministrators <= 1, 422, 'The last active school administrator cannot be disabled.');
        }

        $user->update(['is_active' => $data['is_active']]);

        return back()->with('status', $data['is_active'] ? 'User account enabled.' : 'User account disabled.');
    }

    public function createRole(Request $request, RoleService $roles): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::createRole / roles manage'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000']]);
        $roles->create(Tenant::query()->findOrFail($school->tenant_id), $data, $request->user());

        return back()->with('status', 'Role created successfully.');
    }

    public function updateRolePermissions(Request $request, Role $role, RoleService $roles): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::updateRolePermissions / roles manage'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        $tenant = Tenant::query()->findOrFail($school->tenant_id);
        $role = Role::query()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->findOrFail($role->getKey());
        $data = $request->validate(['permissions' => ['present', 'array'], 'permissions.*' => ['required', 'string', 'distinct']]);
        $roles->syncPermissions($tenant, $role, $data['permissions'], $request->user());

        return back()->with('status', 'Role permissions updated.');
    }

    public function assignUserRoles(Request $request, User $user, RoleService $roles): RedirectResponse
    {
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), __CLASS__.'::assignUserRoles / users assign roles'), 403, 'Permission denied.');
        $school = $this->workspace->current();
        abort_unless((int) $user->school_id === (int) $school->getKey(), 404);
        $tenant = Tenant::query()->findOrFail($school->tenant_id);
        $data = $request->validate(['roles' => ['required', 'array'], 'roles.*' => ['required', 'integer', 'distinct']]);
        $roles->assign($tenant, $user, $data['roles'], $request->user());

        return back()->with('status', 'User roles updated.');
    }

    private function render(string $module, string $screen): View
    {
        $config = $this->moduleConfig($module);
        abort_unless(isset($config['screens'][$screen]), 404);
        if ($module === 'settings' && $screen === 'users') {
            abort_unless(auth()->check(), 401);
            abort_unless(in_array(auth()->user()->role, ['school_admin', 'super_admin'], true), 403);
        }
        $school = $this->workspace->current();
        if ($module === 'library' && $school->exists) {
            try {
                app(LibraryService::class)->sweepOverdue($school);
            } catch (Throwable) {
                // Library tables may not be migrated yet in older environments.
            }
        }
        $rows = $this->rows($module, $screen, $school);

        $libraryBooks = collect();
        $libraryCopies = collect();
        $libraryReservations = collect();
        $libraryActiveLoans = collect();
        $libraryBorrowers = collect();
        if ($module === 'library' && $school->exists) {
            try {
                $libraryBooks = Book::query()->where('school_id', $school->getKey())
                    ->withCount(['copies', 'availableCopies'])
                    ->orderBy('title')->limit(200)->get();
                $libraryCopies = BookCopy::query()->where('school_id', $school->getKey())
                    ->with('book')->orderBy('accession_number')->limit(200)->get();
                $libraryReservations = BookReservation::query()->where('school_id', $school->getKey())
                    ->with('book')->orderBy('reserved_at')->limit(200)->get();
                $libraryActiveLoans = app(LibraryService::class)->activeLoans($school);
                $students = Student::query()->where('school_id', $school->getKey())
                    ->orderBy('first_name')->limit(200)->get()
                    ->map(fn (Student $student): array => [
                        'value' => BookLoan::BORROWER_STUDENT.':'.$student->getKey(),
                        'label' => $student->full_name.' ('.($student->class_name ?: 'Student').')',
                    ]);
                $staff = User::query()->where('school_id', $school->getKey())->where('is_active', true)
                    ->orderBy('name')->limit(200)->get()
                    ->map(fn (User $user): array => [
                        'value' => BookLoan::BORROWER_USER.':'.$user->getKey(),
                        'label' => $user->name.' ('.ucfirst(str_replace('_', ' ', (string) $user->role)).')',
                    ]);
                $libraryBorrowers = $students->concat($staff);
            } catch (Throwable) {
                $libraryBooks = collect();
                $libraryCopies = collect();
                $libraryReservations = collect();
                $libraryActiveLoans = collect();
                $libraryBorrowers = collect();
            }
        }

        $transportVehicles = collect();
        $transportDrivers = collect();
        $transportRoutes = collect();
        $transportStops = collect();
        $transportAllocations = collect();
        $transportMaintenance = collect();
        $transportStudents = collect();
        $transportSelectedRouteId = request()->integer('route_id') ?: null;
        if ($module === 'transport' && $school->exists) {
            try {
                $transportVehicles = Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number')->limit(200)->get();
                $transportDrivers = TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name')->limit(200)->get();
                $transportRoutes = TransportRoute::query()->where('school_id', $school->getKey())
                    ->with(['vehicle', 'driver'])->withCount(['stops', 'activeAllocations'])->orderBy('name')->limit(200)->get();
                $stopsQuery = RouteStop::query()->where('school_id', $school->getKey())->with('transportRoute')->orderBy('sequence');
                if ($transportSelectedRouteId) {
                    $stopsQuery->where('transport_route_id', $transportSelectedRouteId);
                }
                $transportStops = $stopsQuery->limit(300)->get();
                $transportAllocations = StudentTransportAllocation::query()->where('school_id', $school->getKey())
                    ->with(['student', 'transportRoute', 'routeStop'])->latest()->limit(200)->get();
                $transportMaintenance = VehicleMaintenance::query()->where('school_id', $school->getKey())
                    ->with('vehicle')->latest('serviced_on')->limit(200)->get();
                $transportStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(200)->get();
            } catch (Throwable) {
                $transportVehicles = collect();
                $transportDrivers = collect();
                $transportRoutes = collect();
                $transportStops = collect();
                $transportAllocations = collect();
                $transportMaintenance = collect();
                $transportStudents = collect();
            }
        }

        $payrollEmployees = collect();
        $payrollStructures = collect();
        $payrollRuns = collect();
        $payrollPayslips = collect();
        $payrollSelectedPayslip = null;
        $payrollSelectedPayslipId = request()->integer('payslip_id') ?: null;
        if ($module === 'payroll' && $school->exists) {
            try {
                $payrollService = app(PayrollService::class);
                $payrollEmployees = $payrollService->employees($school);
                $payrollStructures = SalaryStructure::query()->where('school_id', $school->getKey())
                    ->with('user')->orderByDesc('effective_from')->limit(200)->get();
                $payrollRuns = PayrollRun::query()->where('school_id', $school->getKey())
                    ->withCount('payslips')->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get();
                $payrollPayslips = Payslip::query()->where('school_id', $school->getKey())
                    ->with('payrollRun')->latest()->limit(100)->get();
                if ($payrollSelectedPayslipId) {
                    $payrollSelectedPayslip = $payrollPayslips->firstWhere('id', $payrollSelectedPayslipId)
                        ?? Payslip::query()->where('school_id', $school->getKey())->whereKey($payrollSelectedPayslipId)->with('payrollRun')->first();
                }
            } catch (Throwable) {
                $payrollEmployees = collect();
                $payrollStructures = collect();
                $payrollRuns = collect();
                $payrollPayslips = collect();
                $payrollSelectedPayslip = null;
            }
        }

        $inventoryCategories = collect();
        $inventoryWarehouses = collect();
        $inventorySuppliers = collect();
        $inventoryItems = collect();
        $inventoryMovements = collect();
        $inventoryPurchaseOrders = collect();
        $inventoryReceipts = collect();
        $inventoryAssets = collect();
        $inventoryUsers = collect();
        if ($module === 'inventory' && $school->exists) {
            try {
                $inventoryCategories = InventoryCategory::query()->where('school_id', $school->getKey())->withCount('items')->orderBy('name')->limit(200)->get();
                $inventoryWarehouses = InventoryWarehouse::query()->where('school_id', $school->getKey())->withCount(['items', 'movements'])->orderBy('name')->limit(200)->get();
                $inventorySuppliers = Supplier::query()->where('school_id', $school->getKey())->orderBy('name')->limit(200)->get();
                $inventoryItems = InventoryItem::query()->where('school_id', $school->getKey())
                    ->with(['category', 'warehouse', 'supplier'])
                    ->withSum('movements as movements_sum_quantity', 'quantity')
                    ->orderBy('name')->limit(300)->get();
                $inventoryItems->each(fn (InventoryItem $item) => $item->setAttribute('on_hand', $item->onHand()));
                $inventoryMovements = StockMovement::query()->where('school_id', $school->getKey())
                    ->with(['item', 'warehouse', 'performer'])->latest('moved_at')->latest('id')->limit(200)->get();
                $inventoryPurchaseOrders = PurchaseOrder::query()->where('school_id', $school->getKey())
                    ->with(['supplier', 'items.item'])->withCount('receipts')->latest('id')->limit(100)->get();
                $inventoryReceipts = GoodsReceipt::query()->where('school_id', $school->getKey())
                    ->with(['purchaseOrder', 'receiver'])->latest('received_at')->latest('id')->limit(100)->get();
                $inventoryAssets = SchoolAsset::query()->where('school_id', $school->getKey())
                    ->with(['item', 'assignedTo'])->orderBy('asset_tag')->limit(200)->get();
                $inventoryUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();
            } catch (Throwable $e) {
                Log::warning('operations.inventory_unavailable', ['exception' => $e::class, 'message' => substr($e->getMessage(), 0, 500)]);
                $inventoryCategories = collect();
                $inventoryWarehouses = collect();
                $inventorySuppliers = collect();
                $inventoryItems = collect();
                $inventoryMovements = collect();
                $inventoryPurchaseOrders = collect();
                $inventoryReceipts = collect();
                $inventoryAssets = collect();
                $inventoryUsers = collect();
            }
        }

        $hostelHostels = collect();
        $hostelRooms = collect();
        $hostelAllocations = collect();
        $hostelAttendance = collect();
        $hostelMessMenus = collect();
        $hostelComplaints = collect();
        $hostelLeaveRequests = collect();
        $hostelStudents = collect();
        $hostelUsers = collect();
        if ($module === 'hostel' && $school->exists) {
            try {
                $hostelHostels = Hostel::query()->where('school_id', $school->getKey())->with('warden')
                    ->withCount(['rooms', 'activeAllocations'])->orderBy('name')->limit(200)->get();
                $hostelRooms = HostelRoom::query()->where('school_id', $school->getKey())->with('hostel')
                    ->withCount('activeAllocations')->orderBy('room_number')->limit(300)->get();
                $hostelAllocations = HostelAllocation::query()->where('school_id', $school->getKey())
                    ->with(['hostel', 'room', 'student'])->latest('allocated_on')->latest('id')->limit(200)->get();
                $hostelAttendance = HostelAttendance::query()->where('school_id', $school->getKey())
                    ->with(['hostel', 'student', 'marker'])->latest('attendance_date')->latest('id')->limit(200)->get();
                $hostelMessMenus = MessMenu::query()->where('school_id', $school->getKey())
                    ->with('hostel')->latest('menu_date')->limit(100)->get();
                $hostelComplaints = HostelComplaint::query()->where('school_id', $school->getKey())
                    ->with(['hostel', 'student', 'submitter', 'resolver'])->latest()->limit(100)->get();
                $hostelLeaveRequests = HostelLeaveRequest::query()->where('school_id', $school->getKey())
                    ->with(['student', 'allocation.room', 'reviewer'])->latest('starts_on')->limit(100)->get();
                $hostelStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
                $hostelUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();
            } catch (Throwable) {
                $hostelHostels = collect();
                $hostelRooms = collect();
                $hostelAllocations = collect();
                $hostelAttendance = collect();
                $hostelMessMenus = collect();
                $hostelComplaints = collect();
                $hostelLeaveRequests = collect();
                $hostelStudents = collect();
                $hostelUsers = collect();
            }
        }

        $hrEmployees = collect();
        $hrDesignations = collect();
        $hrOnboardings = collect();
        $hrOffboardings = collect();
        $hrCertifications = collect();
        $hrLeaves = collect();
        $hrJobOpenings = collect();
        $hrJobApplications = collect();
        $hrSelectedEmployee = null;
        if ($module === 'hr' && $school->exists) {
            try {
                $hrEmployees = User::query()->where('school_id', $school->getKey())->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'])
                    ->with(['department', 'designation'])->orderBy('name')->limit(300)->get();
                $hrDesignations = Designation::query()->where('school_id', $school->getKey())->with('department')->withCount('users')->orderBy('name')->limit(200)->get();
                $hrOnboardings = EmployeeOnboarding::query()->where('school_id', $school->getKey())->with(['user', 'mentor', 'tasks'])->latest('start_date')->limit(200)->get();
                $hrOffboardings = EmployeeOffboarding::query()->where('school_id', $school->getKey())->with(['user', 'initiator', 'reviewer'])->latest('last_working_day')->limit(200)->get();
                $hrCertifications = EmployeeCertification::query()->where('school_id', $school->getKey())->with('user')->latest('expires_on')->limit(200)->get();
                $hrLeaves = LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')
                    ->with(['employee.department', 'employee.designation'])->latest('starts_on')->limit(200)->get();
                $hrJobOpenings = JobOpening::query()->where('school_id', $school->getKey())->with(['department', 'creator'])->withCount('applications')->latest()->limit(200)->get();
                $hrJobApplications = JobApplication::query()->where('school_id', $school->getKey())->with(['jobOpening', 'reviewer'])->latest('applied_at')->latest('id')->limit(200)->get();
                $selectedEmployeeId = request()->integer('employee_id');
                if ($selectedEmployeeId > 0) {
                    $hrSelectedEmployee = $hrEmployees->firstWhere('id', $selectedEmployeeId);
                }
                $hrSelectedEmployee ??= $hrEmployees->first();
                $hrSelectedEmployee?->load(['certifications', 'onboardings.tasks', 'offboardings', 'teacherProfile', 'leaveApplications']);
            } catch (Throwable) {
                $hrEmployees = collect();
                $hrDesignations = collect();
                $hrOnboardings = collect();
                $hrOffboardings = collect();
                $hrCertifications = collect();
                $hrLeaves = collect();
                $hrJobOpenings = collect();
                $hrJobApplications = collect();
                $hrSelectedEmployee = null;
            }
        }

        $foEnquiries = collect();
        $foVisitorPasses = collect();
        $foAppointments = collect();
        $foComplaints = collect();
        $foCorrespondence = collect();
        $foPickupRequests = collect();
        $foStudents = collect();
        $foUsers = collect();
        if ($module === 'front-office' && $school->exists) {
            try {
                $foEnquiries = AdmissionEnquiry::query()->where('school_id', $school->getKey())->with('branch')->latest()->limit(200)->get();
                $foVisitorPasses = VisitorPass::query()->where('school_id', $school->getKey())->with(['host', 'student', 'creator'])->latest('expected_at')->latest('id')->limit(200)->get();
                $foAppointments = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->with(['student', 'host', 'creator'])->orderBy('scheduled_at')->latest('id')->limit(200)->get();
                $foComplaints = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->with(['student', 'assignee', 'resolver', 'creator'])->latest()->limit(200)->get();
                $foCorrespondence = CorrespondenceRecord::query()->where('school_id', $school->getKey())->with('filer')->latest('correspondent_date')->latest('id')->limit(200)->get();
                $foPickupRequests = PickupChangeRequest::query()->where('school_id', $school->getKey())->with(['student', 'reviewer', 'creator'])->latest('requested_date')->latest('id')->limit(200)->get();
                $foStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
                $foUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();
            } catch (Throwable) {
                $foEnquiries = collect();
                $foVisitorPasses = collect();
                $foAppointments = collect();
                $foComplaints = collect();
                $foCorrespondence = collect();
                $foPickupRequests = collect();
                $foStudents = collect();
                $foUsers = collect();
            }
        }

        $commAnnouncements = collect();
        $commTemplates = collect();
        $commMessages = collect();
        $commDeliveries = collect();
        $commInbox = collect();
        $commPreviews = [];
        if ($module === 'communication' && $school->exists) {
            try {
                $commService = app(CommunicationService::class);
                foreach (Announcement::AUDIENCES as $audience) {
                    $commPreviews[$audience] = $commService->recipientPreview($school, $audience);
                }
                $commAnnouncements = Announcement::query()->where('school_id', $school->getKey())->with('creator')->latest('published_at')->latest()->limit(200)->get();
                $commTemplates = MessageTemplate::query()->where('school_id', $school->getKey())->with('creator')->orderBy('name')->limit(200)->get();
                $commMessages = CommunicationMessage::query()->where('school_id', $school->getKey())->with(['template', 'sender'])->latest()->limit(200)->get();
                $commDeliveries = MessageDelivery::query()->where('school_id', $school->getKey())->with(['message', 'recipientUser', 'recipientStudent'])->latest()->limit(200)->get();
                $commInbox = MessageDelivery::query()->where('school_id', $school->getKey())->where('recipient_user_id', auth()->id())->with('message')->latest()->limit(200)->get();
            } catch (Throwable) {
                $commAnnouncements = collect();
                $commTemplates = collect();
                $commMessages = collect();
                $commDeliveries = collect();
                $commInbox = collect();
                $commPreviews = [];
            }
        }

        $evEvents = collect();
        $evParticipants = collect();
        $evHolidays = collect();
        $evStudents = collect();
        $evUsers = collect();
        if ($module === 'events' && $school->exists) {
            try {
                $evEvents = SchoolEvent::query()->where('school_id', $school->getKey())->with(['organizer', 'creator'])->withCount('participants')->orderBy('event_date')->latest('id')->limit(200)->get();
                $evParticipants = EventParticipant::query()->where('school_id', $school->getKey())->with(['event', 'student', 'user'])->latest()->limit(300)->get();
                $evHolidays = AcademicHoliday::query()->where('school_id', $school->getKey())->with(['branch', 'academicYear'])->orderBy('starts_on')->limit(200)->get();
                $evStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
                $evUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();
            } catch (Throwable) {
                $evEvents = collect();
                $evParticipants = collect();
                $evHolidays = collect();
                $evStudents = collect();
                $evUsers = collect();
            }
        }

        $healthMedicalRecords = collect();
        $healthVisits = collect();
        $healthIncidents = collect();
        $healthContacts = collect();
        $healthStudents = collect();
        $healthUsers = collect();
        if ($module === 'health' && $school->exists) {
            try {
                $healthMedicalRecords = StudentMedicalRecord::query()->where('school_id', $school->getKey())->with(['student', 'recorder'])->latest()->limit(200)->get();
                $healthVisits = ClinicVisit::query()->where('school_id', $school->getKey())->with(['student', 'attendingUser', 'recorder'])->latest('visited_at')->limit(200)->get();
                $healthIncidents = HealthIncident::query()->where('school_id', $school->getKey())->with(['student', 'user', 'reporter'])->latest('incident_at')->limit(200)->get();
                $healthContacts = EmergencyContact::query()->where('school_id', $school->getKey())->with(['student', 'creator'])->orderByDesc('is_primary')->latest()->limit(300)->get();
                $healthStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
                $healthUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();
            } catch (Throwable) {
                $healthMedicalRecords = collect();
                $healthVisits = collect();
                $healthIncidents = collect();
                $healthContacts = collect();
                $healthStudents = collect();
                $healthUsers = collect();
            }
        }

        $hdTickets = collect();
        $hdReplies = collect();
        $hdAttachments = collect();
        $hdUsers = collect();
        if ($module === 'help-desk' && $school->exists) {
            try {
                $hdTickets = SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->withCount(['replies', 'attachments'])->latest()->limit(200)->get();
                $hdReplies = SupportTicketReply::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'author'])->latest()->limit(300)->get();
                $hdAttachments = SupportTicketAttachment::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'uploader'])->latest()->limit(300)->get();
                $hdUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(300)->get();
            } catch (Throwable) {
                $hdTickets = collect();
                $hdReplies = collect();
                $hdAttachments = collect();
                $hdUsers = collect();
            }
        }

        $certTemplates = collect();
        $certificates = collect();
        $certStudents = collect();
        if (in_array($module, ['certificates', 'id-cards'], true) && $school->exists) {
            try {
                $certTemplates = DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->limit(200)->get();
                $certificates = Certificate::query()->where('school_id', $school->getKey())->with(['student', 'template', 'generator'])->latest()->limit(200)->get();
                $certStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
            } catch (Throwable) {
                $certTemplates = collect();
                $certificates = collect();
                $certStudents = collect();
            }
        }

        $columns = $module === 'settings' && $screen === 'users'
            ? [['key' => 'name', 'label' => 'Name'], ['key' => 'detail', 'label' => 'Email'], ['key' => 'owner', 'label' => 'Role'], ['key' => 'updated', 'label' => 'Last sign-in'], ['key' => 'status', 'label' => 'Account']]
            : $this->columns($module);

        $roleData = $module === 'settings' && in_array($screen, ['roles', 'permissions', 'users'], true) ? $this->roleData($school) : ['roles' => [], 'permissions' => []];
        $departments = $school->exists ? $school->departments()->orderBy('name')->get() : collect();
        $branding = $school->exists ? $school->branding : null;
        $schoolSettings = $school->exists
            ? $school->settings()->get()->mapWithKeys(fn ($setting): array => [$setting->key => $setting->value])->all()
            : [];

        $user = auth()->user();
        $permissionService = app(PermissionService::class);
        $canManageRoles = $user instanceof User && $permissionService->allowsForAction($user, __CLASS__.'::render / roles manage');
        $canAssignRoles = $user instanceof User && $permissionService->allowsForAction($user, __CLASS__.'::render / users assign roles');
        $canViewRoles = $user instanceof User && $permissionService->allowsAnyScopeForAction($user, __CLASS__.'::render / roles view');
        $canViewPermissions = $user instanceof User && $permissionService->allowsAnyScopeForAction($user, __CLASS__.'::render / permissions view');

        $recordStatuses = WorkspaceRecord::STATUSES;
        $rowStatusOptions = collect($rows)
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

        return view('operations.index', [
            'school' => $school,
            'module' => $module,
            'screen' => $screen,
            'moduleConfig' => $config,
            'screenConfig' => $config['screens'][$screen],
            'screenKind' => $config['screens'][$screen]['kind'] ?? 'list',
            'stats' => $this->stats($module, $rows),
            'columns' => $columns,
            'rows' => $rows,
            'fields' => $this->fields($module, $screen),
            'detailBlocks' => $this->detailBlocks($module, $screen),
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
            'libraryBooks' => $libraryBooks,
            'libraryCopies' => $libraryCopies,
            'libraryReservations' => $libraryReservations,
            'libraryActiveLoans' => $libraryActiveLoans,
            'libraryBorrowers' => $libraryBorrowers,
            'transportVehicles' => $transportVehicles,
            'transportDrivers' => $transportDrivers,
            'transportRoutes' => $transportRoutes,
            'transportStops' => $transportStops,
            'transportAllocations' => $transportAllocations,
            'transportMaintenance' => $transportMaintenance,
            'transportStudents' => $transportStudents,
            'transportSelectedRouteId' => $transportSelectedRouteId,
            'payrollEmployees' => $payrollEmployees,
            'payrollStructures' => $payrollStructures,
            'payrollRuns' => $payrollRuns,
            'payrollPayslips' => $payrollPayslips,
            'payrollSelectedPayslip' => $payrollSelectedPayslip,
            'payrollSelectedPayslipId' => $payrollSelectedPayslipId,
            'inventoryCategories' => $inventoryCategories,
            'inventoryWarehouses' => $inventoryWarehouses,
            'inventorySuppliers' => $inventorySuppliers,
            'inventoryItems' => $inventoryItems,
            'inventoryMovements' => $inventoryMovements,
            'inventoryPurchaseOrders' => $inventoryPurchaseOrders,
            'inventoryReceipts' => $inventoryReceipts,
            'inventoryAssets' => $inventoryAssets,
            'inventoryUsers' => $inventoryUsers,
            'hostelHostels' => $hostelHostels,
            'hostelRooms' => $hostelRooms,
            'hostelAllocations' => $hostelAllocations,
            'hostelAttendance' => $hostelAttendance,
            'hostelMessMenus' => $hostelMessMenus,
            'hostelComplaints' => $hostelComplaints,
            'hostelLeaveRequests' => $hostelLeaveRequests,
            'hostelStudents' => $hostelStudents,
            'hostelUsers' => $hostelUsers,
            'hrEmployees' => $hrEmployees,
            'hrDesignations' => $hrDesignations,
            'hrOnboardings' => $hrOnboardings,
            'hrOffboardings' => $hrOffboardings,
            'hrCertifications' => $hrCertifications,
            'hrLeaves' => $hrLeaves,
            'hrJobOpenings' => $hrJobOpenings,
            'hrJobApplications' => $hrJobApplications,
            'hrSelectedEmployee' => $hrSelectedEmployee,
            'foEnquiries' => $foEnquiries,
            'foVisitorPasses' => $foVisitorPasses,
            'foAppointments' => $foAppointments,
            'foComplaints' => $foComplaints,
            'foCorrespondence' => $foCorrespondence,
            'foPickupRequests' => $foPickupRequests,
            'foStudents' => $foStudents,
            'foUsers' => $foUsers,
            'commAnnouncements' => $commAnnouncements,
            'commTemplates' => $commTemplates,
            'commMessages' => $commMessages,
            'commDeliveries' => $commDeliveries,
            'commInbox' => $commInbox,
            'commPreviews' => $commPreviews,
            'evEvents' => $evEvents,
            'evParticipants' => $evParticipants,
            'evHolidays' => $evHolidays,
            'evStudents' => $evStudents,
            'evUsers' => $evUsers,
            'healthMedicalRecords' => $healthMedicalRecords,
            'healthVisits' => $healthVisits,
            'healthIncidents' => $healthIncidents,
            'healthContacts' => $healthContacts,
            'healthStudents' => $healthStudents,
            'healthUsers' => $healthUsers,
            'hdTickets' => $hdTickets,
            'hdReplies' => $hdReplies,
            'hdAttachments' => $hdAttachments,
            'hdUsers' => $hdUsers,
            'certTemplates' => $certTemplates,
            'certificates' => $certificates,
            'certStudents' => $certStudents,

            'activeSidebarKey' => $module === 'payroll' ? 'hr' : $module,
        ]);
    }

    private function moduleConfig(string $module): array
    {
        $catalog = [
            'front-office' => ['label' => 'Front Office', 'icon' => 'briefcase', 'default' => 'enquiries', 'screens' => ['enquiries' => 'Enquiries', 'visitors' => 'Visitors', 'appointments' => 'Appointments', 'complaints' => 'Complaints', 'correspondence' => 'Correspondence', 'pickup-authorization' => ['Pickup authorization', 'workflow']]],
            'hr' => ['label' => 'HR', 'icon' => 'users', 'default' => 'employee-list', 'screens' => ['employee-list' => 'Employee list', 'create-employee' => ['Create employee', 'form'], 'employee-profile' => ['Employee profile', 'detail'], 'departments' => 'Departments', 'designations' => 'Designations', 'onboarding' => 'Onboarding', 'recruitment' => ['Recruitment', 'workflow'], 'leave' => 'Leave requests', 'offboarding' => 'Offboarding']],
            'payroll' => ['label' => 'Payroll', 'icon' => 'calculator', 'default' => 'salary-structure', 'screens' => ['salary-structure' => 'Salary structure', 'payroll-run' => ['Payroll run', 'workflow'], 'deductions' => 'Deductions', 'approvals' => 'Approvals', 'payslip' => ['Payslip', 'detail'], 'payment-history' => 'Payment history']],
            'library' => ['label' => 'Library', 'icon' => 'book', 'default' => 'catalogue', 'screens' => ['catalogue' => 'Book catalogue', 'add-book' => ['Add book', 'form'], 'book-copies' => 'Book copies', 'issue' => ['Issue', 'form'], 'return' => ['Return', 'workflow'], 'reservation' => 'Reservation', 'overdue' => 'Overdue', 'stock-verification' => ['Stock verification', 'workflow']]],
            'transport' => ['label' => 'Transport', 'icon' => 'branch', 'default' => 'vehicles', 'screens' => ['vehicles' => 'Vehicle list', 'drivers' => 'Driver list', 'route-builder' => ['Route builder', 'workflow'], 'stops' => 'Stops', 'allocation' => 'Allocation', 'authorized-tracking' => ['Authorized tracking', 'detail'], 'maintenance' => 'Maintenance']],
            'hostel' => ['label' => 'Hostel', 'icon' => 'school', 'default' => 'hostels', 'screens' => ['hostels' => 'Hostel list', 'room-layout' => ['Room layout', 'detail'], 'bed-availability' => 'Bed availability', 'allocation' => ['Allocation', 'form'], 'attendance' => 'Attendance', 'mess' => 'Mess', 'complaints' => 'Complaints']],
            'inventory' => ['label' => 'Inventory', 'icon' => 'store', 'default' => 'items', 'screens' => ['items' => 'Items', 'categories' => 'Categories', 'warehouses' => 'Warehouses', 'stock-movements' => 'Stock movements', 'purchase-orders' => 'Purchase orders', 'goods-receipts' => ['Goods receipts', 'workflow'], 'assets' => 'Assets']],
            'lms' => ['label' => 'LMS', 'icon' => 'report', 'default' => 'courses', 'screens' => ['courses' => 'Courses', 'lessons' => 'Lessons', 'study-materials' => 'Study materials', 'homework' => 'Homework', 'quizzes' => 'Quizzes', 'question-bank' => 'Question bank', 'submissions' => 'Submissions']],
            'communication' => ['label' => 'Communication', 'icon' => 'bell', 'default' => 'announcements', 'screens' => ['announcements' => 'Announcements', 'inbox' => 'Inbox', 'compose' => ['Compose', 'form'], 'templates' => 'Templates', 'scheduled-messages' => 'Scheduled messages', 'delivery-history' => 'Delivery history']],
            'health' => ['label' => 'Health records', 'icon' => 'report', 'default' => 'student-profile', 'screens' => ['student-profile' => ['Restricted student health profile', 'detail'], 'emergency-contacts' => 'Emergency contacts', 'incidents' => 'Incident records']],
            'events' => ['label' => 'Events', 'icon' => 'calendar', 'default' => 'calendar', 'screens' => ['calendar' => ['Calendar', 'calendar'], 'create-event' => ['Create event', 'form'], 'participants' => 'Participants', 'attendance' => 'Attendance']],
            'certificates' => ['label' => 'Certificates', 'icon' => 'graduation', 'default' => 'templates', 'screens' => ['templates' => ['Template builder', 'form'], 'student-selection' => 'Student selection', 'preview' => ['Preview', 'detail'], 'generation' => ['Generation', 'workflow']]],
            'id-cards' => ['label' => 'ID cards', 'icon' => 'student', 'default' => 'templates', 'screens' => ['templates' => ['Template builder', 'form'], 'bulk-generation' => ['Bulk generation', 'workflow'], 'printing' => ['Printing', 'detail']]],
            'reports' => ['label' => 'Reports', 'icon' => 'chart', 'default' => 'categories', 'screens' => ['categories' => 'Report categories', 'filters' => ['Filters', 'form'], 'student-reports' => 'Student Reports', 'attendance-reports' => 'Attendance Reports', 'academic-reports' => 'Academic Reports', 'financial-reports' => 'Financial Reports', 'hr-payroll' => 'HR & Payroll', 'transport-reports' => 'Transport Reports', 'inventory-reports' => 'Inventory Reports', 'vendor-reports' => 'Vendor Reports', 'preview' => ['Preview', 'detail'], 'export' => ['PDF and Excel export', 'workflow']]],
            'help-desk' => ['label' => 'Help desk', 'icon' => 'question', 'default' => 'tickets', 'screens' => ['tickets' => 'Ticket list', 'create-ticket' => ['Create ticket', 'form'], 'replies' => ['Replies', 'detail'], 'attachments' => 'Attachments', 'resolution' => ['Resolution', 'workflow']]],
            'settings' => ['label' => 'Settings', 'icon' => 'settings', 'default' => 'profile', 'screens' => ['profile' => ['Profile', 'form'], 'branding' => ['Branding', 'form'], 'branches' => 'Branch management', 'academic' => 'Academic settings', 'general' => 'General settings', 'roles' => 'Roles', 'permissions' => 'Permissions', 'users' => 'User management', 'payment' => 'Payment settings', 'notifications' => 'Notification settings', 'documents' => 'Document templates', 'custom-fields' => 'Custom fields', 'subscription' => 'Subscription', 'security' => 'Security', 'data-management' => 'Data management', 'audit-logs' => 'Audit logs', 'integrations' => 'Integrations']],
        ];
        abort_unless(isset($catalog[$module]), 404);
        $catalog[$module]['screens'] = collect($catalog[$module]['screens'])->mapWithKeys(fn ($screen, $key) => [$key => is_array($screen) ? self::screen($screen[0], $screen[1]) : self::screen($screen)])->all();

        return $catalog[$module];
    }

    private static function screen(string $label, string $kind = 'list'): array
    {
        return ['label' => $label, 'title' => $label, 'kind' => $kind, 'action' => match ($kind) {
            'form' => 'Save changes', 'detail' => 'Edit record', 'workflow' => 'Continue workflow', 'calendar' => 'Create event', default => 'Add record'
        }, 'description' => 'Manage this module with permission-aware workflows and live school data.'];
    }

    private function stats(string $module, array $rows): array
    {
        $labels = ['Total records', 'Active records', 'Pending records', 'Completed records'];
        $total = count($rows);
        $active = collect($rows)->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['active', 'approved', 'recorded'], true))->count();
        $pending = collect($rows)->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['pending', 'submitted', 'open'], true))->count();
        $completed = collect($rows)->filter(fn (array $row): bool => in_array(strtolower((string) ($row['status'] ?? '')), ['completed', 'paid', 'closed'], true))->count();
        $values = [$total, $active, $pending, $completed];

        return array_map(fn ($label, $index) => ['label' => $label, 'value' => (string) $values[$index], 'hint' => $total ? 'Calculated from live school records' : 'No records available', 'icon' => ['users', 'report', 'check', 'chart'][$index], 'tone' => ['indigo', 'green', 'orange', 'blue'][$index]], $labels, array_keys($labels));
    }

    private function rows(string $module, string $screen, $school): array
    {
        if (! $school->exists) {
            return [];
        }

        $canManageUsers = auth()->user() instanceof User
            && app(PermissionService::class)->allowsForAction(auth()->user(), __CLASS__.'::rows / settings update');

        try {
            return match (true) {
                $module === 'front-office' && $screen === 'enquiries' => $school->admissionEnquiries()->latest()->limit(100)->get()->map(fn (AdmissionEnquiry $enquiry): array => [
                    'id' => $enquiry->id,
                    'name' => $enquiry->name,
                    'detail' => $enquiry->contact ?: 'No contact recorded',
                    'owner' => $enquiry->class_name ?: '—',
                    'updated' => optional($enquiry->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $enquiry->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'visitors' => VisitorPass::query()->where('school_id', $school->getKey())->with(['host', 'student'])->latest('expected_at')->latest('id')->limit(100)->get()->map(fn (VisitorPass $pass): array => [
                    'id' => $pass->id,
                    'name' => $pass->visitor_name,
                    'detail' => $pass->pass_number.($pass->purpose ? ' · '.$pass->purpose : ''),
                    'owner' => $pass->host?->name ?: ($pass->student?->full_name ?? '—'),
                    'updated' => optional($pass->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $pass->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'appointments' => FrontOfficeAppointment::query()->where('school_id', $school->getKey())->with(['host', 'student'])->orderBy('scheduled_at')->limit(100)->get()->map(fn (FrontOfficeAppointment $appointment): array => [
                    'id' => $appointment->id,
                    'name' => $appointment->title,
                    'detail' => $appointment->requester_name.($appointment->scheduled_at ? ' · '.$appointment->scheduled_at->format('d M Y H:i') : ''),
                    'owner' => $appointment->host?->name ?: '—',
                    'updated' => optional($appointment->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $appointment->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'complaints' => FrontOfficeComplaint::query()->where('school_id', $school->getKey())->with(['assignee', 'student'])->latest()->limit(100)->get()->map(fn (FrontOfficeComplaint $complaint): array => [
                    'id' => $complaint->id,
                    'name' => $complaint->subject,
                    'detail' => $complaint->complaint_number.' · '.$complaint->complainant_name,
                    'owner' => $complaint->assignee?->name ?: 'Unassigned',
                    'updated' => optional($complaint->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $complaint->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'correspondence' => CorrespondenceRecord::query()->where('school_id', $school->getKey())->with('filer')->latest('correspondent_date')->latest('id')->limit(100)->get()->map(fn (CorrespondenceRecord $record): array => [
                    'id' => $record->id,
                    'name' => $record->subject,
                    'detail' => $record->reference_number.' · '.ucfirst($record->direction).' · '.ucfirst($record->channel),
                    'owner' => $record->correspondent_name,
                    'updated' => $record->correspondent_date?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'pickup-authorization' => PickupChangeRequest::query()->where('school_id', $school->getKey())->with('student')->latest('requested_date')->latest('id')->limit(100)->get()->map(fn (PickupChangeRequest $request): array => [
                    'id' => $request->id,
                    'name' => $request->authorized_person_name,
                    'detail' => ($request->student?->full_name ?? 'Student').($request->requested_date ? ' · '.$request->requested_date->format('d M Y') : ''),
                    'owner' => $request->requested_by_name,
                    'updated' => optional($request->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($request->status),
                ])->all(),
                $module === 'communication' && $screen === 'announcements' => Announcement::query()->where('school_id', $school->getKey())->with('creator')->latest('published_at')->latest()->limit(100)->get()->map(fn (Announcement $announcement): array => [
                    'id' => $announcement->id,
                    'name' => $announcement->title,
                    'detail' => ucfirst($announcement->audience),
                    'owner' => $announcement->creator?->name ?: '—',
                    'updated' => $announcement->published_at?->format('d M Y') ?: optional($announcement->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($announcement->status),
                ])->all(),
                $module === 'communication' && $screen === 'inbox' => MessageDelivery::query()->where('school_id', $school->getKey())->where('recipient_user_id', auth()->id())->with('message')->latest()->limit(100)->get()->map(fn (MessageDelivery $delivery): array => [
                    'id' => $delivery->id,
                    'name' => $delivery->message?->subject ?? 'Message',
                    'detail' => ucfirst(str_replace('_', ' ', $delivery->channel)),
                    'owner' => $delivery->message?->sender?->name ?: '—',
                    'updated' => $delivery->sent_at?->format('d M Y') ?: '—',
                    'status' => ucfirst($delivery->status),
                ])->all(),
                $module === 'communication' && $screen === 'compose' => CommunicationMessage::query()->where('school_id', $school->getKey())->with(['template', 'sender'])->latest()->limit(100)->get()->map(fn (CommunicationMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->subject,
                    'detail' => ucfirst(str_replace('_', ' ', $message->channel)).' · '.ucfirst($message->audience),
                    'owner' => $message->recipient_count.' recipients',
                    'updated' => $message->sent_at?->format('d M Y') ?: optional($message->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($message->status),
                ])->all(),
                $module === 'communication' && $screen === 'templates' => MessageTemplate::query()->where('school_id', $school->getKey())->orderBy('name')->limit(100)->get()->map(fn (MessageTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => ucfirst(str_replace('_', ' ', $template->channel)),
                    'owner' => $template->subject ?: '—',
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => $template->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'communication' && $screen === 'scheduled-messages' => CommunicationMessage::query()->where('school_id', $school->getKey())->where('status', CommunicationMessage::STATUS_SCHEDULED)->orderBy('scheduled_at')->limit(100)->get()->map(fn (CommunicationMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->subject,
                    'detail' => ucfirst(str_replace('_', ' ', $message->channel)).' · '.ucfirst($message->audience),
                    'owner' => $message->scheduled_at?->format('d M Y H:i') ?: '—',
                    'updated' => optional($message->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($message->status),
                ])->all(),
                $module === 'communication' && $screen === 'delivery-history' => MessageDelivery::query()->where('school_id', $school->getKey())->latest()->limit(100)->get()->map(fn (MessageDelivery $delivery): array => [
                    'id' => $delivery->id,
                    'name' => $delivery->recipient_label,
                    'detail' => ($delivery->message?->subject ?? 'Message').' · '.ucfirst(str_replace('_', ' ', $delivery->channel)),
                    'owner' => $delivery->failure_reason ?: '—',
                    'updated' => $delivery->sent_at?->format('d M Y') ?: '—',
                    'status' => ucfirst($delivery->status),
                ])->all(),
                $module === 'events' && $screen === 'calendar' => AcademicHoliday::query()->where('school_id', $school->getKey())->whereDate('ends_on', '>=', now()->toDateString())->orderBy('starts_on')->limit(100)->get()->map(fn (AcademicHoliday $holiday): array => [
                    'id' => $holiday->id,
                    'name' => $holiday->name,
                    'detail' => ($holiday->starts_on?->format('d M Y') ?: '—').' – '.($holiday->ends_on?->format('d M Y') ?: '—'),
                    'owner' => ucfirst($holiday->type),
                    'updated' => optional($holiday->updated_at)->format('d M Y') ?: '—',
                    'status' => 'Scheduled',
                ])->all(),
                $module === 'events' && $screen === 'create-event' => SchoolEvent::query()->where('school_id', $school->getKey())->withCount('participants')->orderBy('event_date')->limit(100)->get()->map(fn (SchoolEvent $event): array => [
                    'id' => $event->id,
                    'name' => $event->title,
                    'detail' => ucfirst($event->category).' · '.($event->event_date?->format('d M Y') ?: '—'),
                    'owner' => $event->participants_count.' participants',
                    'updated' => optional($event->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($event->status),
                ])->all(),
                $module === 'events' && $screen === 'participants' => EventParticipant::query()->where('school_id', $school->getKey())->with(['event', 'student', 'user'])->latest()->limit(100)->get()->map(fn (EventParticipant $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->label(),
                    'detail' => ($participant->event?->title ?? 'Event').' · '.ucfirst($participant->role),
                    'owner' => ucfirst($participant->participant_type),
                    'updated' => optional($participant->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($participant->status),
                ])->all(),
                $module === 'events' && $screen === 'attendance' => EventParticipant::query()->where('school_id', $school->getKey())->whereIn('status', [EventParticipant::STATUS_ATTENDED, EventParticipant::STATUS_ABSENT, EventParticipant::STATUS_CONFIRMED])->with(['event', 'student', 'user'])->latest()->limit(100)->get()->map(fn (EventParticipant $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->label(),
                    'detail' => $participant->event?->title ?? 'Event',
                    'owner' => ucfirst($participant->participant_type),
                    'updated' => optional($participant->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($participant->status),
                ])->all(),
                $module === 'certificates' && $screen === 'templates' => DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->limit(100)->get()->map(fn (DocumentTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => $template->code.' · v'.$template->version,
                    'owner' => ucfirst(str_replace('-', ' ', $template->type)),
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($template->status),
                ])->all(),
                $module === 'certificates' && $screen === 'student-selection' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status),
                ])->all(),
                $module === 'certificates' && $screen === 'preview' => Certificate::query()->where('school_id', $school->getKey())->with(['student', 'template'])->latest()->limit(100)->get()->map(fn (Certificate $certificate): array => [
                    'id' => $certificate->id,
                    'name' => $certificate->certificate_number,
                    'detail' => ($certificate->student?->full_name ?? 'Student').' · '.ucfirst(str_replace('_', ' ', $certificate->certificate_type)),
                    'owner' => $certificate->template?->name ?: 'Standard',
                    'updated' => optional($certificate->generated_at ?? $certificate->created_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($certificate->status),
                ])->all(),
                $module === 'certificates' && $screen === 'generation' => Certificate::query()->where('school_id', $school->getKey())->with(['student', 'generator'])->latest()->limit(100)->get()->map(fn (Certificate $certificate): array => [
                    'id' => $certificate->id,
                    'name' => $certificate->certificate_number,
                    'detail' => ($certificate->student?->full_name ?? 'Student').' · '.($certificate->certificate_type),
                    'owner' => $certificate->generator?->name ?: '—',
                    'updated' => optional($certificate->issued_on)->format('d M Y') ?: '—',
                    'status' => ucfirst($certificate->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'templates' => DocumentTemplate::query()->where('school_id', $school->getKey())->where('type', 'id-card')->latest()->limit(100)->get()->map(fn (DocumentTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => $template->code.' · v'.$template->version,
                    'owner' => 'ID card',
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($template->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'bulk-generation' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'printing' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number.' · '.trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'owner' => 'ID card',
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => 'Ready',
                ])->all(),
                $module === 'help-desk' && $screen === 'tickets' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->withCount(['replies', 'attachments'])->latest()->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->ticket_number ?: 'Ticket #'.$ticket->id,
                    'detail' => $ticket->subject.' · '.ucfirst(str_replace('_', ' ', $ticket->priority)),
                    'owner' => $ticket->assignee?->name ?: 'Unassigned',
                    'updated' => optional($ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'help-desk' && $screen === 'create-ticket' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->latest()->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->subject,
                    'detail' => ($ticket->ticket_number ?: 'Ticket #'.$ticket->id).' · '.($ticket->requester?->name ?? '—'),
                    'owner' => ucfirst(str_replace('_', ' ', $ticket->category)),
                    'updated' => optional($ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'help-desk' && $screen === 'replies' => SupportTicketReply::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'author'])->latest()->limit(100)->get()->map(fn (SupportTicketReply $reply): array => [
                    'id' => $reply->id,
                    'name' => $reply->ticket?->ticket_number ?: 'Ticket',
                    'detail' => $reply->author?->name ?? '—',
                    'owner' => $reply->is_internal ? 'Internal note' : 'Reply',
                    'updated' => optional($reply->created_at)->format('d M Y H:i') ?: '—',
                    'status' => $reply->is_internal ? 'Internal' : 'Visible',
                ])->all(),
                $module === 'help-desk' && $screen === 'attachments' => SupportTicketAttachment::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'uploader'])->latest()->limit(100)->get()->map(fn (SupportTicketAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->file_name,
                    'detail' => ($attachment->ticket?->ticket_number ?: 'Ticket').' · '.($attachment->uploader?->name ?? '—'),
                    'owner' => $attachment->mime_type ?: '—',
                    'updated' => optional($attachment->created_at)->format('d M Y') ?: '—',
                    'status' => 'Attached',
                ])->all(),
                $module === 'help-desk' && $screen === 'resolution' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->latest('resolved_at')->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->ticket_number ?: 'Ticket #'.$ticket->id,
                    'detail' => $ticket->subject,
                    'owner' => $ticket->assignee?->name ?: 'Unassigned',
                    'updated' => optional($ticket->resolved_at ?? $ticket->closed_at ?? $ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'health' && $screen === 'student-profile' => StudentMedicalRecord::query()->where('school_id', $school->getKey())->with(['student', 'recorder'])->latest()->limit(100)->get()->map(fn (StudentMedicalRecord $record): array => [
                    'id' => $record->id,
                    'name' => $record->student?->full_name ?? 'Student',
                    'detail' => 'Recorded '.($record->created_at?->format('d M Y') ?: '—').($record->recorder ? ' by '.$record->recorder->name : ''),
                    'owner' => $record->student?->class_name ?? '—',
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => 'On file',
                ])->all(),
                $module === 'health' && $screen === 'emergency-contacts' => EmergencyContact::query()->where('school_id', $school->getKey())->with(['student'])->orderByDesc('is_primary')->latest()->limit(100)->get()->map(fn (EmergencyContact $contact): array => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'detail' => ($contact->student?->full_name ?? 'Student').' · '.$contact->phone,
                    'owner' => $contact->relationship ?: '—',
                    'updated' => optional($contact->updated_at)->format('d M Y') ?: '—',
                    'status' => $contact->is_primary ? 'Primary' : 'Contact',
                ])->all(),
                $module === 'health' && $screen === 'incidents' => HealthIncident::query()->where('school_id', $school->getKey())->with(['student', 'user'])->latest('incident_at')->limit(100)->get()->map(fn (HealthIncident $incident): array => [
                    'id' => $incident->id,
                    'name' => $incident->student?->full_name ?? $incident->user?->name ?? 'Subject',
                    'detail' => ucfirst($incident->severity).' · '.($incident->incident_at?->format('d M Y H:i') ?: '—').($incident->location ? ' · '.$incident->location : ''),
                    'owner' => $incident->subject_type === 'user' ? 'Staff' : 'Student',
                    'updated' => optional($incident->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($incident->status),
                ])->all(),
                $module === 'hr' && $screen === 'employee-list' => User::query()->where('school_id', $school->getKey())->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->with(['department:id,name', 'designation:id,name'])->latest()->limit(100)->get()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => $user->email,
                    'owner' => ucfirst(str_replace('_', ' ', $user->role)).($user->department ? ' · '.$user->department->name : ''),
                    'updated' => optional($user->updated_at)->format('d M Y') ?: '—',
                    'status' => $user->is_active ? 'Active' : 'Disabled',
                    'can_disable' => $canManageUsers
                        && ! auth()->user()->is($user)
                        && ($user->role !== 'school_admin' || app(PermissionService::class)->hasPlatformAccess(auth()->user())),
                ])->all(),
                $module === 'hr' && $screen === 'departments' => $school->departments()->withCount(['users' => fn ($query) => $query->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])])->orderBy('name')->limit(100)->get()->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'detail' => $department->code,
                    'owner' => $department->users_count.' employees',
                    'updated' => optional($department->updated_at)->format('d M Y') ?: '—',
                    'status' => $department->is_active ? 'Active' : 'Inactive',
                    'description' => $department->description,
                ])->all(),
                $module === 'hr' && $screen === 'designations' => Designation::query()->where('school_id', $school->getKey())->with('department')->withCount('users')->orderBy('name')->limit(100)->get()->map(fn (Designation $designation): array => [
                    'id' => $designation->id,
                    'name' => $designation->name,
                    'detail' => $designation->code ?: ($designation->description ?: 'No code recorded'),
                    'owner' => ($designation->department?->name ?: 'School-wide').' · '.$designation->users_count.' employees',
                    'updated' => optional($designation->updated_at)->format('d M Y') ?: '—',
                    'status' => $designation->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'hr' && $screen === 'onboarding' => EmployeeOnboarding::query()->where('school_id', $school->getKey())->with(['user', 'mentor'])->withCount('tasks')->latest('start_date')->limit(100)->get()->map(fn (EmployeeOnboarding $onboarding): array => [
                    'id' => $onboarding->id,
                    'name' => $onboarding->user?->name ?? 'Employee',
                    'detail' => 'Starts '.($onboarding->start_date?->format('d M Y') ?: '—').($onboarding->mentor ? ' · Mentor '.$onboarding->mentor->name : ''),
                    'owner' => $onboarding->tasks_count.' tasks · '.$onboarding->completedRequiredTasks().'/'.$onboarding->requiredTasksTotal().' required done',
                    'updated' => optional($onboarding->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $onboarding->status)),
                ])->all(),
                $module === 'hr' && $screen === 'recruitment' => JobOpening::query()->where('school_id', $school->getKey())->with('department')->withCount('applications')->latest()->limit(100)->get()->map(fn (JobOpening $opening): array => [
                    'id' => $opening->id,
                    'name' => $opening->title,
                    'detail' => ucfirst(str_replace('_', ' ', $opening->employment_type)).($opening->department ? ' · '.$opening->department->name : ''),
                    'owner' => $opening->applications_count.' applications',
                    'updated' => optional($opening->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($opening->status),
                ])->all(),
                $module === 'hr' && $screen === 'offboarding' => EmployeeOffboarding::query()->where('school_id', $school->getKey())->with('user')->latest('last_working_day')->limit(100)->get()->map(fn (EmployeeOffboarding $offboarding): array => [
                    'id' => $offboarding->id,
                    'name' => $offboarding->user?->name ?? 'Employee',
                    'detail' => $offboarding->reason.' · Last day '.($offboarding->last_working_day?->format('d M Y') ?: '—'),
                    'owner' => $offboarding->user?->department?->name ?: ($offboarding->user?->department_id ? 'Department' : '—'),
                    'updated' => optional($offboarding->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($offboarding->status),
                ])->all(),
                $module === 'hr' && $screen === 'employee-profile' => User::query()->where('school_id', $school->getKey())->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'])->with(['department', 'designation'])->orderBy('name')->limit(100)->get()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => $user->email,
                    'owner' => ucfirst(str_replace('_', ' ', $user->role)).($user->department ? ' · '.$user->department->name : '').($user->designation ? ' · '.$user->designation->name : ''),
                    'updated' => optional($user->updated_at)->format('d M Y') ?: '—',
                    'status' => $user->is_active ? 'Active' : 'Disabled',
                ])->all(),
                $module === 'hr' && $screen === 'leave' => LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')->with(['employee:id,name,email,department_id', 'employee.department:id,name'])->latest('starts_on')->limit(100)->get()->map(fn (LeaveApplication $leave): array => [
                    'id' => $leave->id,
                    'name' => $leave->employee?->name ?? 'Former employee',
                    'detail' => ucfirst(str_replace('_', ' ', $leave->leave_type)),
                    'owner' => $leave->employee?->department?->name ?: 'Current scope',
                    'updated' => $leave->starts_on?->format('d M Y') ?: '—',
                    'status' => ucfirst($leave->status),
                ])->all(),
                $module === 'settings' && $screen === 'users' => $school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->orderBy('name')->limit(200)->get()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => $user->email,
                    'owner' => ucfirst(str_replace('_', ' ', $user->role)),
                    'updated' => $user->last_login_at?->format('d M Y H:i') ?: 'Never',
                    'status' => $user->is_active ? 'Active' : 'Disabled',
                    'can_disable' => $canManageUsers
                        && ! auth()->user()->is($user)
                        && ($user->role !== 'school_admin' || app(PermissionService::class)->hasPlatformAccess(auth()->user())),
                    'role_ids' => DB::table('user_roles')->where('tenant_id', $school->tenant_id)->where('user_id', $user->id)->pluck('role_id')->map(fn ($id): int => (int) $id)->all(),
                    'role_slug' => $user->role,
                ])->all(),
                $module === 'settings' && $screen === 'branches' => $school->branches()->latest('name')->limit(100)->get()->map(fn ($branch): array => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'detail' => $branch->code,
                    'owner' => $branch->address ?: 'No address recorded',
                    'updated' => optional($branch->updated_at)->format('d M Y') ?: '—',
                    'status' => $branch->is_active ? 'Active' : 'Inactive',
                    'phone' => $branch->phone,
                ])->all(),
                $module === 'settings' && $screen === 'audit-logs' => $school->auditLogs()->latest()->limit(100)->get()->map(fn ($log): array => [
                    'name' => $log->action,
                    'detail' => trim(($log->entity_type ?: 'Record').' '.($log->entity_id ?: '')),
                    'owner' => $log->user_id ? 'User #'.$log->user_id : 'System',
                    'updated' => optional($log->created_at)->format('d M Y H:i') ?: '—',
                    'status' => 'Recorded',
                ])->all(),
                $module === 'reports' && $screen === 'student-reports' => Student::query()->where('school_id', $school->getKey())->latest()->limit(100)->get()->map(fn (Student $student): array => [
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?: '—').' · '.($student->section ?: '—')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status ?: 'inactive'),
                ])->all(),
                $module === 'reports' && $screen === 'attendance-reports' => AttendanceRecord::query()->where('school_id', $school->getKey())->with('student')->latest('attendance_date')->limit(100)->get()->map(fn (AttendanceRecord $record): array => [
                    'name' => $record->student?->full_name ?: 'Student #'.$record->student_id,
                    'detail' => optional($record->attendance_date)->format('d M Y').' · '.ucfirst($record->period),
                    'owner' => ucfirst($record->status),
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->workflow_status)),
                ])->all(),
                $module === 'reports' && $screen === 'financial-reports' => FeeInvoice::query()->where('school_id', $school->getKey())->with('student')->latest()->limit(100)->get()->map(fn (FeeInvoice $invoice): array => [
                    'name' => $invoice->invoice_number,
                    'detail' => $invoice->student?->full_name ?: 'Student #'.$invoice->student_id,
                    'owner' => number_format((float) $invoice->total, 2),
                    'updated' => optional($invoice->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($invoice->status),
                ])->all(),
                $module === 'library' && in_array($screen, ['catalogue', 'add-book'], true) => Book::query()->where('school_id', $school->getKey())->withCount(['copies', 'availableCopies'])->latest('title')->limit(100)->get()->map(fn (Book $book): array => [
                    'id' => $book->id,
                    'name' => $book->title,
                    'detail' => trim(($book->author ?: 'Unknown author').($book->isbn ? ' · ISBN '.$book->isbn : '')),
                    'owner' => $book->category ?: 'General',
                    'updated' => optional($book->updated_at)->format('d M Y') ?: '—',
                    'status' => $book->is_active ? 'Active' : 'Inactive',
                    'copies_count' => $book->copies_count,
                    'available_count' => $book->available_copies_count,
                ])->all(),
                $module === 'library' && in_array($screen, ['book-copies', 'stock-verification'], true) => BookCopy::query()->where('school_id', $school->getKey())->with('book')->orderBy('accession_number')->limit(200)->get()->map(fn (BookCopy $copy): array => [
                    'id' => $copy->id,
                    'name' => $copy->accession_number,
                    'detail' => $copy->book?->title ?: 'Unknown book',
                    'owner' => ucfirst($copy->status).($copy->condition ? ' · '.$copy->condition : ''),
                    'updated' => optional($copy->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($copy->status),
                ])->all(),
                $module === 'library' && in_array($screen, ['issue', 'return'], true) => BookLoan::query()->where('school_id', $school->getKey())->whereIn('status', BookLoan::ACTIVE_STATUSES)->with(['copy.book'])->orderBy('due_at')->latest('issued_at')->limit(100)->get()->map(fn (BookLoan $loan): array => [
                    'id' => $loan->id,
                    'name' => $loan->borrower_name,
                    'detail' => trim(($loan->copy?->book?->title ?: 'Unknown book').' · '.($loan->copy?->accession_number ?: '')),
                    'owner' => 'Due '.($loan->due_at?->format('d M Y') ?: '—'),
                    'updated' => optional($loan->issued_at)->format('d M Y') ?: '—',
                    'status' => $loan->due_at && $loan->due_at->isPast() ? 'Overdue' : ucfirst($loan->status),
                ])->all(),
                $module === 'library' && $screen === 'reservation' => BookReservation::query()->where('school_id', $school->getKey())->with('book')->orderBy('reserved_at')->limit(100)->get()->map(fn (BookReservation $reservation): array => [
                    'id' => $reservation->id,
                    'name' => $reservation->borrower_name,
                    'detail' => $reservation->book?->title ?: 'Unknown book',
                    'owner' => 'Expires '.($reservation->expires_at?->format('d M Y') ?: '—'),
                    'updated' => optional($reservation->reserved_at)->format('d M Y') ?: '—',
                    'status' => $reservation->status === BookReservation::STATUS_WAITING && $reservation->expires_at && $reservation->expires_at->isPast()
                        ? 'Expired'
                        : ucfirst(str_replace('_', ' ', $reservation->status)),
                ])->all(),
                $module === 'library' && $screen === 'overdue' => BookLoan::query()->where('school_id', $school->getKey())->whereIn('status', BookLoan::ACTIVE_STATUSES)->where('due_at', '<', now())->with(['copy.book'])->orderBy('due_at')->limit(100)->get()->map(fn (BookLoan $loan): array => [
                    'id' => $loan->id,
                    'name' => $loan->borrower_name,
                    'detail' => trim(($loan->copy?->book?->title ?: 'Unknown book').' · '.($loan->copy?->accession_number ?: '')),
                    'owner' => 'Due '.($loan->due_at?->format('d M Y') ?: '—').' · Fine so far '.number_format(app(LibraryService::class)->calculateFine($school, $loan), 2),
                    'updated' => optional($loan->issued_at)->format('d M Y') ?: '—',
                    'status' => 'Overdue',
                ])->all(),
                $module === 'transport' && $screen === 'vehicles' => Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number')->limit(100)->get()->map(fn (Vehicle $vehicle): array => [
                    'id' => $vehicle->id,
                    'name' => $vehicle->registration_number,
                    'detail' => trim(ucfirst((string) $vehicle->type).($vehicle->make ? ' · '.$vehicle->make.' '.$vehicle->model : '').($vehicle->capacity ? ' · '.$vehicle->capacity.' seats' : '')),
                    'owner' => $vehicle->gps_device_id ? 'GPS '.$vehicle->gps_device_id : 'No GPS',
                    'updated' => optional($vehicle->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $vehicle->is_active ? $vehicle->status : 'Inactive')),
                ])->all(),
                $module === 'transport' && $screen === 'drivers' => TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name')->limit(100)->get()->map(fn (TransportDriver $driver): array => [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'detail' => trim(($driver->phone ?: 'No phone').($driver->license_number ? ' · Licence '.$driver->license_number : '')),
                    'owner' => $driver->license_expiry ? 'Licence expires '.$driver->license_expiry->format('d M Y') : 'No licence expiry',
                    'updated' => optional($driver->updated_at)->format('d M Y') ?: '—',
                    'status' => $driver->licenseExpired() ? 'Licence expired' : ucfirst(str_replace('_', ' ', $driver->status)),
                ])->all(),
                $module === 'transport' && in_array($screen, ['route-builder', 'authorized-tracking'], true) => TransportRoute::query()->where('school_id', $school->getKey())->with(['vehicle', 'driver'])->withCount(['stops', 'activeAllocations'])->orderBy('name')->limit(100)->get()->map(fn (TransportRoute $route): array => [
                    'id' => $route->id,
                    'name' => $route->name.' ('.$route->code.')',
                    'detail' => trim(($route->vehicle?->registration_number ?: 'No vehicle').' · '.($route->driver?->name ?: 'No driver').' · '.$route->stops_count.' stops'),
                    'owner' => $route->active_allocations_count.' students allocated',
                    'updated' => optional($route->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($route->status),
                ])->all(),
                $module === 'transport' && $screen === 'stops' => RouteStop::query()->where('school_id', $school->getKey())->with('transportRoute')->orderBy('sequence')->limit(200)->get()->map(fn (RouteStop $stop): array => [
                    'id' => $stop->id,
                    'name' => $stop->name,
                    'detail' => ($stop->transportRoute?->name ?: 'Route').' · Stop '.$stop->sequence,
                    'owner' => trim(($stop->pickup_time ?: '').($stop->drop_time ? ' · Drop '.$stop->drop_time : '')) ?: '—',
                    'updated' => optional($stop->updated_at)->format('d M Y') ?: '—',
                    'status' => 'Active',
                ])->all(),
                $module === 'transport' && $screen === 'allocation' => StudentTransportAllocation::query()->where('school_id', $school->getKey())->with(['student', 'transportRoute', 'routeStop'])->latest()->limit(100)->get()->map(fn (StudentTransportAllocation $allocation): array => [
                    'id' => $allocation->id,
                    'name' => $allocation->student?->full_name ?: 'Student #'.$allocation->student_id,
                    'detail' => ($allocation->transportRoute?->name ?: 'Route').($allocation->routeStop ? ' · '.$allocation->routeStop->name : ''),
                    'owner' => 'From '.($allocation->starts_on?->format('d M Y') ?: '—'),
                    'updated' => optional($allocation->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($allocation->status),
                ])->all(),
                $module === 'transport' && $screen === 'maintenance' => VehicleMaintenance::query()->where('school_id', $school->getKey())->with('vehicle')->latest('serviced_on')->limit(100)->get()->map(fn (VehicleMaintenance $record): array => [
                    'id' => $record->id,
                    'name' => $record->title,
                    'detail' => ($record->vehicle?->registration_number ?: 'Vehicle').' · '.ucfirst($record->type).($record->vendor ? ' · '.$record->vendor : ''),
                    'owner' => number_format((float) $record->cost, 2).($record->next_due_on ? ' · Next '.$record->next_due_on->format('d M Y') : ''),
                    'updated' => optional($record->serviced_on)?->format('d M Y') ?: '—',
                    'status' => ucfirst($record->status),
                ])->all(),
                $module === 'payroll' && $screen === 'salary-structure' => SalaryStructure::query()->where('school_id', $school->getKey())->with('user')->orderByDesc('effective_from')->limit(100)->get()->map(fn (SalaryStructure $structure): array => [
                    'id' => $structure->id,
                    'name' => $structure->user?->name ?: 'Employee #'.$structure->user_id,
                    'detail' => ucfirst(str_replace('_', ' ', (string) $structure->user?->role)).' · Basic '.number_format((float) $structure->basic_salary, 2),
                    'owner' => 'Allowances '.number_format($structure->allowancesTotal(), 2).' · Deductions '.number_format($structure->deductionsTotal(), 2),
                    'updated' => optional($structure->effective_from)?->format('d M Y') ?: '—',
                    'status' => ucfirst($structure->status),
                ])->all(),
                $module === 'payroll' && $screen === 'payroll-run' => PayrollRun::query()->where('school_id', $school->getKey())->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get()->map(fn (PayrollRun $run): array => [
                    'id' => $run->id,
                    'name' => $run->period_label,
                    'detail' => $run->employee_count.' employees · Net '.number_format((float) $run->net_total, 2),
                    'owner' => 'Gross '.number_format((float) $run->gross_total, 2),
                    'updated' => optional($run->generated_at)?->format('d M Y') ?: optional($run->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($run->status),
                ])->all(),
                $module === 'payroll' && $screen === 'deductions' => Payslip::query()->where('school_id', $school->getKey())->with('payrollRun')->latest()->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => collect($payslip->lines ?? [])->where('type', 'deduction')->pluck('name')->implode(', ') ?: 'No deductions',
                    'owner' => number_format((float) $payslip->deductions_total, 2),
                    'updated' => optional($payslip->payrollRun?->generated_at)?->format('d M Y') ?: optional($payslip->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($payslip->status),
                ])->all(),
                $module === 'payroll' && $screen === 'approvals' => PayrollRun::query()->where('school_id', $school->getKey())->where('status', PayrollRun::STATUS_GENERATED)->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get()->map(fn (PayrollRun $run): array => [
                    'id' => $run->id,
                    'name' => $run->period_label,
                    'detail' => $run->employee_count.' employees awaiting approval',
                    'owner' => 'Net '.number_format((float) $run->net_total, 2),
                    'updated' => optional($run->generated_at)?->format('d M Y') ?: '—',
                    'status' => 'Awaiting approval',
                ])->all(),
                $module === 'payroll' && $screen === 'payslip' => Payslip::query()->where('school_id', $school->getKey())->with('payrollRun')->latest()->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => ($payslip->payrollRun?->period_label ?: 'Payroll').' · Gross '.number_format((float) $payslip->gross_salary, 2),
                    'owner' => 'Net '.number_format((float) $payslip->net_salary, 2),
                    'updated' => optional($payslip->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($payslip->status),
                ])->all(),
                $module === 'payroll' && $screen === 'payment-history' => Payslip::query()->where('school_id', $school->getKey())->where('status', Payslip::STATUS_PAID)->with('payrollRun')->latest('payment_date')->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => ($payslip->payrollRun?->period_label ?: 'Payroll').($payslip->payment_reference ? ' · '.$payslip->payment_reference : ''),
                    'owner' => number_format((float) $payslip->net_salary, 2),
                    'updated' => optional($payslip->payment_date)?->format('d M Y') ?: '—',
                    'status' => 'Paid',
                ])->all(),
                $module === 'inventory' && $screen === 'items' => InventoryItem::query()->where('school_id', $school->getKey())->with(['category', 'warehouse'])->orderBy('name')->limit(100)->get()->map(fn (InventoryItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'detail' => trim($item->sku.($item->category?->name ? ' · '.$item->category->name : '').($item->warehouse?->name ? ' · '.$item->warehouse->name : '')),
                    'owner' => $item->onHand().' '.$item->unit.' on hand',
                    'updated' => optional($item->updated_at)->format('d M Y') ?: '—',
                    'status' => ! $item->is_active ? 'Inactive' : ($item->isLowStock() ? 'Low stock' : 'Active'),
                ])->all(),
                $module === 'inventory' && $screen === 'categories' => InventoryCategory::query()->where('school_id', $school->getKey())->withCount('items')->orderBy('name')->limit(100)->get()->map(fn (InventoryCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'detail' => $category->description ?: '—',
                    'owner' => $category->items_count.' items',
                    'updated' => optional($category->updated_at)->format('d M Y') ?: '—',
                    'status' => $category->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'inventory' && $screen === 'warehouses' => InventoryWarehouse::query()->where('school_id', $school->getKey())->withCount(['items', 'movements'])->orderBy('name')->limit(100)->get()->map(fn (InventoryWarehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'detail' => $warehouse->location ?: '—',
                    'owner' => $warehouse->items_count.' items · '.$warehouse->movements_count.' movements',
                    'updated' => optional($warehouse->updated_at)->format('d M Y') ?: '—',
                    'status' => $warehouse->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'inventory' && $screen === 'stock-movements' => StockMovement::query()->where('school_id', $school->getKey())->with(['item', 'warehouse'])->latest('moved_at')->latest('id')->limit(100)->get()->map(fn (StockMovement $movement): array => [
                    'id' => $movement->id,
                    'name' => $movement->item?->name ?: 'Item #'.$movement->inventory_item_id,
                    'detail' => ucfirst($movement->type).' · '.($movement->quantity > 0 ? '+' : '').$movement->quantity.($movement->item ? ' '.$movement->item->unit : ''),
                    'owner' => trim(($movement->warehouse?->name ?: 'Main stock').' · '.($movement->moved_at?->format('d M Y') ?: '')),
                    'updated' => optional($movement->moved_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($movement->type),
                ])->all(),
                $module === 'inventory' && $screen === 'purchase-orders' => PurchaseOrder::query()->where('school_id', $school->getKey())->with('supplier')->withCount('items')->latest('id')->limit(100)->get()->map(fn (PurchaseOrder $order): array => [
                    'id' => $order->id,
                    'name' => $order->po_number,
                    'detail' => trim(($order->supplier?->name ?: 'Supplier').' · '.$order->items_count.' lines'),
                    'owner' => number_format((float) $order->total_amount, 2),
                    'updated' => optional($order->order_date)?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $order->status)),
                ])->all(),
                $module === 'inventory' && $screen === 'goods-receipts' => GoodsReceipt::query()->where('school_id', $school->getKey())->with('purchaseOrder')->latest('received_at')->latest('id')->limit(100)->get()->map(fn (GoodsReceipt $receipt): array => [
                    'id' => $receipt->id,
                    'name' => 'Receipt #'.$receipt->id,
                    'detail' => ($receipt->purchaseOrder?->po_number ?: 'Purchase order').' · '.count($receipt->lines ?? []).' lines',
                    'owner' => trim(($receipt->invoice_reference ? 'Invoice '.$receipt->invoice_reference : '').($receipt->invoice_amount !== null ? ' · '.number_format((float) $receipt->invoice_amount, 2) : '')) ?: '—',
                    'updated' => optional($receipt->received_at)?->format('d M Y') ?: '—',
                    'status' => 'Recorded',
                ])->all(),
                $module === 'inventory' && $screen === 'assets' => SchoolAsset::query()->where('school_id', $school->getKey())->with('assignedTo')->orderBy('asset_tag')->limit(100)->get()->map(fn (SchoolAsset $asset): array => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'detail' => trim($asset->asset_tag.($asset->assignedTo?->name ? ' · '.$asset->assignedTo->name : '')),
                    'owner' => $asset->location ?: '—',
                    'updated' => optional($asset->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($asset->status),
                ])->all(),
                $module === 'hostel' && $screen === 'hostels' => Hostel::query()->where('school_id', $school->getKey())->with('warden')->withCount(['rooms', 'activeAllocations'])->orderBy('name')->limit(100)->get()->map(fn (Hostel $hostel): array => [
                    'id' => $hostel->id,
                    'name' => $hostel->name,
                    'detail' => trim(ucfirst($hostel->type).($hostel->location ? ' · '.$hostel->location : '').($hostel->warden?->name ? ' · Warden '.$hostel->warden->name : '')),
                    'owner' => $hostel->rooms_count.' rooms · '.$hostel->active_allocations_count.' residents',
                    'updated' => optional($hostel->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($hostel->status),
                ])->all(),
                $module === 'hostel' && in_array($screen, ['room-layout', 'bed-availability'], true) => HostelRoom::query()->where('school_id', $school->getKey())->with('hostel')->withCount('activeAllocations')->orderBy('room_number')->limit(100)->get()->map(fn (HostelRoom $room): array => [
                    'id' => $room->id,
                    'name' => ($room->hostel?->name ?: 'Hostel').' · Room '.$room->room_number,
                    'detail' => trim(($room->floor ? 'Floor '.$room->floor.' · ' : '').($room->room_type ? ucfirst($room->room_type).' · ' : '').$room->capacity.' beds'),
                    'owner' => $room->active_allocations_count.' occupied · '.max(0, $room->capacity - $room->active_allocations_count).' available',
                    'updated' => optional($room->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($room->status),
                ])->all(),
                $module === 'hostel' && $screen === 'allocation' => HostelAllocation::query()->where('school_id', $school->getKey())->with(['hostel', 'room', 'student'])->latest('allocated_on')->latest('id')->limit(100)->get()->map(fn (HostelAllocation $allocation): array => [
                    'id' => $allocation->id,
                    'name' => $allocation->student?->full_name ?: 'Student #'.$allocation->student_id,
                    'detail' => trim(($allocation->hostel?->name ?: 'Hostel').' · Room '.($allocation->room?->room_number ?: '—').($allocation->bed_label ? ' · Bed '.$allocation->bed_label : '')),
                    'owner' => 'Since '.($allocation->allocated_on?->format('d M Y') ?: '—'),
                    'updated' => optional($allocation->checked_out_on)?->format('d M Y') ?: optional($allocation->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $allocation->status)),
                ])->all(),
                $module === 'hostel' && $screen === 'attendance' => HostelAttendance::query()->where('school_id', $school->getKey())->with(['hostel', 'student'])->latest('attendance_date')->latest('id')->limit(100)->get()->map(fn (HostelAttendance $record): array => [
                    'id' => $record->id,
                    'name' => $record->student?->full_name ?: 'Student #'.$record->student_id,
                    'detail' => trim(($record->hostel?->name ?: 'Hostel').($record->in_time ? ' · In '.$record->in_time : '').($record->out_time ? ' · Out '.$record->out_time : '')),
                    'owner' => $record->attendance_date?->format('d M Y') ?: '—',
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->status)),
                ])->all(),
                $module === 'hostel' && $screen === 'mess' => MessMenu::query()->where('school_id', $school->getKey())->with('hostel')->latest('menu_date')->limit(100)->get()->map(fn (MessMenu $menu): array => [
                    'id' => $menu->id,
                    'name' => ucfirst($menu->meal_type).($menu->title ? ' · '.$menu->title : ''),
                    'detail' => trim(($menu->hostel?->name ?: 'All hostels').' · '.$menu->menu_date?->format('d M Y')),
                    'owner' => Str::limit($menu->items, 60),
                    'updated' => optional($menu->menu_date)?->format('d M Y') ?: '—',
                    'status' => 'Published',
                ])->all(),
                $module === 'hostel' && $screen === 'complaints' => HostelComplaint::query()->where('school_id', $school->getKey())->with(['hostel', 'student'])->latest()->limit(100)->get()->map(fn (HostelComplaint $complaint): array => [
                    'id' => $complaint->id,
                    'name' => $complaint->title,
                    'detail' => trim(ucfirst($complaint->category).' · '.($complaint->hostel?->name ?: 'Hostel').($complaint->student?->full_name ? ' · '.$complaint->student->full_name : '')),
                    'owner' => Str::limit($complaint->description, 60),
                    'updated' => optional($complaint->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $complaint->status)),
                ])->all(),
                default => $school->workspaceRecords()
                    ->where('module', $module)
                    ->where('screen', $screen)
                    ->latest()
                    ->limit(200)
                    ->get()
                    ->map(fn (WorkspaceRecord $record): array => [
                        'id' => $record->id,
                        'name' => $record->name,
                        'detail' => $record->detail ?: '—',
                        'owner' => $record->owner ?: '—',
                        'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                        'effective_date' => $record->effective_date?->format('Y-m-d'),
                        'status' => ucfirst(str_replace('_', ' ', $record->status)),
                        'raw_status' => $record->status,
                        'notes' => $record->notes,
                    ])->all(),
            };
        } catch (Throwable $e) {
            Log::warning('operations.records_unavailable', ['exception' => $e::class, 'message' => substr($e->getMessage(), 0, 500)]);

            return [];
        }
    }

    private function columns(string $module): array
    {
        return [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']];
    }

    private function fields(string $module, string $screen): array
    {
        return [['label' => 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name'], ['label' => 'Owner or audience', 'type' => 'text', 'placeholder' => 'Select or enter an owner'], ['label' => 'Effective date', 'type' => 'date', 'placeholder' => 'Select a date'], ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending approval']], ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting context']];
    }

    private function detailBlocks(string $module, string $screen): array
    {
        return [['label' => 'Record', 'value' => ucfirst(str_replace('-', ' ', $screen))], ['label' => 'Owner', 'value' => 'School operations team'], ['label' => 'Last updated', 'value' => '—'], ['label' => 'Audit trail', 'value' => 'Available to permitted users']];
    }

    private function usesGenericRecords(string $module, string $screen): bool
    {
        return ! in_array($module.'|'.$screen, [
            'front-office|enquiries',
            'front-office|visitors',
            'front-office|appointments',
            'front-office|complaints',
            'front-office|correspondence',
            'front-office|pickup-authorization',
            'communication|announcements',
            'communication|inbox',
            'communication|compose',
            'communication|templates',
            'communication|scheduled-messages',
            'communication|delivery-history',
            'events|calendar',
            'events|create-event',
            'events|participants',
            'events|attendance',
            'health|student-profile',
            'health|emergency-contacts',
            'health|incidents',
            'help-desk|tickets',
            'help-desk|create-ticket',
            'help-desk|replies',
            'help-desk|attachments',
            'help-desk|resolution',
            'certificates|templates',
            'certificates|student-selection',
            'certificates|preview',
            'certificates|generation',
            'id-cards|templates',
            'id-cards|bulk-generation',
            'id-cards|printing',
            'hr|employee-list',
            'hr|create-employee',
            'hr|departments',
            'hr|employee-profile',
            'hr|designations',
            'hr|onboarding',
            'hr|recruitment',
            'hr|leave',
            'hr|offboarding',
            'settings|profile',
            'settings|branding',
            'settings|branches',
            'settings|academic',
            'settings|general',
            'settings|roles',
            'settings|permissions',
            'settings|users',
            'settings|notifications',
            'settings|security',
            'settings|audit-logs',
            'reports|categories',
            'reports|filters',
            'reports|student-reports',
            'reports|attendance-reports',
            'reports|financial-reports',
            'library|catalogue',
            'library|add-book',
            'library|book-copies',
            'library|issue',
            'library|return',
            'library|reservation',
            'library|overdue',
            'library|stock-verification',
            'transport|vehicles',
            'transport|drivers',
            'transport|route-builder',
            'transport|stops',
            'transport|allocation',
            'transport|authorized-tracking',
            'transport|maintenance',
            'payroll|salary-structure',
            'payroll|payroll-run',
            'payroll|deductions',
            'payroll|approvals',
            'payroll|payslip',
            'payroll|payment-history',
            'inventory|items',
            'inventory|categories',
            'inventory|warehouses',
            'inventory|stock-movements',
            'inventory|purchase-orders',
            'inventory|goods-receipts',
            'inventory|assets',
            'hostel|hostels',
            'hostel|room-layout',
            'hostel|bed-availability',
            'hostel|allocation',
            'hostel|attendance',
            'hostel|mess',
            'hostel|complaints',
        ], true);
    }

    /**
     * @return list<string>
     */
    private function recordStatuses(): array
    {
        return array_keys(WorkspaceRecord::STATUSES);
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
        abort_unless(app(PermissionService::class)->allowsAnyScopeForAction($request->user(), $permission), 403, 'Permission denied.');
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
        abort_unless($request->user(), 401);
        abort_unless(in_array($request->user()->role, ['school_admin', 'school_owner', 'super_admin'], true), 403);
        abort_unless(app(PermissionService::class)->allowsForAction($request->user(), $permission), 403, 'Permission denied.');
    }
}
