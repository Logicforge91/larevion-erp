<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            if (! Schema::hasColumn('academic_years', 'status')) {
                $table->string('status', 20)->default('open')->index();
            }
            if (! Schema::hasColumn('academic_years', 'closed_at')) {
                $table->timestamp('closed_at')->nullable();
            }
        });

        Schema::table('academic_sections', function (Blueprint $table): void {
            if (! Schema::hasColumn('academic_sections', 'capacity')) {
                $table->unsignedInteger('capacity')->default(0);
            }
        });

        Schema::create('curriculums', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'academic_year_id', 'academic_class_id']);
        });

        Schema::create('syllabus_topics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_id')->constrained('curriculums')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->date('target_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index(['curriculum_id', 'sequence']);
        });

        Schema::create('academic_holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('type', 30)->default('holiday');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_holidays');
        Schema::dropIfExists('syllabus_topics');
        Schema::dropIfExists('curriculums');
        Schema::table('academic_sections', function (Blueprint $table): void {
            if (Schema::hasColumn('academic_sections', 'capacity')) {
                $table->dropColumn('capacity');
            }
        });
        Schema::table('academic_years', function (Blueprint $table): void {
            if (Schema::hasColumn('academic_years', 'closed_at')) {
                $table->dropColumn('closed_at');
            }
            if (Schema::hasColumn('academic_years', 'status')) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            }
        });
    }
};
