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
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('notifiable_id')->constrained()->nullOnDelete();
            $table->index(['notifiable_type', 'notifiable_id', 'tenant_id'], 'notifications_notifiable_tenant_index');
        });

        $userTenants = DB::table('users')
            ->join('schools', 'schools.id', '=', 'users.school_id')
            ->whereNotNull('schools.tenant_id')
            ->pluck('schools.tenant_id', 'users.id');

        foreach ($userTenants as $userId => $tenantId) {
            DB::table('notifications')
                ->where('notifiable_type', 'App\\Models\\User')
                ->where('notifiable_id', $userId)
                ->whereNull('tenant_id')
                ->update(['tenant_id' => $tenantId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_notifiable_tenant_index');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
