<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('subject_key')->default(0);
            $table->date('session_date');
            $table->string('class_name', 80);
            $table->string('section', 30)->default('');
            $table->string('period', 50)->default('full-day');
            $table->string('session_type', 20)->default('student');
            $table->string('workflow_status', 20)->default('draft');
            $table->boolean('is_locked')->default(false);
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'school_id', 'session_date', 'class_name', 'section', 'period', 'subject_key', 'session_type'], 'att_sessions_applicability_unique');
            $table->index(['tenant_id', 'school_id', 'session_date', 'class_name'], 'att_sess_scope_date_class_index');
            $table->index(['school_id', 'branch_id', 'session_date'], 'att_sess_school_branch_date_index');
        });

        Schema::create('student_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->boolean('is_early_departure')->default(false);
            $table->time('arrival_time')->nullable();
            $table->time('departure_time')->nullable();
            $table->text('remarks')->nullable();
            $table->string('approval_status', 20)->default('pending');
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'student_id', 'attendance_session_id'], 'stu_attendance_tenant_student_session_unique');
            $table->index(['school_id', 'attendance_session_id', 'status'], 'stu_attendance_session_status_index');
        });

        Schema::create('employee_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->boolean('is_early_departure')->default(false);
            $table->time('arrival_time')->nullable();
            $table->time('departure_time')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'employee_id', 'attendance_session_id'], 'emp_attendance_tenant_employee_session_unique');
            $table->index(['school_id', 'attendance_session_id', 'status'], 'emp_attendance_session_status_index');
        });

        Schema::create('attendance_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_attendance_id')->constrained('student_attendance')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('requested_status', 20);
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'created_at'], 'att_corrections_school_status_date_index');
        });

        Schema::create('attendance_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('working_days')->nullable();
            $table->json('holidays')->nullable();
            $table->time('late_after')->nullable();
            $table->time('early_before')->nullable();
            $table->boolean('late_counts_as_present')->default(true);
            $table->decimal('half_day_credit', 3, 2)->default(0.50);
            $table->timestamps();
        });

        Schema::create('leave_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('leave_type', 50)->default('personal');
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'starts_on', 'ends_on'], 'leave_school_status_dates_index');
        });

        Schema::create('attendance_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_attendance_id')->constrained('student_attendance')->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient', 190)->nullable();
            $table->string('channel', 30)->default('mail');
            $table->string('status', 20)->default('queued');
            $table->text('failure_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'created_at'], 'att_notices_school_status_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_notification_logs');
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('attendance_policies');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('employee_attendance');
        Schema::dropIfExists('student_attendance');
        Schema::dropIfExists('attendance_sessions');
    }
};
