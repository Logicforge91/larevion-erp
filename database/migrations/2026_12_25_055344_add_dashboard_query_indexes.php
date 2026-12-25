<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->indexIfMissing('workspace_records', ['school_id', 'module', 'updated_at'], 'workspace_school_module_updated_idx');
        $this->indexIfMissing('workspace_records', ['school_id', 'module', 'status'], 'workspace_school_module_status_idx');
        $this->indexIfMissing('student_attendance', ['school_id', 'student_id', 'attendance_session_id'], 'stu_attendance_school_student_session_idx');
        $this->indexIfMissing('attendance_sessions', ['school_id', 'session_type', 'workflow_status', 'session_date'], 'att_sessions_report_filter_idx');
        $this->indexIfMissing('fee_invoices', ['school_id', 'student_id', 'due_date'], 'fee_invoices_student_due_idx');
        $this->indexIfMissing('book_loans', ['school_id', 'borrower_type', 'borrower_id', 'status', 'issued_at'], 'book_loans_borrower_status_idx');
        $this->indexIfMissing('message_deliveries', ['school_id', 'recipient_user_id', 'sent_at'], 'message_deliveries_recipient_sent_idx');
        $this->indexIfMissing('assignments', ['school_id', 'teacher_id', 'id'], 'assignments_school_teacher_idx');
        $this->indexIfMissing('assignments', ['school_id', 'created_by', 'id'], 'assignments_school_creator_idx');
    }

    public function down(): void
    {
        $this->dropIfExists('workspace_records', 'workspace_school_module_updated_idx');
        $this->dropIfExists('workspace_records', 'workspace_school_module_status_idx');
        $this->dropIfExists('student_attendance', 'stu_attendance_school_student_session_idx');
        $this->dropIfExists('attendance_sessions', 'att_sessions_report_filter_idx');
        $this->dropIfExists('fee_invoices', 'fee_invoices_student_due_idx');
        $this->dropIfExists('book_loans', 'book_loans_borrower_status_idx');
        $this->dropIfExists('message_deliveries', 'message_deliveries_recipient_sent_idx');
        $this->dropIfExists('assignments', 'assignments_school_teacher_idx');
        $this->dropIfExists('assignments', 'assignments_school_creator_idx');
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
