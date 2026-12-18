<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private const PERMISSIONS = [
        'approvals.view' => 'View approval requests and workflow history.',
        'approvals.submit' => 'Submit records for approval.',
        'approvals.act' => 'Approve, reject, return or cancel approval requests.',
        'platform.approvals.view' => 'View platform approval workflow configuration.',
        'platform.approvals.manage' => 'Create and manage platform approval workflows.',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        foreach (self::PERMISSIONS as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                [
                    'module' => $module,
                    'action' => $action,
                    'description' => $description,
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );
        }

        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'school_admin', 'school_owner', 'principal', 'accountant', 'hr'])->pluck('id', 'slug');
        $permissionIds = DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->pluck('id', 'name');
        foreach ($roleIds as $roleSlug => $roleId) {
            foreach (['approvals.view', 'approvals.submit', 'approvals.act'] as $permission) {
                if ($permissionIds->has($permission)) {
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $permissionIds[$permission]],
                        ['created_at' => now(), 'updated_at' => now()],
                    );
                }
            }
        }
        if ($roleIds->has('super_admin')) {
            foreach (['platform.approvals.view', 'platform.approvals.manage'] as $permission) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['super_admin'], 'permission_id' => $permissionIds[$permission]],
                    ['created_at' => now(), 'updated_at' => now()],
                );
            }
        }

        if (Schema::hasTable('route_permission_requirements')) {
            $routes = [
                'approvals.view' => ['GET approval-requests', 'GET api/v1/approval-requests'],
                'approvals.submit' => ['POST api/v1/approval-requests', 'POST approval-requests/{approvalRequest}/resubmit', 'POST api/v1/approval-requests/{approvalRequest}/resubmit'],
                'approvals.act' => ['POST approval-requests/{approvalRequest}/action', 'POST api/v1/approval-requests/{approvalRequest}/action'],
            ];
            foreach ($routes as $permission => $endpoints) {
                foreach ($endpoints as $endpoint) {
                    DB::table('route_permission_requirements')->updateOrInsert(
                        ['endpoint' => $endpoint, 'permission_id' => $permissionIds[$permission]],
                        [],
                    );
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionIds = DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->pluck('id');
        if (Schema::hasTable('route_permission_requirements')) {
            DB::table('route_permission_requirements')->whereIn('permission_id', $permissionIds)->delete();
        }
        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        }
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
