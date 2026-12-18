<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private const PERMISSIONS = [
        'platform.tenants.view' => 'View platform tenant workspaces.',
        'platform.tenants.manage' => 'Manage platform tenant workspaces.',
        'platform.users.view' => 'View platform users.',
        'platform.users.manage' => 'Manage platform users and account status.',
        'platform.coupons.view' => 'View platform subscription coupons.',
        'platform.coupons.manage' => 'Manage platform subscription coupons.',
        'platform.subscriptions.manage' => 'Manage platform subscriptions.',
        'platform.billing.manage' => 'Manage platform billing operations.',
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
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
    }
};
