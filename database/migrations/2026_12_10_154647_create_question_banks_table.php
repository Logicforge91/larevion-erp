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
        Schema::create('question_banks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_class_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 200);
            $table->string('code', 60);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'code'], 'question_banks_school_code_unique');
            $table->index(['tenant_id', 'school_id', 'status'], 'question_banks_scope_status_index');
        });

        Schema::table('questions', function (Blueprint $table): void {
            $table->dropForeign(['quiz_id']);
        });

        Schema::table('questions', function (Blueprint $table): void {
            $table->foreignId('quiz_id')->nullable()->change();
            $table->foreignId('question_bank_id')->nullable()->after('quiz_id')->constrained('question_banks')->cascadeOnDelete();
            $table->unique(['question_bank_id', 'sort_order'], 'questions_bank_order_unique');
            $table->index(['tenant_id', 'school_id', 'question_bank_id'], 'questions_scope_bank_index');
            $table->foreign('quiz_id')->references('id')->on('quizzes')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->dropUnique('questions_bank_order_unique');
            $table->dropIndex('questions_scope_bank_index');
            $table->dropForeign(['question_bank_id']);
            $table->dropColumn('question_bank_id');
        });

        Schema::dropIfExists('question_banks');
    }
};
