<?php

use Spatie\Permission\DefaultTeamResolver;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return [

    'models' => [

        'permission' => Permission::class,

        'role' => Role::class,

        'team' => null,

        'default_model' => null,
    ],

    'table_names' => [

        /*
         * The application already owns the `roles` and `permissions` tables
         * (its custom tenant-scoped RBAC). Spatie therefore stores its own
         * role/permission records in isolated tables so the two systems can
         * coexist without schema collisions. The linking tables keep their
         * conventional names because nothing else uses them.
         */

        'roles' => 'spatie_roles',

        'permissions' => 'spatie_permissions',

        'model_has_permissions' => 'model_has_permissions',

        'model_has_roles' => 'model_has_roles',

        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [

        'role_pivot_key' => null,
        'permission_pivot_key' => null,

        'model_morph_key' => 'model_id',

        'team_foreign_key' => 'team_id',
    ],

    'register_permission_check_method' => true,

    'register_octane_reset_listener' => false,

    'events_enabled' => false,

    'teams' => false,

    'team_resolver' => DefaultTeamResolver::class,

    'use_passport_client_credentials' => false,

    'display_permission_in_exception' => false,

    'display_role_in_exception' => false,

    'enable_wildcard_permission' => false,

    // 'wildcard_permission' => Spatie\Permission\WildcardPermission::class,

    'cache' => [

        'expiration_time' => DateInterval::createFromDateString('24 hours'),

        'key' => 'spatie.permission.cache',

        'store' => 'default',
    ],
];
