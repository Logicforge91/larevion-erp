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
            'finance.view' => 'View accounting, ledger and finance reports.',
            'finance.create' => 'Create accounts, journal entries, income and expenses.',
            'finance.post' => 'Post journal entries and accounting transactions.',
            'finance.reverse' => 'Reverse posted journal entries with an audited correction.',
            'finance.close' => 'Close accounting periods and financial years.',
            'finance.reconcile' => 'Manage bank accounts and reconciliation workflows.',
        ];

        foreach ($permissions as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['module' => $module, 'action' => $action, 'description' => $description, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $permissionIds = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id', 'name');
        $roleIds = DB::table('roles')->whereNull('tenant_id')->whereIn('slug', ['super_admin', 'school_admin', 'principal', 'accountant'])->pluck('id', 'slug');
        $grants = [
            'super_admin' => array_keys($permissions),
            'school_admin' => array_keys($permissions),
            'principal' => ['finance.view', 'finance.post'],
            'accountant' => ['finance.view', 'finance.create', 'finance.post', 'finance.reconcile'],
        ];

        foreach ($grants as $role => $permissionNames) {
            foreach ($permissionNames as $permissionName) {
                $roleId = $roleIds[$role] ?? null;
                $permissionId = $permissionIds[$permissionName] ?? null;
                if (! $roleId || ! $permissionId) {
                    continue;
                }

                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('name', [
            'finance.view', 'finance.create', 'finance.post', 'finance.reverse', 'finance.close', 'finance.reconcile',
        ])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('user_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
