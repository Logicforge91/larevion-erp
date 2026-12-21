<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\PermissionAuditService;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index(TenantContext $context): JsonResponse
    {
        $tenantId = $context->id();
        abort_unless($tenantId, 404);

        return response()->json(['data' => Role::query()->where(fn ($query) => $query->where('tenant_id', $tenantId)->orWhereNull('tenant_id'))->with('permissions:id,name,module,action,description')->orderBy('name')->get()]);
    }

    public function store(Request $request, TenantContext $context, RoleService $roles): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000']]);

        return response()->json(['data' => $roles->create($context->get(), $data, $request->user())], 201);
    }

    public function update(Request $request, string $id, TenantContext $context, RoleService $roles): JsonResponse
    {
        $role = Role::query()->where('tenant_id', $context->id())->findOrFail($id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000']]);

        return response()->json(['data' => $roles->update($context->get(), $role, $data, $request->user())]);
    }

    public function destroy(Request $request, string $id, TenantContext $context, RoleService $roles): JsonResponse
    {
        $role = Role::query()->where('tenant_id', $context->id())->findOrFail($id);
        $roles->delete($context->get(), $role, $request->user());

        return response()->json(['message' => 'Role deleted.']);
    }

    public function permissions(Request $request, string $id, TenantContext $context, RoleService $roles): JsonResponse
    {
        $role = Role::query()->where(fn ($query) => $query->where('tenant_id', $context->id())->orWhereNull('tenant_id'))->findOrFail($id);
        $data = $request->validate(['permissions' => ['required', 'array'], 'permissions.*' => ['required', 'string', 'distinct']]);

        return response()->json(['data' => $roles->syncPermissions($context->get(), $role, $data['permissions'], $request->user())]);
    }

    public function assignUserRoles(Request $request, string $id, TenantContext $context, RoleService $roles): JsonResponse
    {
        $tenant = $context->get();
        $user = User::query()->findOrFail($id);
        $data = $request->validate(['roles' => ['required', 'array'], 'roles.*' => ['required', 'integer', 'distinct', 'exists:roles,id']]);
        $roles->assign($tenant, $user, $data['roles'], $request->user());

        return response()->json(['message' => 'User roles updated.']);
    }

    public function userPermissions(string $id, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $user = User::query()->findOrFail($id);
        abort_unless($user->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $context->id())->where('status', 'active')->exists(), 404);

        return response()->json(['data' => $permissions->forUser($user, $context->id())]);
    }

    public function scopes(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $tenant = $context->get();
        $role = Role::query()->where('tenant_id', $tenant->id)->findOrFail($id);
        abort_if($role->is_system, 403);
        $data = $request->validate(['scopes' => ['present', 'array'], 'scopes.*.type' => ['required', 'in:branch,class,resource'], 'scopes.*.id' => ['required', 'integer', 'min:1']]);
        foreach ($data['scopes'] as $scope) {
            if ($scope['type'] === 'branch' || $scope['type'] === 'class') {
                $scopeModel = $scope['type'] === 'branch' ? Branch::class : AcademicClass::class;
                abort_unless($scopeModel::query()->whereKey($scope['id'])->whereIn('school_id', $tenant->schools()->select('id'))->exists(), 422, 'The scope is outside this tenant.');
            }
        }
        DB::transaction(function () use ($role, $data): void {
            $role->scopes()->delete();
            foreach ($data['scopes'] as $scope) {
                $role->scopes()->create(['scope_type' => $scope['type'], 'scope_id' => $scope['id'] ?? null]);
            }
        });
        app(PermissionAuditService::class)->record($tenant->id, $request->user()->id, 'role.scopes.updated', ['role_id' => $role->id, 'scopes' => $data['scopes']]);

        return response()->json(['data' => $role->load('scopes')]);
    }
}
