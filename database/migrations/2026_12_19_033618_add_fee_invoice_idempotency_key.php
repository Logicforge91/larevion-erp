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
        if (! Schema::hasTable('fee_invoices')) {
            return;
        }

        $hasIdempotencyKey = Schema::hasColumn('fee_invoices', 'idempotency_key');
        $hasUniqueIndex = Schema::hasIndex('fee_invoices', ['school_id', 'idempotency_key'], 'unique');

        if ($hasIdempotencyKey && $hasUniqueIndex) {
            return;
        }

        Schema::table('fee_invoices', function (Blueprint $table) use ($hasIdempotencyKey, $hasUniqueIndex): void {
            if (! $hasIdempotencyKey) {
                $table->string('idempotency_key', 150)->nullable()->after('invoice_number');
            }
            if (! $hasUniqueIndex) {
                $table->unique(['school_id', 'idempotency_key'], 'fee_invoices_idempotency_unique');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('fee_invoices') || ! Schema::hasColumn('fee_invoices', 'idempotency_key')) {
            return;
        }

        $hasUniqueIndex = Schema::hasIndex('fee_invoices', 'fee_invoices_idempotency_unique');

        Schema::table('fee_invoices', function (Blueprint $table) use ($hasUniqueIndex): void {
            if ($hasUniqueIndex) {
                $table->dropUnique('fee_invoices_idempotency_unique');
            }
            $table->dropColumn('idempotency_key');
        });
    }
};
