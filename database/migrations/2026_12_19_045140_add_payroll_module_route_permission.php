<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'payroll.view')->value('id');

        if ($permissionId === null) {
            return;
        }

        DB::table('route_permission_requirements')->insertOrIgnore([
            'endpoint' => 'MODULE payroll',
            'permission_id' => $permissionId,
        ]);
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'payroll.view')->value('id');

        if ($permissionId !== null) {
            DB::table('route_permission_requirements')
                ->where('endpoint', 'MODULE payroll')
                ->where('permission_id', $permissionId)
                ->delete();
        }
    }
};
