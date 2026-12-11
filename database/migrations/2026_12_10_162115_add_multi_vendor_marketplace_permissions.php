<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'marketplace.purchase' => 'Place marketplace purchases.',
            'marketplace.orders.view' => 'View marketplace orders.',
            'marketplace.returns.create' => 'Request marketplace returns.',
            'marketplace.returns.update' => 'Review marketplace returns.',
            'marketplace.products.view' => 'View vendor products.',
            'marketplace.products.create' => 'Create vendor products.',
            'marketplace.products.update' => 'Update vendor products.',
            'marketplace.vendor.manage' => 'Manage vendor profile and documents.',
            'marketplace.orders.update' => 'Update vendor order fulfillment.',
            'marketplace.settlements.manage' => 'Manage vendor settlements.',
        ];

        foreach ($permissions as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionIds = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id', 'name');
        $rolePermissions = [
            'super_admin' => array_keys($permissions),
            'school_admin' => ['marketplace.view', 'marketplace.purchase', 'marketplace.orders.view', 'marketplace.returns.create'],
            'parent' => ['marketplace.view', 'marketplace.purchase', 'marketplace.orders.view', 'marketplace.returns.create'],
            'vendor' => ['marketplace.products.view', 'marketplace.products.create', 'marketplace.products.update', 'marketplace.vendor.manage', 'marketplace.orders.view', 'marketplace.orders.update', 'marketplace.returns.update'],
        ];
        foreach ($rolePermissions as $roleSlug => $permissionNames) {
            $roleIds = DB::table('roles')->whereNull('tenant_id')->where('slug', $roleSlug)->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionNames as $permissionName) {
                    $permissionId = $permissionIds[$permissionName] ?? null;
                    if ($permissionId) {
                        DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Marketplace permissions may be assigned to tenant-specific roles after deployment.
    }
};
