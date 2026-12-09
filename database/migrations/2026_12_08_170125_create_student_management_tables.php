<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_profiles')) {
            Schema::create('student_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('national_id', 80)->nullable();
                $table->string('preferred_name', 120)->nullable();
                $table->string('religion', 80)->nullable();
                $table->string('nationality', 80)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'national_id']);
            });
        }
        if (! Schema::hasTable('guardians')) {
            Schema::create('guardians', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name', 150);
                $table->string('email')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('national_id', 80)->nullable();
                $table->timestamps();
                $table->index(['school_id', 'email']);
                $table->index(['school_id', 'phone']);
            });
        }
        if (! Schema::hasTable('student_guardians')) {
            Schema::create('student_guardians', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
                $table->string('relationship', 80)->nullable();
                $table->boolean('is_primary')->default(false);
                $table->boolean('authorized_for_portal')->default(false);
                $table->boolean('receives_academic_notices')->default(true);
                $table->boolean('receives_financial_notices')->default(false);
                $table->timestamps();
                $table->unique(['student_id', 'guardian_id']);
                $table->index(['school_id', 'student_id', 'is_primary']);
            });
        }
        if (! Schema::hasTable('student_enrollments')) {
            Schema::create('student_enrollments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
                $table->string('class_name', 80);
                $table->string('section', 30)->nullable();
                $table->unsignedInteger('roll_number')->nullable();
                $table->date('starts_on');
                $table->date('ends_on')->nullable();
                $table->string('status', 30)->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['school_id', 'academic_year_id', 'class_name', 'section', 'status'], 'stu_enrollments_scope_status_index');
                $table->index(['student_id', 'starts_on']);
            });
        }
        if (! Schema::hasTable('student_addresses')) {
            Schema::create('student_addresses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->string('type', 30)->default('home');
                $table->string('line_1', 190);
                $table->string('line_2', 190)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('region', 100)->nullable();
                $table->string('postal_code', 30)->nullable();
                $table->string('country', 100)->nullable();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->index(['school_id', 'student_id', 'type']);
            });
        }
        if (! Schema::hasTable('student_documents')) {
            Schema::create('student_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 80);
                $table->string('disk', 50)->default('local');
                $table->string('path');
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size');
                $table->date('expires_on')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'student_id', 'type']);
            });
        }
        if (! Schema::hasTable('student_medical_records')) {
            Schema::create('student_medical_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('conditions')->nullable();
                $table->text('allergies')->nullable();
                $table->text('medications')->nullable();
                $table->text('emergency_notes')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'student_id']);
            });
        }
        if (! Schema::hasTable('student_transfers')) {
            Schema::create('student_transfers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('target_student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->foreignId('from_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('to_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('from_school_id')->nullable()->constrained('schools')->nullOnDelete();
                $table->foreignId('to_school_id')->nullable()->constrained('schools')->nullOnDelete();
                $table->foreignId('to_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->string('to_class_name', 80)->nullable();
                $table->string('to_section', 30)->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('pending');
                $table->text('reason')->nullable();
                $table->timestamp('transferred_at')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'student_id', 'status']);
            });
        }
        if (! Schema::hasTable('student_promotions')) {
            Schema::create('student_promotions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('from_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->foreignId('to_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->string('from_class_name', 80);
                $table->string('to_class_name', 80);
                $table->string('from_section', 30)->nullable();
                $table->string('to_section', 30)->nullable();
                $table->string('decision', 30);
                $table->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('promoted_at');
                $table->timestamps();
                $table->index(['school_id', 'to_academic_year_id', 'decision']);
            });
        }
        if (! Schema::hasTable('student_status_histories')) {
            Schema::create('student_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'student_id', 'created_at']);
            });
        }

        foreach (['students.medical.view' => 'medical.view', 'students.medical.manage' => 'medical.manage'] as $permissionName => $action) {
            $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $permissionName,
                    'module' => 'students',
                    'action' => $action,
                    'description' => 'Access confidential student medical information.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $authorizedRoles = DB::table('roles')->whereNull('tenant_id')->whereIn('slug', ['super_admin', 'school_admin', 'principal'])->pluck('id');
                foreach ($authorizedRoles as $roleId) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['students.medical.view', 'students.medical.manage'] as $permissionName) {
            $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
            if ($permissionId) {
                DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_transfers');
        Schema::dropIfExists('student_medical_records');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_addresses');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('student_profiles');
    }
};
