<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('admission_number', 50);
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->date('admission_date')->nullable();
            $table->string('class_name', 50)->nullable();
            $table->string('section', 30)->nullable();
            $table->unsignedInteger('roll_number')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->string('photo_path')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->string('guardian_email')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'admission_number']);
            $table->index(['school_id', 'branch_id', 'status']);
            $table->index(['school_id', 'class_name', 'section']);
        });

        Schema::create('admission_enquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('guardian_name')->nullable();
            $table->string('contact', 80)->nullable();
            $table->string('class_name', 50)->nullable();
            $table->string('source', 50)->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'branch_id', 'status']);
        });

        Schema::create('admission_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('student_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('guardian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('application_number', 50);
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('class_name', 50)->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->string('payment_status', 30)->default('pending');
            $table->decimal('admission_fee_amount', 12, 2)->default(0);
            $table->decimal('admission_fee_paid', 12, 2)->default(0);
            $table->decimal('admission_fee_refunded', 12, 2)->default(0);
            $table->string('payment_arrangement_status', 30)->default('none');
            $table->decimal('payment_arrangement_amount', 12, 2)->default(0);
            $table->date('payment_arrangement_due_date')->nullable();
            $table->text('payment_arrangement_notes')->nullable();
            $table->foreignId('payment_arrangement_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('payment_arrangement_approved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('documents')->nullable();
            $table->json('metadata')->nullable();
            $table->json('form_data')->nullable();
            $table->json('required_document_types')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'application_number']);
            $table->index(['school_id', 'branch_id', 'status']);
            $table->index(['school_id', 'student_user_id'], 'admission_applications_student_user_scope_index');
            $table->index(['school_id', 'guardian_user_id'], 'admission_applications_guardian_scope_index');
            $table->index(['school_id', 'payment_arrangement_status'], 'admission_applications_arrangement_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_enquiries');
        Schema::dropIfExists('students');
    }
};
