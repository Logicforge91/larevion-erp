<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('code', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('visibility', 30)->default('school');
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'status'], 'courses_scope_status_index');
            $table->index(['school_id', 'academic_year_id', 'status'], 'courses_year_status_index');
            $table->unique(['school_id', 'code'], 'courses_school_code_unique');
        });

        Schema::create('course_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->unique(['course_id', 'sort_order'], 'course_modules_course_order_unique');
            $table->index(['tenant_id', 'school_id', 'course_id'], 'course_modules_scope_course_index');
        });

        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_module_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('lesson_type', 30)->default('text');
            $table->string('media_path')->nullable();
            $table->string('media_url')->nullable();
            $table->string('media_processing_status', 30)->default('ready');
            $table->unsignedInteger('sort_order')->default(1);
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['course_module_id', 'sort_order'], 'lessons_module_order_unique');
            $table->index(['tenant_id', 'school_id', 'course_id', 'status'], 'lessons_scope_course_status_index');
        });

        Schema::create('course_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active');
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'student_id'], 'course_enrollments_course_student_unique');
            $table->index(['tenant_id', 'school_id', 'student_id', 'status'], 'course_enrollments_student_status_index');
        });

        Schema::create('lesson_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('not_started');
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
            $table->unique(['lesson_id', 'student_id'], 'lesson_progress_lesson_student_unique');
            $table->index(['tenant_id', 'school_id', 'student_id', 'course_id', 'status'], 'lesson_progress_student_course_status_index');
        });

        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('course_module_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('attempts_allowed')->default(1);
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->decimal('pass_percentage', 5, 2)->nullable();
            $table->string('evaluation_policy', 30)->default('immediate');
            $table->boolean('show_correct_answers')->default(false);
            $table->timestamp('reveal_answers_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'school_id', 'status'], 'quizzes_scope_status_index');
            $table->index(['course_id', 'status'], 'quizzes_course_status_index');
        });

        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('question_type', 30)->default('single_choice');
            $table->text('prompt');
            $table->decimal('marks', 8, 2)->default(1);
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('evaluation_mode', 30)->default('automatic');
            $table->json('answer_key')->nullable();
            $table->timestamps();
            $table->unique(['quiz_id', 'sort_order'], 'questions_quiz_order_unique');
            $table->index(['tenant_id', 'school_id', 'quiz_id'], 'questions_scope_quiz_index');
        });

        Schema::create('question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('option_text');
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
            $table->unique(['question_id', 'sort_order'], 'question_options_question_order_unique');
            $table->index(['tenant_id', 'school_id', 'question_id'], 'question_options_scope_question_index');
        });

        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('status', 30)->default('in_progress');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->text('feedback')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['quiz_id', 'student_id', 'attempt_number'], 'quiz_attempts_quiz_student_number_unique');
            $table->index(['tenant_id', 'school_id', 'quiz_id', 'student_id', 'status'], 'quiz_attempts_scope_student_status_index');
        });

        Schema::create('quiz_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->decimal('marks_awarded', 8, 2)->nullable();
            $table->boolean('is_correct')->nullable();
            $table->string('evaluation_status', 30)->default('pending');
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['quiz_attempt_id', 'question_id'], 'quiz_answers_attempt_question_unique');
            $table->index(['tenant_id', 'school_id', 'quiz_attempt_id'], 'quiz_answers_scope_attempt_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('course_modules');
        Schema::dropIfExists('courses');
    }
};
