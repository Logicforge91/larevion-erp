<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Events\BranchCreated;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\School;
use App\Models\SchoolDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\SchoolApprovalService;
use App\Services\SchoolOnboardingService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchoolManagementController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json(['data' => [
            'schools' => School::query()->count(),
            'pending_schools' => School::query()->where('status', 'pending')->count(),
            'active_schools' => School::query()->where('status', 'active')->count(),
            'suspended_schools' => School::query()->where('status', 'suspended')->count(),
            'tenants' => Tenant::query()->count(),
            'users' => DB::table('users')->count(),
            'students' => DB::table('students')->count(),
            'branches' => Branch::query()->count(),
            'recent_schools' => School::query()->with('contacts')->latest()->limit(8)->get(),
        ]]);
    }

    public function platformSchools(Request $request): JsonResponse
    {
        $query = School::query()->with(['contacts', 'tenant'])->withCount(['branches', 'students', 'documents']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(fn ($schools) => $schools->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%'));
        }

        return response()->json($query->latest()->paginate(min(max($request->integer('per_page', 25), 1), 100)));
    }

    public function register(Request $request, SchoolOnboardingService $onboarding): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['sometimes', 'string', 'max:100', 'alpha_dash'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['sometimes', 'timezone'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'in:registration,ownership,tax,accreditation,address_proof'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $school = $onboarding->register($data);

        return response()->json(['message' => 'School application submitted for review.', 'data' => $school], 201);
    }

    public function approve(Request $request, string $id, SchoolApprovalService $approvals): JsonResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $school = $approvals->approve((int) $id, $request->user(), $data['notes'] ?? null);

        return response()->json(['message' => 'School approved and owner invitation sent.', 'data' => $school]);
    }

    public function reject(Request $request, string $id, SchoolApprovalService $approvals): JsonResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:2000']]);

        return response()->json(['message' => 'School application rejected.', 'data' => $approvals->reject((int) $id, $request->user(), $data['notes'])]);
    }

    public function reviewDocument(Request $request, string $id, string $document, SchoolApprovalService $approvals): JsonResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:2000']]);
        $school = School::query()->findOrFail($id);
        $record = SchoolDocument::query()->findOrFail($document);

        return response()->json(['data' => $approvals->reviewDocument($school, $record, $request->user(), $data['verified'], $data['note'] ?? null)]);
    }

    public function show(Request $request, string $id, PermissionService $permissions, TenantContext $context): JsonResponse
    {
        $school = School::query()->with(['tenant', 'contacts', 'documents', 'approvals.reviewer', 'branding', 'branches'])->withCount(['students', 'users'])->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, 'schools.view', $permissions, $context);

        return response()->json(['data' => $school]);
    }

    public function update(Request $request, string $id, PermissionService $permissions, SchoolApprovalService $approvals, TenantContext $context): JsonResponse
    {
        $school = School::query()->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, 'schools.update', $permissions, $context);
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
        }
        if ($status) {
            abort_unless($request->user()->role === 'super_admin', 403, 'Only platform admins can change school status.');
            $school = $approvals->changeStatus($school, $status);
        }

        return response()->json(['data' => $school->refresh()->load(['tenant', 'contacts', 'branding'])]);
    }

    public function branding(Request $request, string $id, PermissionService $permissions, TenantService $tenants, TenantContext $context): JsonResponse
    {
        $school = School::query()->findOrFail($id);
        $this->authorizeSchool($request->user(), $school, 'schools.branding.update', $permissions, $context);
        abort_unless($school->tenant, 409, 'The school must be provisioned before its branding can be changed.');
        $data = $request->validate([
            'primary_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'settings' => ['sometimes', 'array'],
            'logo' => ['sometimes', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'favicon' => ['sometimes', 'image', 'mimes:png,ico', 'max:1024'],
        ]);
        $branding = $school->branding()->firstOrCreate([]);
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
        $school->update(['branches_count' => $school->branches_count]);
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

    private function authorizeSchool(User $user, School $school, string $permission, PermissionService $permissions, TenantContext $context): void
    {
        if ($user->role === 'super_admin') {
            return;
        }
        $activeTenantId = $context->id() ?? $user->school?->tenant_id;
        abort_unless($school->tenant_id && (int) $school->tenant_id === (int) $activeTenantId && $user->tenantMemberships()->where('tenant_id', $school->tenant_id)->where('status', 'active')->exists(), 403, 'You are not a member of this school tenant.');
        abort_unless($permissions->allows($user, $permission), 403, 'Permission denied.');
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
