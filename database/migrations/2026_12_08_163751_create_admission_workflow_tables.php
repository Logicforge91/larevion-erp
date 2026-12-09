<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admission_number_sequences')) {
            Schema::create('admission_number_sequences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedBigInteger('last_application_number')->default(0);
                $table->unsignedBigInteger('last_student_number')->default(0);
                $table->timestamps();
                $table->unique(['school_id', 'year']);
            });
        }
        if (! Schema::hasTable('application_guardians')) {
            Schema::create('application_guardians', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('relationship', 80)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 150)->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->index(['admission_application_id', 'is_primary']);
            });
        }
        if (! Schema::hasTable('application_documents')) {
            Schema::create('application_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('document_type', 80);
                $table->string('disk', 50)->default('local');
                $table->string('path');
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size');
                $table->string('status', 30)->default('pending')->index();
                $table->text('review_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['admission_application_id', 'document_type'], 'app_docs_application_type_index');
            });
        }
        if (! Schema::hasTable('admission_assessments')) {
            Schema::create('admission_assessments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('assessment_type', 80);
                $table->timestamp('scheduled_at')->nullable();
                $table->decimal('score', 8, 2)->nullable();
                $table->string('status', 30)->default('scheduled')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['admission_application_id', 'scheduled_at'], 'adm_assess_app_scheduled_index');
            });
        }
        if (! Schema::hasTable('admission_approvals')) {
            Schema::create('admission_approvals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('decision', 30);
                $table->text('reason')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
                $table->index(['admission_application_id', 'decided_at'], 'adm_approvals_app_decided_index');
            });
        }
        if (! Schema::hasTable('admission_waiting_lists')) {
            Schema::create('admission_waiting_lists', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
                $table->string('class_name', 80);
                $table->unsignedInteger('position');
                $table->string('status', 30)->default('waiting')->index();
                $table->timestamp('entered_at');
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'academic_year_id', 'class_name', 'status', 'position'], 'adm_waitlist_scope_position_index');
            });
        }
        if (! Schema::hasTable('admission_status_histories')) {
            Schema::create('admission_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index(['admission_application_id', 'created_at'], 'adm_status_app_created_index');
            });
        }
        if (! Schema::hasTable('admission_fee_transactions')) {
            Schema::create('admission_fee_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('receipt_number', 60)->unique();
                $table->string('type', 20);
                $table->decimal('amount', 12, 2);
                $table->string('payment_method', 30)->nullable();
                $table->string('reference', 150)->nullable();
                $table->text('note')->nullable();
                $table->timestamp('processed_at');
                $table->timestamps();
                $table->index(['admission_application_id', 'type', 'processed_at'], 'adm_fees_app_type_date_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_fee_transactions');
        Schema::dropIfExists('admission_status_histories');
        Schema::dropIfExists('admission_waiting_lists');
        Schema::dropIfExists('admission_approvals');
        Schema::dropIfExists('admission_assessments');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('application_guardians');
        Schema::dropIfExists('admission_number_sequences');
    }
};
