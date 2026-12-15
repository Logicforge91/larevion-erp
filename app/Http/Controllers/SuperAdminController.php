<?php

namespace App\Http\Controllers;

use App\Models\AttendanceNotificationLog;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\FeatureFlag;
use App\Models\MarketplaceOrder;
use App\Models\OrderReturn;
use App\Models\Permission;
use App\Models\PlatformTransaction;
use App\Models\ProductCategory;
use App\Models\RefundRequest;
use App\Models\Role;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\VendorSchoolAssignment;
use App\Models\VendorSettlement;
use App\Repositories\TenantRepository;
use App\Services\PermissionService;
use App\Services\PlatformAuditService;
use App\Services\RoleService;
use App\Services\SchoolApprovalService;
use App\Services\SchoolOnboardingService;
use App\Services\SiteContentService;
use App\Services\TenantProvisioningService;
use App\Support\DashboardShell;
use App\Support\PortalNavigation;
use App\Support\SchoolWorkspace;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace, private readonly DashboardShell $shell, private readonly PortalNavigation $portalNavigation) {}

    public function storeSchool(Request $request, SchoolOnboardingService $onboarding, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'plan_id' => ['sometimes', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $data['documents'] = collect($request->file('documents', []))->map(fn ($file): array => ['type' => 'registration', 'file' => $file])->all();
        $school = $onboarding->register($data);
        $audit->record($request, 'platform.school.registered', $school);

        return redirect()->route('super-admin.module', ['module' => 'school-approvals'])->with('status', "School {$school->name} submitted for approval.");
    }

    public function storeDirectorySchool(Request $request, TenantProvisioningService $provisioning, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validateWithBag('createSchool', [
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'branch_code' => ['nullable', 'string', 'max:30', 'alpha_dash'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);

        $school = DB::transaction(function () use ($data, $provisioning, $request): School {
            $tenant = $provisioning->register([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $data['name'],
            ], $request->user());
            $school = School::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->firstOrFail();
            $school->update([
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => $data['status'],
            ]);

            if (! empty($data['branch_name'])) {
                Branch::withoutGlobalScope(TenantScope::class)
                    ->where('school_id', $school->id)
                    ->where('code', 'MAIN')
                    ->firstOrFail()
                    ->update([
                        'name' => $data['branch_name'],
                        'code' => ($data['branch_code'] ?? null) ?: 'MAIN',
                    ]);
            }

            $schoolAdmin = User::withoutGlobalScope(TenantScope::class)->create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'role' => 'school_admin',
                'school_id' => $school->id,
                'is_active' => true,
            ]);
            $schoolAdmin->forceFill(['email_verified_at' => now()])->save();
            TenantMembership::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'user_id' => $schoolAdmin->id,
                'role' => 'school_admin',
                'status' => 'active',
            ]);
            $tenant->forceFill(['status' => $data['status'] === 'active' ? 'active' : 'suspended'])->save();

            return $school->refresh();
        });

        $audit->record($request, 'platform.school.directory_created', $school);

        return back()->with('status', "School {$school->name} created. The school administrator can sign in at ".route('login', ['module' => 'school_admin'], false).'.');
    }

    public function updateSchool(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('schools', 'slug')->ignore($school->id)],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'pending', 'approved', 'rejected'])],
        ]);
        $data['slug'] = $this->schoolSlug(($data['slug'] ?? null) ?: $data['name'], $school->id);
        $school->fill($data)->save();
        $audit->record($request, 'platform.school.updated', $school, ['fields' => array_keys($data)]);

        return back()->with('status', "School {$school->name} updated.");
    }

    public function destroySchool(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $deleteBlockReason = $this->schoolDeletionBlockReason($school);
        if ($deleteBlockReason !== null) {
            throw ValidationException::withMessages(['school' => $deleteBlockReason]);
        }

        $audit->record($request, 'platform.school.deleted', $school);
        $school->delete();

        return back()->with('status', 'School deleted from the directory.');
    }

    public function bulkSchoolAction(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['archive', 'activate', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ]);
        $schools = School::withoutGlobalScope(TenantScope::class)->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($data, $schools, $request, $audit): void {
            foreach ($schools as $school) {
                if ($data['action'] === 'delete') {
                    $deleteBlockReason = $this->schoolDeletionBlockReason($school);
                    if ($deleteBlockReason !== null) {
                        throw ValidationException::withMessages(['schools' => "{$school->name}: {$deleteBlockReason}"]);
                    }

                    $audit->record($request, 'platform.school.deleted', $school, ['bulk' => true]);
                    $school->delete();

                    continue;
                }

                $school->update(['status' => $data['action'] === 'archive' ? 'inactive' : 'active']);
                $audit->record($request, 'platform.school.status_changed', $school, ['status' => $school->status, 'bulk' => true]);
            }
        });

        return back()->with('status', sprintf('%d school%s updated.', $schools->count(), $schools->count() === 1 ? '' : 's'));
    }

    private function schoolDeletionBlockReason(School $school): ?string
    {
        if ($school->tenant_id) {
            return 'This school has a provisioned workspace. Set its status to inactive or suspended instead.';
        }

        if ($school->students()->withoutGlobalScope(TenantScope::class)->exists()) {
            return 'This school has students. Archive or deactivate it instead.';
        }

        if ($school->users()->withoutGlobalScope(TenantScope::class)->exists()) {
            return 'This school has users. Archive or deactivate it instead.';
        }

        return null;
    }

    public function importSchools(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'The import file could not be read.']);
        }

        try {
            if (fread($handle, 3) !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            $headers = fgetcsv($handle, escape: '');
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['file' => 'The CSV file must contain a header row.']);
            }
            $headers = array_map(fn ($header): string => Str::snake(trim((string) $header)), $headers);
            if (! in_array('name', $headers, true) || in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)) {
                throw ValidationException::withMessages(['file' => 'The CSV needs unique, non-empty column names, including a name column.']);
            }

            $created = DB::transaction(function () use ($handle, $headers): int {
                $created = 0;
                $rowNumber = 1;
                while (($values = fgetcsv($handle, escape: '')) !== false) {
                    $rowNumber++;
                    $values = array_map(function (?string $value): ?string {
                        $value = trim((string) $value);

                        return $value === '' ? null : $value;
                    }, $values);
                    if (array_filter($values, fn (?string $value): bool => $value !== null) === []) {
                        continue;
                    }
                    if (count($values) > count($headers)) {
                        throw ValidationException::withMessages(['file' => "CSV row {$rowNumber} has more values than the header."]);
                    }

                    $row = array_combine($headers, array_pad($values, count($headers), null));
                    $validator = validator($row, [
                        'name' => ['required', 'string', 'max:180'],
                        'slug' => ['nullable', 'string', 'max:100'],
                        'address' => ['nullable', 'string', 'max:2000'],
                        'phone' => ['nullable', 'string', 'max:40'],
                        'email' => ['nullable', 'email', 'max:255'],
                        'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
                    ]);
                    if ($validator->fails()) {
                        throw ValidationException::withMessages(['file' => array_map(
                            fn (string $error): string => "CSV row {$rowNumber}: {$error}",
                            $validator->errors()->all(),
                        )]);
                    }

                    $data = $validator->validated();
                    School::withoutGlobalScope(TenantScope::class)->create([
                        ...$data,
                        'slug' => $this->schoolSlug($data['slug'] ?? $data['name']),
                        'status' => $data['status'] ?? 'active',
                    ]);
                    $created++;
                }
                if ($created === 0) {
                    throw ValidationException::withMessages(['file' => 'The CSV file has no school records to import.']);
                }

                return $created;
            });
        } finally {
            fclose($handle);
        }
        $audit->record($request, 'platform.school.imported', null, ['count' => $created]);

        return back()->with('status', "{$created} school".($created === 1 ? '' : 's').' imported.');
    }

    public function storeBranch(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($data['school_id']);
        validator($data, ['code' => [Rule::unique('branches', 'code')->where(fn ($query) => $query->where('school_id', $school->id))]])->validate();
        $branch = Branch::withoutGlobalScope(TenantScope::class)->create($data);
        $audit->record($request, 'platform.branch.created', $branch);

        return back()->with('status', "Branch {$branch->name} created.");
    }

    public function updateBranch(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $branch = Branch::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('branches', 'code')->where(fn ($query) => $query->where('school_id', $branch->school_id))->ignore($branch->id)],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);
        $branch->update($data);
        $audit->record($request, 'platform.branch.updated', $branch);

        return back()->with('status', "Branch {$branch->name} updated.");
    }

    public function destroyBranch(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $branch = Branch::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        abort_if($branch->students()->withoutGlobalScope(TenantScope::class)->exists(), 409, 'Branches with students cannot be deleted. Deactivate the branch instead.');
        $audit->record($request, 'platform.branch.deleted', $branch);
        $branch->delete();

        return back()->with('status', 'Branch deleted.');
    }

    public function updateUserStatus(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $user->update(['is_active' => $data['is_active']]);
        $audit->record($request, 'platform.user.status_changed', $user, ['is_active' => $user->is_active]);

        return back()->with('status', "User {$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
    }

    public function storeUser(Request $request, RoleService $roles, PlatformAuditService $audit): RedirectResponse
    {
        $managedRoles = WorkspaceRegistry::invitableRoles();
        $schoolRoles = array_values(array_diff($managedRoles, ['super_admin']));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in($managedRoles)],
            'school_id' => [
                'nullable',
                'integer',
                Rule::requiredIf(in_array($request->input('role'), $schoolRoles, true)),
                Rule::excludeIf($request->input('role') === 'super_admin'),
                Rule::exists('schools', 'id')->where(fn ($query) => $query->where('status', 'active')->whereNotNull('tenant_id')),
            ],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);

        $school = null;
        $tenant = null;
        if ($data['role'] !== 'super_admin') {
            $school = School::withoutGlobalScope(TenantScope::class)
                ->with('tenant')
                ->whereKey($data['school_id'])
                ->where('status', 'active')
                ->firstOrFail();
            $tenant = $school->tenant;
            abort_unless($tenant?->status === 'active', 422, 'The selected school workspace is not active.');
        }

        $user = DB::transaction(function () use ($data, $school, $tenant, $request, $roles): User {
            $user = User::withoutGlobalScope(TenantScope::class)->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'school_id' => $school?->getKey(),
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($school && $tenant) {
                TenantMembership::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->getKey(),
                    'user_id' => $user->getKey(),
                    'role' => $data['role'],
                    'status' => 'active',
                ]);
                $role = Role::withoutGlobalScope(TenantScope::class)
                    ->whereNull('tenant_id')
                    ->where('slug', $data['role'])
                    ->firstOrFail();
                $roles->assign($tenant, $user, [$role->getKey()], $request->user());
            }

            return $user;
        });

        $audit->record($request, 'platform.user.created', $user, [
            'role' => $user->role,
            'school_id' => $school?->getKey(),
            'tenant_id' => $tenant?->getKey(),
        ]);

        return back()->with('status', "User {$user->name} created and connected to ".($school?->name ?: 'the platform').'.');
    }

    public function storeCoupon(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $this->validatedCoupon($request);
        $coupon = SubscriptionCoupon::query()->create($data);
        $audit->record($request, 'platform.subscription_coupon.created', $coupon);

        return back()->with('status', "Coupon {$coupon->code} created.");
    }

    public function updateCoupon(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $coupon = SubscriptionCoupon::query()->findOrFail($id);
        $data = $this->validatedCoupon($request, $coupon->id);
        $coupon->update($data);
        $audit->record($request, 'platform.subscription_coupon.updated', $coupon);

        return back()->with('status', "Coupon {$coupon->code} updated.");
    }

    public function destroyCoupon(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $coupon = SubscriptionCoupon::query()->findOrFail($id);
        abort_if($coupon->subscriptions()->exists(), 409, 'Coupons used by subscriptions cannot be deleted. Deactivate the coupon instead.');
        $audit->record($request, 'platform.subscription_coupon.deleted', $coupon);
        $coupon->delete();

        return back()->with('status', 'Coupon deleted.');
    }

    public function storeCategory(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $this->validatedCategory($request);
        $category = ProductCategory::query()->create($data);
        $audit->record($request, 'platform.product_category.created', $category);

        return back()->with('status', "Category {$category->name} created.");
    }

    public function updateCategory(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $category = ProductCategory::query()->findOrFail($id);
        $data = $this->validatedCategory($request, $category);
        $category->update($data);
        $audit->record($request, 'platform.product_category.updated', $category);

        return back()->with('status', "Category {$category->name} updated.");
    }

    public function destroyCategory(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $category = ProductCategory::query()->findOrFail($id);
        abort_if($category->products()->exists(), 409, 'Categories with products cannot be deleted. Archive the category instead.');
        $audit->record($request, 'platform.product_category.deleted', $category);
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    public function storeCommission(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $commission = CommissionRule::query()->create($this->validatedCommission($request));
        $audit->record($request, 'platform.commission_rule.created', $commission);

        return back()->with('status', "Commission rule {$commission->name} created.");
    }

    public function updateCommission(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $commission = CommissionRule::query()->findOrFail($id);
        $commission->update($this->validatedCommission($request));
        $audit->record($request, 'platform.commission_rule.updated', $commission);

        return back()->with('status', "Commission rule {$commission->name} updated.");
    }

    public function destroyCommission(Request $request, int $id, PlatformAuditService $audit): RedirectResponse
    {
        $commission = CommissionRule::query()->findOrFail($id);
        $commission->delete();
        $audit->record($request, 'platform.commission_rule.deleted', $commission);

        return back()->with('status', 'Commission rule deleted.');
    }

    public function approveSchool(Request $request, int $id, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $school = $approvals->approve($id, $request->user(), $data['notes'] ?? null);
        $audit->record($request, 'platform.school.approved', $school);

        return back()->with('status', "School {$school->name} approved and owner invitation sent.");
    }

    public function rejectSchool(Request $request, int $id, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:2000']]);
        $school = $approvals->reject($id, $request->user(), $data['notes']);
        $audit->record($request, 'platform.school.rejected', $school);

        return back()->with('status', "School {$school->name} rejected.");
    }

    public function reviewSchoolDocument(Request $request, int $id, int $document, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $schoolDocument = $school->documents()->withoutGlobalScope(TenantScope::class)->findOrFail($document);
        $verified = $request->boolean('verified');
        $approvals->reviewDocument($school, $schoolDocument, $request->user(), $verified, $request->input('note'));
        $audit->record($request, $verified ? 'platform.school_document.verified' : 'platform.school_document.rejected', $schoolDocument);

        return back()->with('status', $verified ? 'School document verified.' : 'School document rejected.');
    }

    public function show(Request $request, string $module, TenantRepository $tenants): View|RedirectResponse
    {
        if ($module === 'create-school') {
            return redirect()->route('super-admin.schools', ['create' => 1]);
        }

        if ($module === 'roles-permissions') {
            $target = $request->filled('edit_permission') || $request->filled('endpoint') ? 'permissions' : 'roles';
            $query = array_filter([
                'edit_role' => $request->query('edit_role'),
                'edit_permission' => $request->query('edit_permission'),
                'endpoint' => $request->query('endpoint'),
            ], fn ($value): bool => $value !== null && $value !== '');

            return redirect()->route('super-admin.module', ['module' => $target, ...$query]);
        }

        $school = $module === 'school-details' && $request->filled('school_id')
            ? School::withoutGlobalScope(TenantScope::class)
                ->with(['branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->withCount([
                    'students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    'users' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    'branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                ])->findOrFail($request->integer('school_id'))
            : $this->workspace->current();
        $schoolBranches = collect();
        if ($module === 'school-details' && $school->exists) {
            try {
                $schoolBranches = $school->relationLoaded('branches')
                    ? $school->branches
                    : $school->branches()->withoutGlobalScope(TenantScope::class)->get();
            } catch (\Throwable) {
                $schoolBranches = collect();
            }
        }
        $pages = [
            'school-details' => ['eyebrow' => 'School Management', 'title' => $school->name ?: 'School details', 'description' => 'Review the school profile, branches, users, subscription and recent activity.', 'action' => 'Edit school'],
            'branches' => ['eyebrow' => 'School Management', 'title' => 'Branches', 'description' => 'Review school branches, contacts, status and tenant assignments.', 'action' => 'Add branch'],
            'school-approvals' => ['eyebrow' => 'School Management', 'title' => 'School approvals', 'description' => 'Review registration requests and validate submitted documents before approval.', 'action' => null],
            'tenants' => ['eyebrow' => 'Platform Management', 'title' => 'Tenant workspaces', 'description' => 'Provision, configure and monitor isolated school workspaces.', 'action' => 'Create workspace'],
            'plans' => ['eyebrow' => 'Subscription', 'title' => 'Subscription plans', 'description' => 'Configure pricing, features and usage limits available to schools.', 'action' => 'Create plan'],
            'subscriptions' => ['eyebrow' => 'Subscription', 'title' => 'Subscriptions', 'description' => 'Track school plans, renewal dates and payment health across the platform.', 'action' => 'Export subscriptions'],
            'invoices' => ['eyebrow' => 'Subscription', 'title' => 'Invoices', 'description' => 'Review subscription invoices, due dates, payment status and downloadable documents.', 'action' => 'Export invoices'],
            'transactions' => ['eyebrow' => 'Subscription', 'title' => 'Transactions', 'description' => 'Review payment activity, gateways, amounts and settlement status.', 'action' => 'Export transactions'],
            'coupons' => ['eyebrow' => 'Subscription', 'title' => 'Coupons', 'description' => 'Manage promotional codes, eligibility, validity periods and redemption status.', 'action' => 'Create coupon'],
            'vendors' => ['eyebrow' => 'Vendor Management', 'title' => 'All vendors', 'description' => 'Manage vendor profiles, product catalogues, sales performance and status.', 'action' => 'Add vendor'],
            'vendor-approvals' => ['eyebrow' => 'Vendor Management', 'title' => 'Vendor approvals', 'description' => 'Review vendor onboarding, documents, compliance and approval decisions.', 'action' => null],
            'categories' => ['eyebrow' => 'Vendor Management', 'title' => 'Categories', 'description' => 'Organize marketplace products and manage category visibility.', 'action' => 'Add category'],
            'commissions' => ['eyebrow' => 'Vendor Management', 'title' => 'Commission management', 'description' => 'Create rules and filter commission rates by category and vendor.', 'action' => 'Add commission rule'],
            'settlements' => ['eyebrow' => 'Vendor Management', 'title' => 'Settlements', 'description' => 'Approve vendor payouts with a clear view of gross amount, deductions and net amount.', 'action' => 'Export settlements'],
            'products' => ['eyebrow' => 'Marketplace', 'title' => 'Products', 'description' => 'Review approved marketplace products, categories, vendors and publishing status.', 'action' => 'Export products'],
            'orders' => ['eyebrow' => 'Marketplace', 'title' => 'Orders', 'description' => 'Monitor marketplace orders, fulfilment, cancellations and delivery status.', 'action' => 'Export orders'],
            'returns' => ['eyebrow' => 'Marketplace', 'title' => 'Returns', 'description' => 'Review return requests, exchanges and supporting evidence.', 'action' => null],
            'refunds' => ['eyebrow' => 'Marketplace', 'title' => 'Refunds', 'description' => 'Review refund requests, payment references and approval status.', 'action' => null],
            'users' => ['eyebrow' => 'Administration', 'title' => 'Users', 'description' => 'Review platform users, workspace access, activation and suspension.', 'action' => 'Add user'],
            'roles' => ['eyebrow' => 'Administration', 'title' => 'Roles', 'description' => 'Create and manage workspace roles, their permission grants and assigned menus.', 'action' => null],
            'permissions' => ['eyebrow' => 'Administration', 'title' => 'Permissions', 'description' => 'Manage the permission catalogue and endpoint permission requirements.', 'action' => null],
            'roles-permissions' => ['eyebrow' => 'Administration', 'title' => 'Roles & permissions', 'description' => 'Review role, tenant, branch and record-level access policies.', 'action' => null],
            'support-tickets' => ['eyebrow' => 'Administration', 'title' => 'Support tickets', 'description' => 'Review school and vendor requests with status and priority context.', 'action' => null],
            'audit-logs' => ['eyebrow' => 'Administration', 'title' => 'Audit logs', 'description' => 'Trace platform changes by user, tenant, action and timestamp.', 'action' => 'Export audit log'],
            'notifications' => ['eyebrow' => 'Administration', 'title' => 'Notifications', 'description' => 'Review platform delivery logs and notification status.', 'action' => null],
            'settings' => ['eyebrow' => 'Administration', 'title' => 'Global settings', 'description' => 'Platform-wide configuration is managed through deployment configuration and tenant settings. Website content below is editable and applies to the public pages immediately.', 'action' => null],
        ];

        abort_unless(isset($pages[$module]), 404);

        $vendorAssignments = $module === 'vendor-approvals'
            ? VendorSchoolAssignment::withoutGlobalScope(TenantScope::class)->with([
                'vendor:id,business_name,email',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'name']),
            ])->where('status', 'pending')->latest()->get()
            : collect();
        $tenantRows = collect();
        $tenantFilters = [];
        $subscriptionFilters = [];
        $plans = collect();
        $activePlanOptions = collect();
        $moduleRows = collect();
        $schoolOptions = collect();
        $vendorOptions = collect();
        $schoolApprovals = collect();
        $tenantFeatures = ['admissions', 'students', 'attendance', 'finance', 'marketplace'];
        $featureFlags = collect();
        $settingsMetrics = [];
        $settingsOverview = [];
        $siteContentFields = [];
        if ($module === 'tenants') {
            $tenantFilters = $request->validate([
                'status' => ['nullable', Rule::in(['active', 'pending_activation', 'suspended', 'terminated'])],
                'plan' => ['nullable', 'string', 'max:60'],
                'search' => ['nullable', 'string', 'max:100'],
            ]);
            $tenantRows = $tenants->paginate(25, $tenantFilters['status'] ?? null, $tenantFilters['plan'] ?? null, $tenantFilters['search'] ?? null);
            $plans = SubscriptionPlan::query()->orderBy('name')->get(['code', 'name']);
            $tenantFeatures = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->pluck('key')->all() ?: $tenantFeatures;
        }

        if ($module === 'school-approvals') {
            $schoolApprovals = School::withoutGlobalScope(TenantScope::class)
                ->with([
                    'contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    'documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                ])
                ->withCount(['documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->where('status', 'pending')
                ->latest()
                ->get();
        } elseif ($module === 'plans') {
            $featureFlags = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->orderBy('label')->get(['key', 'label']);
            $moduleRows = SubscriptionPlan::query()->with(['features', 'limits'])->withCount('subscriptions')->latest()->get();
        } elseif ($module === 'branches') {
            $moduleRows = Branch::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->when($request->filled('school_id') && $school->exists, fn ($query) => $query->where('school_id', $school->getKey()))
                ->latest()->limit(100)->get();
            $schoolOptions = School::withoutGlobalScope(TenantScope::class)->orderBy('name')->get(['id', 'name']);
        } elseif ($module === 'subscriptions') {
            $activePlanOptions = SubscriptionPlan::query()->where('is_active', true)->orderBy('monthly_price')->orderBy('id')->get(['id', 'name']);
            $subscriptionFilters = $request->validate([
                'search' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(['trialing', 'active', 'grace_period', 'past_due', 'canceled', 'pending_activation'])],
            ]);
            $search = $subscriptionFilters['search'] ?? null;
            $status = $subscriptionFilters['status'] ?? null;
            $moduleRows = Subscription::withoutGlobalScope(TenantScope::class)->with([
                'plan',
                'pendingPlan',
                'tenant',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])->when($status, fn ($query) => $query->where('status', $status))
                ->when(filled($search), function ($query) use ($search): void {
                    $pattern = '%'.$search.'%';
                    $query->where(function ($query) use ($pattern): void {
                        $query->whereHas('school', fn ($schoolQuery) => $schoolQuery->withoutGlobalScope(TenantScope::class)->whereLike('name', $pattern))
                            ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery->whereLike('slug', $pattern))
                            ->orWhereHas('plan', fn ($planQuery) => $planQuery->whereLike('name', $pattern));
                    });
                })
                ->latest('id')
                ->paginate(25)
                ->appends($subscriptionFilters);
        } elseif ($module === 'invoices') {
            $moduleRows = SubscriptionInvoice::query()->with([
                'subscription' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->with(['plan', 'tenant', 'school' => fn ($schoolQuery) => $schoolQuery->withoutGlobalScope(TenantScope::class)]),
            ])->latest()->limit(100)->get();
        } elseif ($module === 'transactions') {
            $moduleRows = PlatformTransaction::query()->with(['tenant', 'invoice'])->latest('occurred_at')->limit(100)->get();
        } elseif ($module === 'vendors') {
            $moduleRows = Vendor::query()->withCount(['products', 'schoolAssignments'])->latest()->limit(100)->get();
        } elseif ($module === 'commissions') {
            $moduleRows = CommissionRule::query()->with('vendor:id,business_name')->orderBy('priority')->latest()->limit(100)->get();
        } elseif ($module === 'support-tickets') {
            $moduleRows = SupportTicket::withoutGlobalScope(TenantScope::class)->with([
                'tenant:id,name',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'requester:id,name,email',
            ])->latest()->limit(100)->get();
        } elseif ($module === 'audit-logs') {
            $moduleRows = AuditLog::withoutGlobalScopes()->with([
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'user' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])->latest()->limit(100)->get();
        } elseif ($module === 'users') {
            $moduleRows = User::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->when($request->filled('school_id') && $school->exists, fn ($query) => $query->where('school_id', $school->getKey()))
                ->latest()->limit(100)->get();
            $schoolOptions = School::withoutGlobalScope(TenantScope::class)
                ->where('status', 'active')
                ->whereNotNull('tenant_id')
                ->whereHas('tenant', fn ($query) => $query->where('status', 'active'))
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);
        } elseif ($module === 'coupons') {
            $moduleRows = SubscriptionCoupon::query()->latest()->limit(100)->get();
        } elseif ($module === 'categories') {
            $moduleRows = ProductCategory::query()->with('vendor')->withCount('products')->latest()->limit(100)->get();
            $vendorOptions = Vendor::query()->orderBy('business_name')->get(['id', 'business_name']);
        } elseif ($module === 'settlements') {
            $moduleRows = VendorSettlement::query()->with('vendor')->latest()->limit(100)->get();
        } elseif ($module === 'products') {
            $moduleRows = VendorProduct::query()->with(['vendor', 'categoryRecord'])->latest()->limit(100)->get();
        } elseif ($module === 'orders') {
            $moduleRows = MarketplaceOrder::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();
        } elseif ($module === 'returns') {
            $moduleRows = OrderReturn::withoutGlobalScope(TenantScope::class)->with(['order', 'requester'])->latest()->limit(100)->get();
        } elseif ($module === 'refunds') {
            $moduleRows = RefundRequest::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();
        } elseif (in_array($module, ['roles', 'permissions', 'roles-permissions'], true)) {
            abort_unless(app(PermissionService::class)->hasPlatformAccess($request->user()), 403);
            $moduleRows = Role::withoutGlobalScope(TenantScope::class)->with('tenant')->orderBy('name')->get();
            $permissions = Permission::query()->orderBy('module')->orderBy('name')->get();
            $accessTenants = Tenant::query()->orderBy('name')->get(['id', 'name']);
            $editRole = $moduleRows->find($request->integer('edit_role'));
            $editRole?->load('permissions');
            $canEditMenus = $editRole && $editRole->tenant_id === null;
            $menuOptions = $canEditMenus ? DB::table('workspace_menu_items')->orderBy('label')->get() : collect();
            $assignedMenus = $canEditMenus ? DB::table('role_menu_items')->where('role_id', $editRole->id)->orderBy('position')->get()->groupBy('placement') : collect();
            $endpoints = DB::table('route_permission_requirements')->distinct()->orderBy('endpoint')->pluck('endpoint');
            $endpoint = $request->query('endpoint');
            $endpointPermissions = $endpoints->containsStrict($endpoint)
                ? DB::table('route_permission_requirements')->where('endpoint', $endpoint)->pluck('permission_id')
                : collect();
            $editPermission = $permissions->find($request->integer('edit_permission'));
        } elseif ($module === 'notifications') {
            $moduleRows = AttendanceNotificationLog::withoutGlobalScope(TenantScope::class)->latest()->limit(100)->get();
        } elseif ($module === 'settings') {
            $featureFlags = FeatureFlag::query()
                ->withCount(['tenantFeatures as enabled_tenants_count' => fn ($query) => $query
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('enabled', true)])
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get(['key', 'label', 'description', 'module', 'is_active']);
            $settingsMetrics = [
                ['label' => 'Active workspaces', 'value' => Tenant::query()->where('status', 'active')->count(), 'detail' => 'Tenant access currently enabled'],
                ['label' => 'Schools in directory', 'value' => School::withoutGlobalScope(TenantScope::class)->count(), 'detail' => 'Platform school records'],
                ['label' => 'Active users', 'value' => User::withoutGlobalScope(TenantScope::class)->where('is_active', true)->count(), 'detail' => 'Accounts allowed to sign in'],
                ['label' => 'Enabled modules', 'value' => $featureFlags->where('is_active', true)->count(), 'detail' => 'Available to tenant plans'],
            ];
            $settingsOverview = [
                ['label' => 'Application', 'value' => (string) config('app.name', 'EduNexa'), 'detail' => 'Configured application name'],
                ['label' => 'Environment', 'value' => ucfirst((string) config('app.env', 'production')), 'detail' => config('app.debug') ? 'Debug mode is enabled' : 'Debug mode is disabled'],
                ['label' => 'Database', 'value' => strtoupper((string) config('database.default', 'mysql')), 'detail' => 'Primary application connection'],
                ['label' => 'Queue', 'value' => strtoupper((string) config('queue.default', 'sync')), 'detail' => 'Background job connection'],
                ['label' => 'Cache', 'value' => strtoupper((string) config('cache.default', 'file')), 'detail' => 'Application cache store'],
                ['label' => 'Session', 'value' => strtoupper((string) config('session.driver', 'file')), 'detail' => 'Authenticated session store'],
            ];
            $siteContentFields = app(SiteContentService::class)->editableFields();
        }
        if ($module === 'commissions') {
            $vendorOptions = Vendor::query()->orderBy('business_name')->get(['id', 'business_name']);
        }

        $sidebarGroups = $this->portalNavigation->groups('platform_menu', $request);
        $supportItem = collect($sidebarGroups)->pluck('items')->collapse()->firstWhere('key', 'support-tickets');

        return view('super-admin.module', [
            'shell' => DashboardShell::flatten($this->shell->build($request, [
                'workspace' => WorkspaceRegistry::edunexaWorkspace('platform'),
                'workspaceKey' => 'platform',
                'groups' => $sidebarGroups,
                'activeKey' => $module,
                'brand' => ['name' => 'EduNexa', 'accent' => '', 'descriptor' => 'ERP CONTROL CENTER', 'icon' => 'school'],
                'contextLabel' => 'Workspace',
                'contextTitle' => 'Platform workspace',
                'contextSubtitle' => 'Super Admin portal',
                'userRoleLabel' => 'Platform administrator',
                'showLogout' => true,
                'ariaLabel' => 'Super Admin navigation',
                'support' => $supportItem ? ['title' => 'Need a hand?', 'copy' => 'Open support workspace', 'href' => $supportItem['href'], 'label' => 'Support tickets'] : null,
                'school' => null,
                'resolveSchool' => false,
                'notifications' => [],
                'tasks' => [],
                'breadcrumbs' => [['label' => 'Super Admin'], ['label' => $pages[$module]['eyebrow']], ['label' => $pages[$module]['title']]],
            ])),
            'module' => $module,
            'page' => $pages[$module],
            'schoolScopeName' => $request->filled('school_id') && $school->exists ? $school->name : null,
            'school' => $school,
            'schoolBranches' => $schoolBranches,
            'vendorAssignments' => $vendorAssignments,
            'tenantRows' => $tenantRows,
            'tenantFilters' => $tenantFilters,
            'plans' => $plans,
            'activePlanOptions' => $activePlanOptions,
            'moduleRows' => $moduleRows,
            ...((in_array($module, ['roles', 'permissions', 'roles-permissions'], true)) ? [...compact('permissions', 'accessTenants', 'editRole', 'editPermission', 'endpoints', 'endpoint', 'endpointPermissions', 'menuOptions', 'assignedMenus'), 'accessSection' => $module === 'roles-permissions' ? 'roles' : $module] : []),
            'subscriptionFilters' => $subscriptionFilters,
            'schoolOptions' => $schoolOptions,
            'vendorOptions' => $vendorOptions,
            'schoolApprovals' => $schoolApprovals,
            'tenantFeatures' => $tenantFeatures,
            'featureFlags' => $featureFlags,
            'settingsMetrics' => $settingsMetrics,
            'settingsOverview' => $settingsOverview,
            'siteContentFields' => $siteContentFields,
            'listingColumns' => $this->listingColumns($module),
        ]);
    }

    private function schoolSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'school';
        $slug = $base;
        $suffix = 2;
        while (School::withoutGlobalScope(TenantScope::class)->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '<>', $ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return array<string, mixed> */
    private function validatedCoupon(Request $request, ?int $couponId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('subscription_coupons', 'code')->ignore($couponId)],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_amount' => ['required', 'integer', 'min:1'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if($data['discount_type'] === 'percent' && $data['discount_amount'] > 100, 422, 'Percent discounts cannot exceed 100.');

        return $data;
    }

    /** @return array<string, mixed> */
    private function validatedCategory(Request $request, ?ProductCategory $category = null): array
    {
        $data = $request->validate([
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $vendorId = $data['vendor_id'] ?? null;
        $duplicate = ProductCategory::query()->where('vendor_id', $vendorId)->where('slug', $data['slug'])->when($category, fn ($query) => $query->where('id', '<>', $category->id))->exists();
        abort_if($duplicate, 422, 'This category slug is already used for the selected vendor.');

        return $data;
    }

    /** @return array<string, mixed> */
    private function validatedCommission(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'category' => ['nullable', 'string', 'max:120'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'priority' => ['required', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);
    }

    /** @return array<int, string> */
    private function listingColumns(string $module): array
    {
        return match ($module) {
            'branches' => ['Branch', 'School', 'Contact', 'Status'],
            'plans' => ['Plan', 'Price', 'Schools', 'Status'],
            'subscriptions' => ['School', 'Plan', 'Renewal', 'Payment status'],
            'invoices' => ['Invoice', 'School', 'Amount', 'Status'],
            'transactions' => ['Transaction ID', 'Amount', 'Gateway', 'Status'],
            'vendors' => ['Vendor', 'Products', 'Sales', 'Status'],
            'categories' => ['Category', 'Products', 'Commission', 'Status'],
            'commissions' => ['Rule', 'Category', 'Vendor', 'Rate'],
            'settlements' => ['Vendor', 'Gross amount', 'Deductions', 'Net amount'],
            'products' => ['Product', 'Vendor', 'Category', 'Status'],
            'orders' => ['Order', 'School', 'Vendor', 'Status'],
            'returns', 'refunds' => ['Request', 'Order', 'Amount', 'Status'],
            'users' => ['User', 'Role', 'Tenant', 'Status'],
            'roles' => ['Role', 'Modules', 'Scope', 'Status'],
            'permissions' => ['Permission', 'Module', 'Action', 'Status'],
            'roles-permissions' => ['Role', 'Modules', 'Scope', 'Status'],
            'support-tickets' => ['Ticket', 'Requester', 'Priority', 'Status'],
            'audit-logs' => ['User', 'Action', 'Tenant', 'Timestamp'],
            'notifications' => ['Notification', 'Audience', 'Channel', 'Status'],
            default => ['Record', 'Details', 'Owner', 'Status'],
        };
    }
}
