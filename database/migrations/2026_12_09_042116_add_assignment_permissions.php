<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'assignments.view' => 'View assignments and submission status.',
            'assignments.create' => 'Create and edit assignments.',
            'assignments.update' => 'Manage assignment attachments.',
            'assignments.submit' => 'Submit assignment work.',
            'assignments.evaluate' => 'Evaluate assignment submissions.',
            'assignments.publish' => 'Publish assignments and feedback.',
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
            'school_admin' => ['assignments.view', 'assignments.create', 'assignments.update', 'assignments.evaluate', 'assignments.publish'],
            'principal' => ['assignments.view', 'assignments.create', 'assignments.update', 'assignments.evaluate', 'assignments.publish'],
            'teacher' => ['assignments.view', 'assignments.create', 'assignments.update', 'assignments.evaluate', 'assignments.publish'],
            'student' => ['assignments.view', 'assignments.submit'],
            'parent' => ['assignments.view'],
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
            'assignments.view', 'assignments.create', 'assignments.update', 'assignments.submit', 'assignments.evaluate', 'assignments.publish',
        ])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
