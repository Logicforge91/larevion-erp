<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->boolean('is_system')->default(false);
            $table->boolean('full_platform_access')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'slug']);
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('module', 80)->index();
            $table->string('action', 80);
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['role_id', 'permission_id']);
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id', 'role_id']);
            $table->index(['tenant_id', 'user_id']);
        });
        Schema::create('user_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->boolean('allowed')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id', 'permission_id']);
        });
        Schema::create('role_scopes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('scope_type', 30);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->timestamps();
            $table->index(['role_id', 'scope_type', 'scope_id']);
        });
        Schema::create('role_permission_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
        });

        $permissions = ['students.view', 'students.create', 'students.update', 'students.archive', 'students.export', 'attendance.view', 'attendance.create', 'attendance.correct', 'attendance.approve', 'fees.view', 'fees.collect', 'fees.refund', 'fees.approve_refund', 'vendors.view', 'vendors.approve', 'orders.view', 'orders.fulfill', 'settlements.view', 'settlements.approve', 'roles.view', 'roles.manage', 'users.assign_roles', 'users.invite', 'tenant.settings.view', 'tenant.settings.update', 'admissions.view', 'admissions.create', 'admissions.approve', 'academics.view', 'academics.create', 'academics.update', 'reports.view', 'settings.view', 'settings.update'];
        foreach ($permissions as $name) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->insert(['name' => $name, 'module' => $module, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (['super_admin' => 'Platform administrator', 'school_admin' => 'School administrator', 'principal' => 'Principal', 'teacher' => 'Teacher', 'student' => 'Student', 'parent' => 'Parent', 'accountant' => 'Accountant', 'hr' => 'Human resources', 'vendor' => 'Vendor'] as $slug => $name) {
            DB::table('roles')->insert(['name' => $name, 'slug' => $slug, 'is_system' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $allPermissions = DB::table('permissions')->pluck('id', 'name');
        $systemRoles = DB::table('roles')->where('is_system', true)->pluck('id', 'slug');
        foreach ($allPermissions as $permissionName => $permissionId) {
            DB::table('role_permissions')->insert(['role_id' => $systemRoles['super_admin'], 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
            if (in_array($permissionName, ['roles.view', 'roles.manage', 'users.assign_roles', 'users.invite', 'tenant.settings.view', 'tenant.settings.update', 'students.view', 'students.create', 'students.update', 'students.archive', 'students.export', 'attendance.view', 'attendance.create', 'attendance.correct', 'attendance.approve', 'fees.view', 'fees.collect', 'fees.refund', 'fees.approve_refund', 'orders.view', 'admissions.view', 'admissions.create', 'admissions.approve', 'academics.view', 'academics.create', 'academics.update', 'reports.view', 'settings.view', 'settings.update'], true)) {
                DB::table('role_permissions')->insert(['role_id' => $systemRoles['school_admin'], 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
            }
            $defaultGrants = [
                'principal' => ['students.view', 'students.create', 'students.update', 'students.archive', 'students.export', 'attendance.view', 'attendance.create', 'attendance.correct', 'attendance.approve', 'fees.view', 'fees.collect', 'admissions.view', 'admissions.create', 'admissions.approve', 'academics.view', 'academics.create', 'academics.update', 'reports.view', 'settings.view'],
                'teacher' => ['students.view', 'attendance.view', 'attendance.create'],
                'student' => ['students.view', 'attendance.view'],
                'parent' => ['students.view', 'fees.view'],
                'accountant' => ['fees.view', 'fees.collect', 'fees.refund'],
                'vendor' => ['vendors.view', 'orders.view', 'orders.fulfill'],
            ];
            foreach ($defaultGrants as $roleSlug => $permissionNames) {
                if (in_array($permissionName, $permissionNames, true)) {
                    DB::table('role_permissions')->insert(['role_id' => $systemRoles[$roleSlug], 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission_audits');
        Schema::dropIfExists('role_scopes');
        Schema::dropIfExists('user_permissions');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
