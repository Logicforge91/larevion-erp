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
        if (! Schema::hasTable('notification_delivery_logs')) {
            return;
        }

        $hasIdempotencyKey = Schema::hasColumn('notification_delivery_logs', 'idempotency_key');
        $hasUniqueIndex = Schema::hasIndex(
            'notification_delivery_logs',
            ['user_id', 'channel', 'idempotency_key'],
            'unique',
        );

        if ($hasIdempotencyKey && $hasUniqueIndex) {
            return;
        }

        Schema::table('notification_delivery_logs', function (Blueprint $table) use ($hasIdempotencyKey, $hasUniqueIndex): void {
            if (! $hasIdempotencyKey) {
                $table->string('idempotency_key', 150)->nullable()->after('notification_id');
            }
            if (! $hasUniqueIndex) {
                $table->unique(['user_id', 'channel', 'idempotency_key'], 'notification_delivery_idempotency_unique');
            }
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

        $hasUniqueIndex = Schema::hasIndex('notification_delivery_logs', 'notification_delivery_idempotency_unique');

        Schema::table('notification_delivery_logs', function (Blueprint $table) use ($hasUniqueIndex): void {
            if ($hasUniqueIndex) {
                $table->dropUnique('notification_delivery_idempotency_unique');
            }
            $table->dropColumn('idempotency_key');
        });
    }
};
