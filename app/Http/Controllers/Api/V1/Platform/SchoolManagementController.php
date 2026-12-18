<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Events\BranchCreated;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolDocument;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\AuthorizationService;
use App\Services\PermissionService;
use App\Services\PlatformAuditService;
use App\Services\SchoolApprovalService;
use App\Services\SchoolOnboardingService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SchoolManagementController extends Controller
{
    public function platformSchools(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['active', 'pending', 'inactive', 'approved', 'rejected', 'suspended'])],
            'branch' => ['sometimes', 'nullable', 'string', 'max:150'],
            'plan' => ['sometimes', 'nullable', 'string', 'max:120'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort' => ['sometimes', 'nullable', Rule::in(['name', 'students', 'status', 'updated'])],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = School::withoutGlobalScope(TenantScope::class)
            ->with([
                'contacts' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'tenant',
            ])
            ->withCount([
                'branches' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'students' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'documents' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            ]);
        $query->when($data['status'] ?? null, fn ($schools, string $status) => $schools->where('status', $status))
            ->when($data['branch'] ?? null, fn ($schools, string $branch) => $schools->whereHas('branches', fn ($branches) => $branches
                ->withoutGlobalScope(TenantScope::class)
                ->where('name', $branch)))
            ->when($data['plan'] ?? null, fn ($schools, string $plan) => $schools->whereHas('subscriptions', fn ($subscriptions) => $subscriptions
                ->withoutGlobalScope(TenantScope::class)
                ->whereHas('plan', fn ($plans) => $plans->where('name', $plan))))
            ->when($data['search'] ?? null, function ($schools, string $search): void {
                $pattern = '%'.trim($search).'%';
                $schools->where(function ($searchQuery) use ($pattern): void {
                    $searchQuery->whereLike('name', $pattern)
                        ->orWhereLike('email', $pattern)
                        ->orWhereLike('slug', $pattern)
                        ->orWhereHas('branches', fn ($branches) => $branches
                            ->withoutGlobalScope(TenantScope::class)
                            ->whereLike('name', $pattern))
                        ->orWhereHas('subscriptions', fn ($subscriptions) => $subscriptions
                            ->withoutGlobalScope(TenantScope::class)
                            ->whereHas('plan', fn ($plans) => $plans->whereLike('name', $pattern)));
                });
            });

        $direction = $data['direction'] ?? 'desc';
        $sort = $data['sort'] ?? 'updated';
        match ($sort) {
            'students' => $query->orderBy('students_count', $direction),
            'status' => $query->orderBy('status', $direction),
            'name' => $query->orderBy('name', $direction),
            default => $query->orderBy('updated_at', $direction),
        };

        return response()->json($query->paginate($data['per_page'] ?? 25));
    }

    public function register(Request $request, SchoolOnboardingService $onboarding, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['sometimes', 'string', 'max:100', 'alpha_dash'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['sometimes', 'timezone'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'plan_id' => ['sometimes', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'in:registration,ownership,tax,accreditation,address_proof'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $school = $onboarding->register($data);
        $audit->record($request, 'platform.school.registered', $school);

        return response()->json(['message' => 'School application submitted for review.', 'data' => $school], 201);
    }

    public function approve(Request $request, string $id, SchoolApprovalService $approvals, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $school = $approvals->approve((int) $id, $request->user(), $data['notes'] ?? null);
        $audit->record($request, 'platform.school.approved', $school);

        return response()->json(['message' => 'School approved and owner invitation sent.', 'data' => $school]);
    }

    public function reject(Request $request, string $id, SchoolApprovalService $approvals, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:2000']]);

        $school = $approvals->reject((int) $id, $request->user(), $data['notes']);
        $audit->record($request, 'platform.school.rejected', $school);

        return response()->json(['message' => 'School application rejected.', 'data' => $school]);
    }

    public function reviewDocument(Request $request, string $id, string $document, SchoolApprovalService $approvals, PlatformAuditService $audit): JsonResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:2000']]);
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $record = SchoolDocument::withoutGlobalScope(TenantScope::class)->findOrFail($document);
        abort_unless((int) $record->school_id === (int) $school->id, 404, 'The document does not belong to this school.');

        $record = $approvals->reviewDocument($school, $record, $request->user(), $data['verified'], $data['note'] ?? null);
        $audit->record($request, $data['verified'] ? 'platform.school_document.verified' : 'platform.school_document.rejected', $record);

        return response()->json(['data' => $record]);
    }

    public function show(Request $request, string $id, PermissionService $permissions, TenantContext $context): JsonResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)
            ->with([
                'tenant',
                'contacts' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'documents' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'approvals' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class)->with('reviewer'),
                'branding' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'branches' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            ])
            ->withCount([
                'students' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
                'users' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            ])
            ->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, __CLASS__.'::show / schools view', $permissions, $context);

        return response()->json(['data' => $school]);
    }

    public function update(Request $request, string $id, PermissionService $permissions, SchoolApprovalService $approvals, TenantContext $context, PlatformAuditService $audit): JsonResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, __CLASS__.'::update / schools update', $permissions, $context);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:180'],
            'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'timezone' => ['sometimes', 'timezone'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'status' => ['sometimes', 'in:active,suspended'],
        ]);
        $status = $data['status'] ?? null;
        unset($data['status']);
        if ($data) {
            $school->fill($data)->save();
            $audit->record($request, 'platform.school.updated', $school, ['fields' => array_keys($data)]);
        }
        if ($status) {
            $statusPermission = $status === 'active' ? 'platform.schools.activate' : 'platform.schools.suspend';
            abort_unless(app(AuthorizationService::class)->allowsPlatform($request->user(), $statusPermission), 403, 'Permission denied.');
            $school = $approvals->changeStatus($school, $status);
            $audit->record($request, 'platform.school.status_changed', $school, ['status' => $status]);
        }

        return response()->json(['data' => $school->refresh()->load([
            'tenant',
            'contacts' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
            'branding' => fn ($relation) => $relation->withoutGlobalScope(TenantScope::class),
        ])]);
    }

    public function branding(Request $request, string $id, PermissionService $permissions, TenantService $tenants, TenantContext $context): JsonResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, __CLASS__.'::branding / schools branding update', $permissions, $context);
        abort_unless($school->tenant, 409, 'The school must be provisioned before its branding can be changed.');
        $data = $request->validate([
            'primary_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'settings' => ['sometimes', 'array'],
            'logo' => ['sometimes', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'favicon' => ['sometimes', 'image', 'mimes:png,ico', 'max:1024'],
        ]);
        $branding = $school->branding()->withoutGlobalScope(TenantScope::class)->firstOrCreate([]);
        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path'] as $field => $column) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $path = Storage::disk('public')->putFile($tenants->storagePath($school->tenant, 'branding'), $file);
                $branding->{$column} = $path;
            }
        }
        $branding->fill(collect($data)->except(['logo', 'favicon'])->all())->save();

        return response()->json(['data' => $branding->refresh()]);
    }

    public function branches(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->currentSchool($request->user(), $context);

        return response()->json(['data' => $school->branches()->orderBy('name')->paginate(25)]);
    }

    public function storeBranch(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->currentSchool($request->user(), $context);
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'code' => ['required', 'string', 'max:30', 'alpha_dash'], 'address' => ['nullable', 'string', 'max:2000'], 'phone' => ['nullable', 'string', 'max:40']]);
        $branch = $school->branches()->create($data);
        $school->loadCount('branches');
        event(new BranchCreated($branch));

        return response()->json(['data' => $branch], 201);
    }

    public function updateBranch(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->currentSchool($request->user(), $context);
        $branch = $school->branches()->findOrFail($id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:150'], 'code' => ['sometimes', 'string', 'max:30', 'alpha_dash'], 'address' => ['sometimes', 'nullable', 'string', 'max:2000'], 'phone' => ['sometimes', 'nullable', 'string', 'max:40'], 'is_active' => ['sometimes', 'boolean']]);
        $branch->update($data);

        return response()->json(['data' => $branch->refresh()]);
    }

    public function destroyBranch(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->currentSchool($request->user(), $context);
        $branch = $school->branches()->findOrFail($id);
        abort_if($branch->students()->exists(), 422, 'Move the branch students before deleting this branch.');
        $branch->delete();

        return response()->json(['message' => 'Branch deleted.']);
    }

    private function authorizeSchool(User $user, School $school, string $permission, PermissionService $permissions, TenantContext $context): void
    {
        $authorization = app(AuthorizationService::class);
        if ($authorization->hasPlatformAccess($user)) {
            $platformPermission = str_contains($permission, 'schools view')
                ? 'platform.schools.view'
                : 'platform.schools.edit';
            abort_unless($authorization->allowsPlatform($user, $platformPermission), 403, 'Permission denied.');

            return;
        }
        $activeTenantId = $context->id() ?? $user->school?->tenant_id;
        abort_unless($school->tenant_id && (int) $school->tenant_id === (int) $activeTenantId && $user->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $school->tenant_id)->where('status', 'active')->exists(), 403, 'You are not a member of this school tenant.');
        abort_unless($permissions->allowsForAction($user, $permission), 403, 'Permission denied.');
    }

    private function currentSchool(User $user, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Workspace not found.');
        $userSchool = $user->school;
        if ($userSchool && (int) $userSchool->tenant_id === (int) $tenant->id) {
            return $userSchool;
        }
        abort_unless($tenant->schools()->count() === 1, 403, 'Your account is not assigned to a school in this tenant.');

        return $tenant->schools()->firstOrFail();
    }
}
