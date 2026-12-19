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
        $this->indexIfMissing('schools', ['tenant_id', 'status'], 'schools_tenant_status_idx');
        $this->indexIfMissing('users', ['school_id', 'role', 'is_active'], 'users_school_role_active_idx');
        $this->indexIfMissing('academic_years', ['school_id', 'is_current'], 'academic_years_school_current_idx');
        $this->indexIfMissing('academic_terms', ['school_id', 'starts_on'], 'academic_terms_school_starts_idx');
        $this->indexIfMissing('admission_enquiries', ['school_id', 'status', 'follow_up_at'], 'admission_enquiries_queue_idx');
        $this->indexIfMissing('admission_applications', ['school_id', 'status', 'submitted_at'], 'admission_applications_queue_idx');
        $this->indexIfMissing('admission_applications', ['school_id', 'payment_status'], 'admission_applications_payment_idx');
        $this->indexIfMissing('fee_invoices', ['school_id', 'student_id', 'status'], 'fee_invoices_student_status_idx');
        $this->indexIfMissing('support_tickets', ['school_id', 'status', 'created_at'], 'support_tickets_school_status_idx');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropIfExists('schools', 'schools_tenant_status_idx');
        $this->dropIfExists('users', 'users_school_role_active_idx');
        $this->dropIfExists('academic_years', 'academic_years_school_current_idx');
        $this->dropIfExists('academic_terms', 'academic_terms_school_starts_idx');
        $this->dropIfExists('admission_enquiries', 'admission_enquiries_queue_idx');
        $this->dropIfExists('admission_applications', 'admission_applications_queue_idx');
        $this->dropIfExists('admission_applications', 'admission_applications_payment_idx');
        $this->dropIfExists('fee_invoices', 'fee_invoices_student_status_idx');
        $this->dropIfExists('support_tickets', 'support_tickets_school_status_idx');
    }

    /**
     * Add an index only when the migration has not already been applied.
     *
     * @param  array<int, string>  $columns
     */
    private function indexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($tableName) || Schema::hasIndex($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }

    private function dropIfExists(string $tableName, string $indexName): void
    {
        if (! Schema::hasTable($tableName) || ! Schema::hasIndex($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });
    }
};
