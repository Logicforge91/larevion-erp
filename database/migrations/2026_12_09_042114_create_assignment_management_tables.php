<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('assignment_type', 30)->default('homework');
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('due_at');
            $table->boolean('allow_late_submissions')->default(false);
            $table->timestamp('late_submission_until')->nullable();
            $table->decimal('max_marks', 8, 2)->nullable();
            $table->boolean('feedback_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'status', 'due_at'], 'assignments_scope_status_due_index');
            $table->index(['school_id', 'academic_class_id', 'academic_section_id', 'due_at'], 'assignments_class_section_due_index');
        });

        Schema::create('assignment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->unsignedInteger('attempt')->default(1);
            $table->boolean('is_late')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->text('late_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id'], 'assignment_submission_assignment_student_unique');
            $table->index(['tenant_id', 'school_id', 'status'], 'assignment_submissions_scope_status_index');
        });

        Schema::create('assignment_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained('assignment_submissions')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('processing_status', 30)->default('pending')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['assignment_id', 'submission_id'], 'assignment_attachments_parent_index');
            $table->index(['tenant_id', 'school_id', 'processing_status'], 'assignment_attachments_scope_status_index');
        });

        Schema::create('assignment_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->unique()->constrained('assignment_submissions')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->decimal('marks', 8, 2);
            $table->text('feedback')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'assignment_id', 'status'], 'assignment_evaluations_scope_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_evaluations');
        Schema::dropIfExists('assignment_attachments');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
    }
};
