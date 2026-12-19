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
        if (! Schema::hasTable('fee_invoices') || Schema::hasColumn('fee_invoices', 'idempotency_key')) {
            return;
        }

        Schema::table('fee_invoices', function (Blueprint $table): void {
            $table->string('idempotency_key', 150)->nullable()->after('invoice_number');
            $table->unique(['school_id', 'idempotency_key'], 'fee_invoices_idempotency_unique');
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

        Schema::table('fee_invoices', function (Blueprint $table): void {
            $table->dropUnique('fee_invoices_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
