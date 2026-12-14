<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_menu_items', function (Blueprint $table): void {
            $table->string('portal')->nullable();
            $table->string('section')->nullable();
            $table->string('parent_label')->nullable();
            $table->string('item_key')->nullable();
            $table->foreignId('permission_id')->nullable()->constrained()->restrictOnDelete();
        });
        $roles = DB::table('roles')->whereNull('tenant_id')->pluck('id', 'slug');
        $permissions = DB::table('permissions')->pluck('id', 'name');
        $defaults = [
            ['vendor', 'Workspace', 'Dashboard', 'dashboard', 'Overview', 'grid', 'vendor.dashboard', '{}', 'marketplace.view'],
            ['vendor', 'Workspace', 'Dashboard', 'dashboard', 'Sales analytics', 'grid', 'vendor.screen', '{"screen":"sales-analytics"}', 'marketplace.view'],
            ['vendor', 'Catalogue', 'Products', 'products', 'All products', 'store', 'vendor.screen', '{"screen":"all-products"}', 'marketplace.products.view'],
            ['vendor', 'Catalogue', 'Products', 'products', 'Add product', 'store', 'vendor.screen', '{"screen":"add-product"}', 'marketplace.products.view'],
            ['vendor', 'Catalogue', 'Products', 'products', 'Categories', 'store', 'vendor.screen', '{"screen":"categories"}', 'marketplace.products.view'],
            ['vendor', 'Catalogue', 'Products', 'products', 'Variants', 'store', 'vendor.screen', '{"screen":"variants"}', 'marketplace.products.view'],
            ['vendor', 'Operations', 'Inventory', 'inventory', 'Stock', 'branch', 'vendor.screen', '{"screen":"stock"}', 'marketplace.products.view'],
            ['vendor', 'Operations', 'Inventory', 'inventory', 'Warehouses', 'branch', 'vendor.screen', '{"screen":"warehouses"}', 'marketplace.products.view'],
            ['vendor', 'Operations', 'Inventory', 'inventory', 'Stock adjustments', 'branch', 'vendor.screen', '{"screen":"stock-adjustments"}', 'marketplace.products.view'],
            ['vendor', 'Operations', 'Orders', 'orders', 'New', 'report', 'vendor.screen', '{"screen":"new-orders"}', 'marketplace.orders.view'],
            ['vendor', 'Operations', 'Orders', 'orders', 'Processing', 'report', 'vendor.screen', '{"screen":"processing"}', 'marketplace.orders.view'],
            ['vendor', 'Operations', 'Orders', 'orders', 'Shipped', 'report', 'vendor.screen', '{"screen":"shipped"}', 'marketplace.orders.view'],
            ['vendor', 'Operations', 'Orders', 'orders', 'Delivered', 'report', 'vendor.screen', '{"screen":"delivered"}', 'marketplace.orders.view'],
            ['vendor', 'Operations', 'Orders', 'orders', 'Cancelled', 'report', 'vendor.screen', '{"screen":"cancelled"}', 'marketplace.orders.view'],
            ['vendor', 'Operations', 'Returns', 'returns', 'Return requests', 'arrow', 'vendor.screen', '{"screen":"return-requests"}', 'marketplace.returns.update'],
            ['vendor', 'Operations', 'Returns', 'returns', 'Exchanges', 'arrow', 'vendor.screen', '{"screen":"exchanges"}', 'marketplace.returns.update'],
            ['vendor', 'Operations', 'Returns', 'returns', 'Refunds', 'arrow', 'vendor.screen', '{"screen":"refunds"}', 'marketplace.returns.update'],
            ['vendor', 'Partnerships', 'Schools', 'schools', 'Assigned schools', 'school', 'vendor.screen', '{"screen":"assigned-schools"}', 'marketplace.vendor.manage'],
            ['vendor', 'Partnerships', 'Schools', 'schools', 'School-specific catalogues', 'school', 'vendor.screen', '{"screen":"school-catalogues"}', 'marketplace.vendor.manage'],
            ['vendor', 'Money', 'Finance', 'finance', 'Earnings', 'calculator', 'vendor.screen', '{"screen":"earnings"}', 'marketplace.settlements.manage'],
            ['vendor', 'Money', 'Finance', 'finance', 'Commissions', 'calculator', 'vendor.screen', '{"screen":"commissions"}', 'marketplace.settlements.manage'],
            ['vendor', 'Money', 'Finance', 'finance', 'Settlements', 'calculator', 'vendor.screen', '{"screen":"settlements"}', 'marketplace.settlements.manage'],
            ['vendor', 'Money', 'Finance', 'finance', 'Invoices', 'calculator', 'vendor.screen', '{"screen":"invoices"}', 'marketplace.settlements.manage'],
            ['vendor', 'Growth', 'Promotions', 'promotions', 'Coupons', 'chart', 'vendor.screen', '{"screen":"coupons"}', 'marketplace.vendor.manage'],
            ['vendor', 'Growth', 'Promotions', 'promotions', 'Offers', 'chart', 'vendor.screen', '{"screen":"offers"}', 'marketplace.vendor.manage'],
            ['vendor', 'Growth', 'Promotions', 'promotions', 'Discounts', 'chart', 'vendor.screen', '{"screen":"discounts"}', 'marketplace.vendor.manage'],
            ['vendor', 'Experience', 'Reviews', 'reviews', 'Product reviews', 'check', 'vendor.screen', '{"screen":"product-reviews"}', 'marketplace.vendor.manage'],
            ['vendor', 'Experience', 'Reviews', 'reviews', 'Responses', 'check', 'vendor.screen', '{"screen":"responses"}', 'marketplace.vendor.manage'],
            ['vendor', 'Help', 'Support', 'support', 'Tickets', 'question', 'vendor.screen', '{"screen":"tickets"}', 'marketplace.vendor.manage'],
            ['vendor', 'Help', 'Support', 'support', 'Customer support', 'question', 'vendor.screen', '{"screen":"customer-support"}', 'marketplace.vendor.manage'],
            ['vendor', 'Account', 'Settings', 'settings', 'Business profile', 'settings', 'vendor.screen', '{"screen":"business-profile"}', 'marketplace.vendor.manage'],
            ['vendor', 'Account', 'Settings', 'settings', 'Bank details', 'settings', 'vendor.screen', '{"screen":"bank-details"}', 'marketplace.vendor.manage'],
            ['vendor', 'Account', 'Settings', 'settings', 'Staff', 'settings', 'vendor.screen', '{"screen":"staff"}', 'marketplace.vendor.manage'],
            ['vendor', 'Account', 'Settings', 'settings', 'Permissions', 'settings', 'vendor.screen', '{"screen":"permissions"}', 'marketplace.vendor.manage'],
            ['marketplace', 'Shop', null, 'home', 'Marketplace home', 'grid', 'marketplace.home', '{}', null],
            ['marketplace', 'Shop', null, 'catalogue', 'School catalogue', 'school', 'marketplace.screen', '{"screen":"catalogue"}', null],
            ['marketplace', 'Shop', null, 'categories', 'Categories', 'branch', 'marketplace.screen', '{"screen":"categories"}', null],
            ['marketplace', 'Discover', null, 'products', 'All products', 'store', 'marketplace.screen', '{"screen":"products"}', null],
            ['marketplace', 'Discover', null, 'vendor-storefront', 'Vendor storefront', 'users', 'marketplace.screen', '{"screen":"vendor-storefront"}', null],
            ['marketplace', 'Discover', null, 'wishlist', 'Wishlist', 'check', 'marketplace.screen', '{"screen":"wishlist"}', null],
            ['marketplace', 'Purchase', null, 'cart', 'Shopping cart', 'calculator', 'marketplace.screen', '{"screen":"cart"}', 'marketplace.purchase'],
            ['marketplace', 'Purchase', null, 'checkout', 'Checkout', 'arrow', 'marketplace.screen', '{"screen":"checkout"}', 'marketplace.purchase'],
            ['marketplace', 'Purchase', null, 'payment-confirmation', 'Payment confirmation', 'check', 'marketplace.screen', '{"screen":"payment-confirmation"}', 'marketplace.purchase'],
            ['marketplace', 'Orders', null, 'orders', 'My orders', 'report', 'marketplace.screen', '{"screen":"orders"}', null],
            ['marketplace', 'Orders', null, 'order-tracking', 'Order tracking', 'branch', 'marketplace.screen', '{"screen":"order-tracking"}', null],
            ['marketplace', 'Orders', null, 'returns', 'Returns & refunds', 'arrow', 'marketplace.screen', '{"screen":"returns"}', null],
            ['marketplace', 'Orders', null, 'invoices', 'Invoices', 'download', 'marketplace.screen', '{"screen":"invoices"}', null],
            ['marketplace', 'Help', null, 'support', 'Customer support', 'question', 'marketplace.screen', '{"screen":"support"}', null],
            ['platform_menu', 'Overview', null, 'dashboard', 'Dashboard', 'grid', 'dashboard', '{}', null],
            ['platform_menu', 'School management', null, 'schools', 'All schools', 'school', 'super-admin.schools', '{}', null],
            ['platform_menu', 'School management', null, 'create-school', 'Add school', 'plus', 'super-admin.schools', '{"create":1}', null],
            ['platform_menu', 'School management', null, 'branches', 'Branches', 'branch', 'super-admin.module', '{"module":"branches"}', null],
            ['platform_menu', 'School management', null, 'tenants', 'Tenant workspaces', 'settings', 'super-admin.module', '{"module":"tenants"}', null],
            ['platform_menu', 'School management', null, 'school-approvals', 'School approvals', 'check', 'super-admin.module', '{"module":"school-approvals"}', null],
            ['platform_menu', 'Subscriptions', null, 'plans', 'Plans', 'report', 'super-admin.module', '{"module":"plans"}', null],
            ['platform_menu', 'Subscriptions', null, 'subscriptions', 'Subscriptions', 'calendar', 'super-admin.module', '{"module":"subscriptions"}', null],
            ['platform_menu', 'Subscriptions', null, 'invoices', 'Invoices', 'calculator', 'super-admin.module', '{"module":"invoices"}', null],
            ['platform_menu', 'Subscriptions', null, 'transactions', 'Transactions', 'chart', 'super-admin.module', '{"module":"transactions"}', null],
            ['platform_menu', 'Subscriptions', null, 'coupons', 'Coupons', 'tag', 'super-admin.module', '{"module":"coupons"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'vendors', 'All vendors', 'users', 'super-admin.module', '{"module":"vendors"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'vendor-approvals', 'Vendor approvals', 'check', 'super-admin.module', '{"module":"vendor-approvals"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'categories', 'Categories', 'store', 'super-admin.module', '{"module":"categories"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'commissions', 'Commissions', 'calculator', 'super-admin.module', '{"module":"commissions"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'settlements', 'Settlements', 'report', 'super-admin.module', '{"module":"settlements"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'products', 'Products', 'store', 'super-admin.module', '{"module":"products"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'orders', 'Orders', 'report', 'super-admin.module', '{"module":"orders"}', null],
            ['platform_menu', 'Vendors & marketplace', null, 'returns', 'Returns & refunds', 'arrow', 'super-admin.module', '{"module":"returns"}', null],
            ['platform_menu', 'Administration', null, 'users', 'Users', 'users', 'super-admin.module', '{"module":"users"}', null],
            ['platform_menu', 'Administration', null, 'roles-permissions', 'Roles & permissions', 'settings', 'super-admin.module', '{"module":"roles-permissions"}', null],
            ['platform_menu', 'Administration', null, 'support-tickets', 'Support tickets', 'question', 'super-admin.module', '{"module":"support-tickets"}', null],
            ['platform_menu', 'Administration', null, 'audit-logs', 'Audit logs', 'clock', 'super-admin.module', '{"module":"audit-logs"}', null],
            ['platform_menu', 'Administration', null, 'notifications', 'Notifications', 'bell', 'super-admin.module', '{"module":"notifications"}', null],
            ['platform_menu', 'Administration', null, 'settings', 'System settings', 'settings', 'super-admin.module', '{"module":"settings"}', null],
            ['platform_menu', 'Portals', null, 'school-admin-portal', 'School admin', 'school', 'school-admin.dashboard', '{}', null],
            ['platform_menu', 'Portals', null, 'marketplace', 'Marketplace', 'store', 'marketplace.home', '{}', null],
            ['platform_menu', 'Portals', null, 'vendor-portal', 'Vendor portal', 'users', 'vendor.dashboard', '{}', null],
        ];
        foreach ($defaults as $position => [$portal, $section, $parent, $key, $label, $icon, $route, $params, $permission]) {
            $itemId = DB::table('workspace_menu_items')->insertGetId([
                'portal' => $portal, 'section' => $section, 'parent_label' => $parent, 'item_key' => $key,
                'label' => $label, 'icon' => $icon, 'route' => $route, 'params' => $params,
                'permission_id' => $permission === null ? null : $permissions[$permission],
            ]);
            $roleIds = match ($portal) {
                'vendor' => [$roles['vendor']],
                'platform_menu' => [$roles['super_admin']],
                default => $roles->values()->all(),
            };
            foreach ($roleIds as $roleId) {
                DB::table('role_menu_items')->insert(['role_id' => $roleId, 'menu_item_id' => $itemId, 'placement' => $portal, 'position' => $position]);
            }
        }
    }

    public function down(): void
    {
        DB::table('workspace_menu_items')->whereNotNull('portal')->delete();
        Schema::table('workspace_menu_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('permission_id');
            $table->dropColumn(['portal', 'section', 'parent_label', 'item_key']);
        });
    }
};
