<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 40);
            $table->text('description')->nullable();
            $table->boolean('is_supplementary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code'], 'exam_types_school_code_unique');
            $table->index(['tenant_id', 'school_id'], 'exam_types_tenant_school_index');
        });

        Schema::create('grading_systems', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 40);
            $table->decimal('pass_percentage', 5, 2)->default(40);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'code'], 'grading_systems_school_code_unique');
            $table->index(['tenant_id', 'school_id'], 'grading_systems_tenant_school_index');
        });

        Schema::create('grade_ranges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_system_id')->constrained()->cascadeOnDelete();
            $table->decimal('minimum_percentage', 5, 2);
            $table->decimal('maximum_percentage', 5, 2);
            $table->string('grade', 20);
            $table->decimal('grade_point', 5, 2)->nullable();
            $table->string('result_status', 20)->default('pass');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['grading_system_id', 'grade'], 'grade_ranges_system_grade_unique');
            $table->index(['grading_system_id', 'minimum_percentage', 'maximum_percentage'], 'grade_ranges_system_percentage_index');
        });

        Schema::create('exams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->foreignId('exam_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('grading_system_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('code', 50);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('result_published_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'academic_year_id', 'code'], 'exams_school_year_code_unique');
            $table->index(['tenant_id', 'school_id', 'status'], 'exams_tenant_school_status_index');
        });

        Schema::create('exam_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->decimal('maximum_marks', 8, 2);
            $table->decimal('minimum_marks', 8, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['exam_id', 'subject_id', 'academic_class_id', 'academic_section_id'], 'exam_subjects_exam_subject_scope_unique');
            $table->index(['tenant_id', 'school_id', 'exam_id'], 'exam_subjects_tenant_school_exam_index');
        });

        Schema::create('exam_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 40);
            $table->string('assessment_type', 30)->default('external');
            $table->decimal('maximum_marks', 8, 2);
            $table->decimal('minimum_marks', 8, 2)->default(0);
            $table->decimal('weightage', 6, 2)->default(100);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['exam_subject_id', 'code'], 'exam_assessments_subject_code_unique');
            $table->index(['tenant_id', 'school_id', 'exam_id'], 'exam_assessments_tenant_school_exam_index');
        });

        Schema::create('exam_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('room', 80)->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
            $table->unique(['exam_subject_id', 'exam_date'], 'exam_schedules_subject_date_unique');
            $table->index(['tenant_id', 'school_id', 'exam_id', 'exam_date'], 'exam_schedules_tenant_school_exam_date_index');
        });

        Schema::create('student_marks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('marks', 8, 2)->nullable();
            $table->string('status', 20)->default('missing');
            $table->string('verification_status', 20)->default('pending');
            $table->text('remarks')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_assessment_id', 'student_id'], 'student_marks_assessment_student_unique');
            $table->index(['tenant_id', 'school_id', 'exam_id', 'student_id'], 'student_marks_tenant_school_exam_student_index');
            $table->index(['exam_id', 'verification_status'], 'student_marks_exam_verification_index');
        });

        Schema::create('mark_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'exam_id', 'status'], 'mark_approvals_tenant_school_exam_status_index');
        });

        Schema::create('student_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('calculated');
            $table->string('result_status', 20)->default('pending');
            $table->decimal('total_marks', 10, 2)->nullable();
            $table->decimal('maximum_marks', 10, 2)->nullable();
            $table->decimal('percentage', 6, 2)->nullable();
            $table->decimal('gpa', 5, 2)->nullable();
            $table->string('grade', 20)->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamp('calculated_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'student_id'], 'student_results_exam_student_unique');
            $table->index(['tenant_id', 'school_id', 'exam_id', 'status'], 'student_results_tenant_school_exam_status_index');
        });

        Schema::create('result_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_result_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('marks', 8, 2)->nullable();
            $table->decimal('maximum_marks', 8, 2);
            $table->decimal('percentage', 6, 2)->nullable();
            $table->decimal('grade_point', 5, 2)->nullable();
            $table->string('grade', 20)->nullable();
            $table->string('result_status', 20)->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['student_result_id', 'exam_subject_id'], 'result_items_result_subject_unique');
            $table->index(['tenant_id', 'school_id', 'subject_id'], 'result_items_tenant_school_subject_index');
        });

        Schema::create('report_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_result_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('generated');
            $table->string('file_path')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'student_id', 'revision'], 'report_cards_exam_student_revision_unique');
            $table->index(['tenant_id', 'school_id', 'student_id'], 'report_cards_tenant_school_student_index');
        });

        Schema::create('revaluation_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_result_id')->constrained()->cascadeOnDelete();
            $table->foreignId('result_item_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->decimal('requested_marks', 8, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'exam_id', 'status'], 'revaluation_requests_tenant_school_exam_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revaluation_requests');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('result_items');
        Schema::dropIfExists('student_results');
        Schema::dropIfExists('mark_approvals');
        Schema::dropIfExists('student_marks');
        Schema::dropIfExists('exam_assessments');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('grade_ranges');
        Schema::dropIfExists('grading_systems');
        Schema::dropIfExists('exam_types');
    }
};
