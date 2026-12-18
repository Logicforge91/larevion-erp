<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $destinations = [
            'Feature Management' => ['route' => 'super-admin.module', 'params' => ['module' => 'features', 'workspace' => 'platform']],
            'Website & CMS' => ['route' => 'super-admin.module', 'params' => ['module' => 'website-cms', 'workspace' => 'platform']],
            'Reports & Analytics' => ['route' => 'super-admin.module', 'params' => ['module' => 'reports', 'workspace' => 'platform']],
            'System Settings' => ['route' => 'super-admin.module', 'params' => ['module' => 'system-settings', 'workspace' => 'platform']],
        ];

        foreach ($destinations as $label => $destination) {
            DB::table('workspace_menu_items')
                ->where('label', $label)
                ->where(function (Builder $query): void {
                    $query->where('portal', 'platform_menu')->orWhereNull('portal');
                })
                ->update([
                    'route' => $destination['route'],
                    'params' => json_encode($destination['params']),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $legacyDestinations = [
            'Feature Management' => ['route' => 'super-admin.module', 'params' => ['module' => 'settings']],
            'Website & CMS' => ['route' => 'super-admin.module', 'params' => ['module' => 'settings']],
            'Reports & Analytics' => ['route' => 'dashboard', 'params' => ['workspace' => 'platform']],
            'System Settings' => ['route' => 'super-admin.module', 'params' => ['module' => 'settings']],
        ];

        foreach ($legacyDestinations as $label => $destination) {
            DB::table('workspace_menu_items')
                ->where('label', $label)
                ->where(function (Builder $query): void {
                    $query->where('portal', 'platform_menu')->orWhereNull('portal');
                })
                ->update([
                    'route' => $destination['route'],
                    'params' => json_encode($destination['params']),
                    'updated_at' => now(),
                ]);
        }
    }
};
