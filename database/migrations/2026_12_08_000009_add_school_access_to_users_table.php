<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'name']);
        });

        Schema::create('designations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 40)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('school_id')->constrained()->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
            $table->string('phone', 60)->nullable()->after('email');
            $table->string('role', 50)->default('school_admin')->after('phone');
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('username')->nullable()->unique();
            $table->text('mfa_secret')->nullable();
            $table->boolean('mfa_enabled')->default(false);
            $table->json('preferences')->nullable();
            $table->index(['school_id', 'role']);
            $table->index(['school_id', 'department_id']);
            $table->index(['school_id', 'designation_id']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_username_unique');
            $table->dropIndex(['is_active']);
            $table->dropIndex(['school_id', 'designation_id']);
            $table->dropIndex(['school_id', 'department_id']);
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'role']);
            $table->dropForeign(['designation_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn([
                'school_id',
                'department_id',
                'designation_id',
                'phone',
                'role',
                'is_active',
                'last_login_at',
                'username',
                'mfa_secret',
                'mfa_enabled',
                'preferences',
            ]);
        });

        Schema::dropIfExists('designations');
        Schema::dropIfExists('departments');
    }
};
