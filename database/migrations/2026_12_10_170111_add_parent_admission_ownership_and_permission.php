<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->foreignId('guardian_user_id')->nullable()->after('student_id')->constrained('users')->nullOnDelete();
            $table->index(['school_id', 'guardian_user_id'], 'admission_applications_guardian_scope_index');
        });

        DB::table('permissions')->updateOrInsert(
            ['name' => 'admissions.apply'],
            [
                'module' => 'admissions',
                'action' => 'apply',
                'description' => 'Submit and track admission applications as a parent.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $permissionId = DB::table('permissions')->where('name', 'admissions.apply')->value('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'parent'])->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $permissionId],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'admissions.apply')->value('id');
        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->dropForeign(['guardian_user_id']);
            $table->dropIndex('admission_applications_guardian_scope_index');
            $table->dropColumn('guardian_user_id');
        });
    }
};
