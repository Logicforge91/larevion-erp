<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canonical web URLs no longer carry the workspace in the path
     * (/platform/schools, /workspace/modules/students) — the workspace is
     * the ?workspace=… query parameter instead (/schools?workspace=platform,
     * /students?workspace=school_admin). Rewrite the stored route
     * permission endpoints and the platform schools menu route name to match.
     */
    public function up(): void
    {
        if (Schema::hasTable('route_permission_requirements')) {
            $this->rewriteEndpoints(function (string $endpoint): string {
                if (str_contains($endpoint, ' workspace/modules/')) {
                    return str_replace(' workspace/modules/', ' ', $endpoint);
                }

                return preg_replace('#^((?:GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS) )platform/schools(?=/|$)#', '$1schools', $endpoint) ?? $endpoint;
            });
        }

        if (Schema::hasTable('workspace_menu_items')) {
            DB::table('workspace_menu_items')
                ->where('route', 'super-admin.schools')
                ->update(['route' => 'website.schools']);

            // The unified /{module} dispatcher is named super-admin.module.
            DB::table('workspace_menu_items')
                ->where('route', 'school-admin.operations.index')
                ->update(['route' => 'super-admin.module']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workspace_menu_items')) {
            DB::table('workspace_menu_items')
                ->where('route', 'website.schools')
                ->where('workspace_key', 'platform')
                ->update(['route' => 'super-admin.schools']);

            DB::table('workspace_menu_items')
                ->where('route', 'super-admin.module')
                ->where('workspace_key', '!=', 'platform')
                ->update(['route' => 'school-admin.operations.index']);
        }

        if (! Schema::hasTable('route_permission_requirements')) {
            return;
        }

        $modules = [
            'academics', 'admissions', 'attendance', 'certificates', 'communication',
            'documents', 'events', 'examinations', 'finance', 'front-office',
            'guardians', 'health', 'help-desk', 'hostel', 'hr', 'id-cards',
            'inventory', 'library', 'lms', 'onboarding-tasks', 'payroll', 'reports',
            'settings', 'students', 'timetable', 'transport',
        ];

        $this->rewriteEndpoints(function (string $endpoint) use ($modules): string {
            if (preg_match('#^((?:GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS) )([^ ]+)$#', $endpoint, $m) !== 1) {
                return $endpoint;
            }

            $segment = explode('/', $m[2])[0];

            return in_array($segment, $modules, true)
                ? $m[1].'workspace/modules/'.$m[2]
                : $endpoint;
        });
    }

    /**
     * @param  callable(string): string  $rewrite
     */
    private function rewriteEndpoints(callable $rewrite): void
    {
        $endpoints = DB::table('route_permission_requirements')
            ->distinct()
            ->pluck('endpoint');

        foreach ($endpoints as $endpoint) {
            $new = $rewrite((string) $endpoint);
            if ($new === $endpoint) {
                continue;
            }

            $permissionIds = DB::table('route_permission_requirements')
                ->where('endpoint', $endpoint)
                ->pluck('permission_id');

            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('route_permission_requirements')
                    ->where('endpoint', $new)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if ($exists) {
                    DB::table('route_permission_requirements')
                        ->where('endpoint', $endpoint)
                        ->where('permission_id', $permissionId)
                        ->delete();
                } else {
                    DB::table('route_permission_requirements')
                        ->where('endpoint', $endpoint)
                        ->where('permission_id', $permissionId)
                        ->update(['endpoint' => $new]);
                }
            }
        }
    }
};
