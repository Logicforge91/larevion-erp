<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->unsignedInteger('capacity')->default(0);
            $table->string('building', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'branch_id', 'academic_year_id', 'status'], 'timetable_templates_scope_index');
            $table->index(['school_id', 'branch_id']);
        });

        Schema::create('periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('period_number');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_break')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'branch_id', 'period_number'], 'periods_scope_number_index');
        });

        Schema::create('timetable_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->json('configuration');
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('timetables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_template_id')->nullable()->constrained('timetable_templates')->nullOnDelete();
            $table->string('name', 120);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'academic_year_id', 'status'], 'timetables_scope_status_index');
            $table->index(['school_id', 'branch_id', 'academic_year_id', 'status'], 'timetables_scope_index');
        });

        Schema::create('timetable_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('timetable_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('entry_type', 20)->default('lesson');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['timetable_id', 'day_of_week', 'period_id'], 'tt_entries_timetable_slot_index');
            $table->index(['school_id', 'teacher_id', 'day_of_week', 'period_id'], 'tt_entries_teacher_slot_index');
            $table->index(['school_id', 'classroom_id', 'day_of_week', 'period_id'], 'tt_entries_classroom_slot_index');
            $table->index(['school_id', 'branch_id', 'day_of_week', 'period_id'], 'timetable_entries_branch_slot_index');
            $table->index(['school_id', 'day_of_week'], 'te_school_day_idx');
        });

        Schema::create('teacher_availability', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->foreignId('period_id')->nullable()->constrained()->cascadeOnDelete();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->boolean('is_available')->default(false);
            $table->timestamps();
            $table->index(['school_id', 'teacher_id', 'day_of_week'], 'teacher_availability_scope_index');
            $table->index(['school_id', 'branch_id', 'teacher_id', 'day_of_week'], 'teacher_availability_branch_scope_index');
        });

        Schema::create('teacher_substitutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('timetable_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('original_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('substitute_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->date('substitution_date');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('assigned');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['timetable_entry_id', 'substitution_date'], 'teacher_substitution_date_unique');
            $table->index('school_id', 'teacher_substitutions_school_index');
            $table->index(['school_id', 'branch_id', 'substitution_date'], 'teacher_substitutions_scope_index');
        });

        Schema::create('timetable_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('timetable_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->text('change_summary')->nullable();
            $table->foreignId('published_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();
            $table->unique(['timetable_id', 'version'], 'timetable_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_versions');
        Schema::dropIfExists('teacher_substitutions');
        Schema::dropIfExists('teacher_availability');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('timetable_templates');
        Schema::dropIfExists('periods');
        Schema::dropIfExists('classrooms');
    }
};
