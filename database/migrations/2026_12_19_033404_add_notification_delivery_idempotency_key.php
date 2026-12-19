<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('notification_delivery_logs') || Schema::hasColumn('notification_delivery_logs', 'idempotency_key')) {
            return;
        }

        Schema::table('notification_delivery_logs', function (Blueprint $table): void {
            $table->string('idempotency_key', 150)->nullable()->after('notification_id');
            $table->unique(['user_id', 'channel', 'idempotency_key'], 'notification_delivery_idempotency_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('notification_delivery_logs') || ! Schema::hasColumn('notification_delivery_logs', 'idempotency_key')) {
            return;
        }

        Schema::table('notification_delivery_logs', function (Blueprint $table): void {
            $table->dropUnique('notification_delivery_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
