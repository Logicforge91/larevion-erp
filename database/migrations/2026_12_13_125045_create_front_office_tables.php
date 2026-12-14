<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_passes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('pass_number', 40);
            $table->string('visitor_name', 120);
            $table->string('contact', 80)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expected_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->string('status', 30)->default('expected')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'pass_number']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('front_office_appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('requester_name', 120);
            $table->string('requester_contact', 80)->nullable();
            $table->string('requester_type', 40)->default('parent');
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 30)->default('requested')->index();
            $table->string('purpose', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'status', 'scheduled_at']);
        });

        Schema::create('front_office_complaints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('complaint_number', 40);
            $table->string('complainant_name', 120);
            $table->string('contact', 80)->nullable();
            $table->string('category', 60)->default('general');
            $table->string('subject', 180);
            $table->text('description');
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('open')->index();
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'complaint_number']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('correspondence_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('reference_number', 60);
            $table->string('direction', 20)->default('inbound');
            $table->string('subject', 180);
            $table->text('summary')->nullable();
            $table->string('correspondent_name', 120);
            $table->string('contact', 80)->nullable();
            $table->string('channel', 40)->default('letter');
            $table->date('correspondent_date')->nullable();
            $table->string('status', 30)->default('filed')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('filed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'reference_number']);
            $table->index(['school_id', 'direction', 'status']);
        });

        Schema::create('pickup_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('requested_by_name', 120);
            $table->string('contact', 80)->nullable();
            $table->string('authorized_person_name', 120);
            $table->string('relationship', 80)->nullable();
            $table->string('reason', 255)->nullable();
            $table->date('requested_date')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_change_requests');
        Schema::dropIfExists('correspondence_records');
        Schema::dropIfExists('front_office_complaints');
        Schema::dropIfExists('front_office_appointments');
        Schema::dropIfExists('visitor_passes');
    }
};
