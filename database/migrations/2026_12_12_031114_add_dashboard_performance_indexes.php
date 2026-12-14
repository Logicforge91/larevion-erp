<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscription_payments') && ! Schema::hasIndex('subscription_payments', 'sp_status_created_idx')) {
            Schema::table('subscription_payments', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'sp_status_created_idx');
            });
        }

        if (Schema::hasTable('timetable_entries') && ! Schema::hasIndex('timetable_entries', 'te_school_day_idx')) {
            Schema::table('timetable_entries', function (Blueprint $table) {
                $table->index(['school_id', 'day_of_week'], 'te_school_day_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subscription_payments') && Schema::hasIndex('subscription_payments', 'sp_status_created_idx')) {
            Schema::table('subscription_payments', function (Blueprint $table) {
                $table->dropIndex('sp_status_created_idx');
            });
        }

        if (Schema::hasTable('timetable_entries') && Schema::hasIndex('timetable_entries', 'te_school_day_idx')) {
            Schema::table('timetable_entries', function (Blueprint $table) {
                $table->dropIndex('te_school_day_idx');
            });
        }
    }
};
