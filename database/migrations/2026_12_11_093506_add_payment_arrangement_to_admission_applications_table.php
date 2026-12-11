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
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->foreignId('student_user_id')->nullable()->after('student_id')->constrained('users')->nullOnDelete();
            $table->index(['school_id', 'student_user_id'], 'admission_applications_student_user_scope_index');
            $table->string('payment_arrangement_status', 30)->default('none')->after('payment_status');
            $table->decimal('payment_arrangement_amount', 12, 2)->default(0)->after('payment_arrangement_status');
            $table->date('payment_arrangement_due_date')->nullable()->after('payment_arrangement_amount');
            $table->text('payment_arrangement_notes')->nullable()->after('payment_arrangement_due_date');
            $table->foreignId('payment_arrangement_approved_by')->nullable()->after('payment_arrangement_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_arrangement_approved_at')->nullable()->after('payment_arrangement_approved_by');
            $table->index(['school_id', 'payment_arrangement_status'], 'admission_applications_arrangement_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('student_user_id');
            $table->dropIndex('admission_applications_student_user_scope_index');
            $table->dropConstrainedForeignId('payment_arrangement_approved_by');
            $table->dropIndex('admission_applications_arrangement_status_index');
            $table->dropColumn([
                'payment_arrangement_status',
                'payment_arrangement_amount',
                'payment_arrangement_due_date',
                'payment_arrangement_notes',
                'payment_arrangement_approved_at',
            ]);
        });
    }
};
