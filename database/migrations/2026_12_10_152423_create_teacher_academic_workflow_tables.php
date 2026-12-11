<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('employee_number', 80)->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('employment_type', 40)->default('full_time');
            $table->date('joined_on')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->text('bio')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique('teacher_id');
            $table->unique(['school_id', 'employee_number'], 'teacher_school_employee_unique');
            $table->index(['tenant_id', 'school_id', 'status'], 'teacher_profiles_scope_status_index');
        });

        Schema::create('teacher_qualifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('qualification', 180);
            $table->string('institution', 180)->nullable();
            $table->string('specialization', 180)->nullable();
            $table->unsignedSmallInteger('completed_year')->nullable();
            $table->string('document_disk', 50)->nullable();
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'teacher_id'], 'teacher_qualifications_scope_index');
        });

        Schema::create('teacher_employment_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('job_title', 120);
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'teacher_id', 'status'], 'teacher_employment_scope_status_index');
        });

        Schema::create('lesson_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->date('plan_date');
            $table->date('week_start')->nullable();
            $table->date('week_end')->nullable();
            $table->text('objectives')->nullable();
            $table->text('activities')->nullable();
            $table->text('resources')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'teacher_id', 'plan_date'], 'lesson_plans_teacher_date_index');
            $table->index(['school_id', 'academic_class_id', 'academic_section_id', 'plan_date'], 'lesson_plans_class_date_index');
        });

        Schema::create('study_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'teacher_id', 'status'], 'study_materials_teacher_status_index');
            $table->index(['school_id', 'academic_class_id', 'academic_section_id'], 'study_materials_class_index');
        });

        Schema::create('parent_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('mode', 30)->default('in_person');
            $table->string('status', 30)->default('requested')->index();
            $table->string('purpose', 200)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'teacher_id', 'scheduled_at'], 'parent_meetings_teacher_schedule_index');
            $table->index(['school_id', 'parent_id', 'status'], 'parent_meetings_parent_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_meetings');
        Schema::dropIfExists('study_materials');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('teacher_employment_records');
        Schema::dropIfExists('teacher_qualifications');
        Schema::dropIfExists('teacher_profiles');
    }
};
