<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admission_enquiries')) {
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
        }

        if (! Schema::hasTable('admission_applications')) {
            Schema::create('admission_applications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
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
                $table->timestamp('submitted_at')->nullable();
                $table->json('documents')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['school_id', 'application_number']);
                $table->index(['school_id', 'branch_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_enquiries');
    }
};
