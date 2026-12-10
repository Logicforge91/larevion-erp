<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'idempotency_key')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('idempotency_key', 120)->nullable()->after('payment_reference');
                $table->unique(['tenant_id', 'buyer_user_id', 'idempotency_key'], 'orders_buyer_idempotency_unique');
            });
        }

        if (Schema::hasTable('stock_reservations') && ! Schema::hasColumn('stock_reservations', 'vendor_order_id')) {
            Schema::table('stock_reservations', function (Blueprint $table): void {
                $table->foreignId('vendor_order_id')->nullable()->after('order_id')->constrained('vendor_orders')->cascadeOnDelete();
                $table->foreignId('order_item_id')->nullable()->after('vendor_order_id')->constrained('order_items')->cascadeOnDelete();
                $table->index(['vendor_order_id', 'status']);
            });
        }

        $permissions = [
            'marketplace.view' => 'View the school marketplace.',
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

        $permissionIds = DB::table('permissions')
            ->whereIn('name', array_keys($permissions))
            ->pluck('id', 'name');
        $rolePermissions = [
            'super_admin' => array_keys($permissions),
            'school_admin' => ['marketplace.view', 'marketplace.purchase', 'marketplace.orders.view', 'marketplace.returns.create'],
            'parent' => ['marketplace.view', 'marketplace.purchase', 'marketplace.orders.view', 'marketplace.returns.create'],
            'principal' => ['marketplace.view', 'marketplace.orders.view'],
            'accountant' => ['marketplace.view', 'marketplace.orders.view'],
            'vendor' => ['marketplace.view', 'marketplace.products.view', 'marketplace.products.create', 'marketplace.products.update', 'marketplace.vendor.manage', 'marketplace.orders.view', 'marketplace.orders.update', 'marketplace.returns.update'],
        ];

        foreach ($rolePermissions as $roleSlug => $permissionNames) {
            $roleIds = DB::table('roles')->whereNull('tenant_id')->where('slug', $roleSlug)->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionNames as $permissionName) {
                    $permissionId = $permissionIds[$permissionName] ?? null;
                    if (! $permissionId) {
                        continue;
                    }

                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'idempotency_key')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropUnique('orders_buyer_idempotency_unique');
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasTable('stock_reservations') && Schema::hasColumn('stock_reservations', 'vendor_order_id')) {
            Schema::table('stock_reservations', function (Blueprint $table): void {
                $table->dropForeign(['vendor_order_id']);
                $table->dropForeign(['order_item_id']);
                $table->dropIndex(['vendor_order_id', 'status']);
                $table->dropColumn(['vendor_order_id', 'order_item_id']);
            });
        }
    }
};
