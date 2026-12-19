<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebugRPTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_role_permissions_table(): void
    {
        $count = \Illuminate\Support\Facades\DB::table('role_permissions')->count();
        fwrite(STDERR, "\nrole_permissions count: ".$count."\n");
        if ($count > 0) {
            $rows = \Illuminate\Support\Facades\DB::table('role_permissions')->join('roles', 'roles.id', '=', 'role_permissions.role_id')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')->get(['roles.slug', 'permissions.name']);
            foreach ($rows as $r) {
                fwrite(STDERR, "  role={$r->slug} perm={$r->name}\n");
            }
        }

        // Check if any migration seeds role_permissions
        $roleScopes = \Illuminate\Support\Facades\DB::table('role_scopes')->count();
        fwrite(STDERR, "role_scopes count: ".$roleScopes."\n");

        $this->assertTrue(true);
    }
}
