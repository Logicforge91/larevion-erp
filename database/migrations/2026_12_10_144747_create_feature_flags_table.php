<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->string('module', 80)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('feature_flags')->insert([
            ['key' => 'admissions', 'label' => 'Admissions', 'description' => 'Lead, application, and enrollment workflows.', 'module' => 'school', 'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'students', 'label' => 'Students', 'description' => 'Student records, guardians, and enrollment data.', 'module' => 'school', 'sort_order' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'attendance', 'label' => 'Attendance', 'description' => 'Attendance, leave, and notification workflows.', 'module' => 'school', 'sort_order' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'finance', 'label' => 'Finance', 'description' => 'Fees, invoices, payments, and accounting workflows.', 'module' => 'school', 'sort_order' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'marketplace', 'label' => 'Marketplace', 'description' => 'Vendor catalogue and school purchasing workflows.', 'module' => 'marketplace', 'sort_order' => 50, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'examinations', 'label' => 'Examinations', 'description' => 'Exam scheduling, grading, and result publishing.', 'module' => 'learning', 'sort_order' => 60, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'assignments', 'label' => 'Assignments', 'description' => 'Assignment distribution and submission workflows.', 'module' => 'learning', 'sort_order' => 70, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'lms', 'label' => 'Learning management', 'description' => 'Courses, lessons, and learning resources.', 'module' => 'learning', 'sort_order' => 80, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feature_flags');
    }
};
