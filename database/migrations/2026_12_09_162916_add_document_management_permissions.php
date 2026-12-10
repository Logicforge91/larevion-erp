<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            'documents.view' => ['documents', 'view'],
            'documents.upload' => ['documents', 'upload'],
            'documents.verify' => ['documents', 'verify'],
            'documents.manage_templates' => ['documents', 'manage_templates'],
            'documents.export' => ['documents', 'export'],
            'certificates.view' => ['certificates', 'view'],
            'certificates.generate' => ['certificates', 'generate'],
        ];

        foreach ($permissions as $name => [$module, $action]) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'module' => $module,
                'action' => $action,
                'description' => 'Manage private school documents and certificates.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleGrants = [
            'school_admin' => array_keys($permissions),
            'principal' => array_keys($permissions),
            'accountant' => ['documents.view', 'documents.upload', 'documents.export', 'certificates.view', 'certificates.generate'],
            'hr' => ['documents.view', 'documents.upload', 'documents.verify', 'documents.export', 'certificates.view', 'certificates.generate'],
        ];

        foreach ($roleGrants as $roleSlug => $permissionNames) {
            $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', $roleSlug)->value('id');
            if (! $roleId) {
                continue;
            }

            $permissionIds = DB::table('permissions')->whereIn('name', $permissionNames)->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('name', [
            'documents.view', 'documents.upload', 'documents.verify', 'documents.manage_templates', 'documents.export',
            'certificates.view', 'certificates.generate',
        ])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
