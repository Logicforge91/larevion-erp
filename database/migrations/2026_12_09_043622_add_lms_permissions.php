<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'lms.view' => 'View courses, lessons, quizzes, and learning progress.',
            'lms.create' => 'Create courses, lessons, quizzes, and questions.',
            'lms.update' => 'Update LMS content and settings.',
            'lms.enroll' => 'Enroll students in courses.',
            'lms.progress' => 'Track lesson progress.',
            'lms.submit' => 'Start and submit quiz attempts.',
            'lms.evaluate' => 'Evaluate manual quiz answers.',
            'lms.publish' => 'Publish courses, lessons, and quizzes.',
        ];
        foreach ($permissions as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['module' => $module, 'action' => $action, 'description' => $description, 'created_at' => now(), 'updated_at' => now()],
            );
        }
        $permissionIds = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id', 'name');
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'school_admin', 'principal', 'teacher', 'student', 'parent'])->pluck('id', 'slug');
        $grants = [
            'super_admin' => array_keys($permissions),
            'school_admin' => ['lms.view', 'lms.create', 'lms.update', 'lms.enroll', 'lms.evaluate', 'lms.publish'],
            'principal' => ['lms.view', 'lms.create', 'lms.update', 'lms.enroll', 'lms.evaluate', 'lms.publish'],
            'teacher' => ['lms.view', 'lms.create', 'lms.update', 'lms.enroll', 'lms.evaluate', 'lms.publish'],
            'student' => ['lms.view', 'lms.progress', 'lms.submit'],
            'parent' => ['lms.view'],
        ];
        foreach ($grants as $role => $permissionNames) {
            foreach ($permissionNames as $permissionName) {
                $roleId = $roleIds[$role] ?? null;
                $permissionId = $permissionIds[$permissionName] ?? null;
                if (! $roleId || ! $permissionId) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('name', [
            'lms.view', 'lms.create', 'lms.update', 'lms.enroll', 'lms.progress', 'lms.submit', 'lms.evaluate', 'lms.publish',
        ])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
