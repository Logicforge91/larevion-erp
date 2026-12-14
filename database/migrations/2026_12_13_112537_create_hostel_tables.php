<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warden_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('type', 20)->default('mixed')->index();
            $table->string('location', 255)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('description', 255)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->string('room_number', 40);
            $table->integer('capacity')->default(1);
            $table->string('floor', 40)->nullable();
            $table->string('room_type', 40)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'hostel_id', 'room_number']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('bed_label', 40)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->date('allocated_on');
            $table->date('checked_out_on')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id']);
            $table->index(['hostel_room_id', 'status']);
        });

        Schema::create('hostel_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_allocation_id')->nullable()->constrained('hostel_allocations')->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20)->default('present')->index();
            $table->string('in_time', 10)->nullable();
            $table->string('out_time', 10)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'student_id', 'attendance_date']);
        });

        Schema::create('mess_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('menu_date');
            $table->string('meal_type', 20)->index();
            $table->string('title', 120)->nullable();
            $table->text('items');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'menu_date', 'meal_type']);
        });

        Schema::create('hostel_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 60)->default('general');
            $table->string('title', 180);
            $table->text('description');
            $table->string('status', 20)->default('open')->index();
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hostel_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_allocation_id')->nullable()->constrained('hostel_allocations')->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('request_type', 20)->default('leave')->index();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 255);
            $table->string('guardian_name', 120)->nullable();
            $table->string('guardian_contact', 120)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_leave_requests');
        Schema::dropIfExists('hostel_complaints');
        Schema::dropIfExists('mess_menus');
        Schema::dropIfExists('hostel_attendance');
        Schema::dropIfExists('hostel_allocations');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostels');
    }
};
