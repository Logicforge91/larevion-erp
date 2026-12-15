<?php

/*
|--------------------------------------------------------------------------
| EduNexa — single product identity, 11 role workspaces
|--------------------------------------------------------------------------
| One dashboard shell, one auth module. Every workspace below maps to an
| existing Laravel route (see EduNexa_UI_Implementation_Visual_Prototype.docx,
| SPECIFICATION / 10 + DESIGN ADDENDUM / 13-16). Keys are the exact 11 role
| identifiers from the specification; `role` is the value stored on users.
|
| Nav item shape: ['label' => ..., 'icon' => <sprite icon>, 'route' => <name>,
|                  'params' => [...], 'primary' => bool]
| `primary` marks the Figma primary-module frame for the workspace.
*/

return [
    'brand' => [
        'name' => env('APP_NAME', 'EduNexa'),
        'descriptor' => 'School ERP',
        // Design tokens (SPECIFICATION / 02 + ADDENDUM / 13). Mirrored as CSS
        // custom properties in resources/css/edunexa.css + app.css :root.
        'tokens' => [
            'primary' => '#174B80',
            'accent' => '#0E827B',
            'background' => '#F1F5F9',
            'text' => '#17243B',
            'success' => '#16794B',
            'warning' => '#9A6700',
            'danger' => '#B42318',
            'info' => '#174B80',
        ],
        'layout' => [
            'sidebar_expanded' => 256,
            'sidebar_compact' => 72,
            'header_height' => 64,
            'card_radius' => 12,
        ],
    ],

    // Marketplace/vendor remains reachable from school workspaces; it is not
    // one of the 11 ERP workspaces in the specification.
    'extra_workspaces' => ['vendor'],

    // Marketplace vendor workspace: not one of the 11 ERP workspaces, but
    // WorkspaceRegistry::all() includes it so /vendor/login and the
    // homepage vendor portal links keep resolving.
    'vendor_workspace' => [
        'key' => 'vendor',
        'role' => 'vendor',
        'label' => 'Vendor',
        'short' => 'Vendor',
        'tagline' => 'Products, orders, settlements and support',
        'description' => 'Products, orders, settlements and support',
        'icon' => 'store',
        'tone' => 'purple',
        'accent' => '#174B80',
        'path' => 'vendor',
        'home_route' => 'vendor.dashboard',
        'login_route' => 'login',
        'register_route' => 'register',
        'platforms' => ['Web', 'Mobile'],
        'public' => true,
    ],

    'invitation_roles' => [
        'platform',
        'school_owner',
        'school_admin',
        'principal',
        'teacher',
        'student',
        'parent',
        'accountant',
        'hr',
        'librarian',
        'transport_manager',
        'vendor',
    ],

    'workspaces' => [
        'platform' => [
            'key' => 'platform',
            'role' => 'super_admin',
            'label' => 'Platform',
            'short' => 'Super Admin',
            'tagline' => 'Platform governance across every school',
            'scope' => 'Platform-level resources only. No automatic access to student records.',
            'icon' => 'shield',
            'accent' => '#174B80',
            'path' => 'platform',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'school_owner' => [
            'key' => 'school_owner',
            'role' => 'school_owner',
            'label' => 'School Owner',
            'short' => 'Owner',
            'tagline' => 'Governance across your authorised campuses',
            'scope' => 'Assigned organisation and its authorised campuses only.',
            'icon' => 'school',
            'accent' => '#0E827B',
            'path' => 'school-owner',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'school_admin' => [
            'key' => 'school_admin',
            'role' => 'school_admin',
            'label' => 'School Admin',
            'short' => 'School Admin',
            'tagline' => 'Daily operations for your school',
            'scope' => 'Assigned school/campus and the configured academic year.',
            'icon' => 'school',
            'accent' => '#174B80',
            'path' => 'workspace',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'principal' => [
            'key' => 'principal',
            'role' => 'principal',
            'label' => 'Principal',
            'short' => 'Principal',
            'tagline' => 'Academic leadership and results approval',
            'scope' => 'School-wide academic oversight for your campus assignment.',
            'icon' => 'graduation',
            'accent' => '#16794B',
            'path' => 'principal',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'teacher' => [
            'key' => 'teacher',
            'role' => 'teacher',
            'label' => 'Teacher',
            'short' => 'Teacher',
            'tagline' => 'Your classes, today and every day',
            'scope' => 'Assigned classes, subjects and students only.',
            'icon' => 'book',
            'accent' => '#174B80',
            'path' => 'teacher',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'student' => [
            'key' => 'student',
            'role' => 'student',
            'label' => 'Student',
            'short' => 'Student',
            'tagline' => 'Your learning, deadlines and results',
            'scope' => 'Your own record and enrolled classes only.',
            'icon' => 'student',
            'accent' => '#0E827B',
            'path' => 'student',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'parent' => [
            'key' => 'parent',
            'role' => 'parent',
            'label' => 'Parent',
            'short' => 'Parent',
            'tagline' => 'Your child\'s school day, in one place',
            'scope' => 'Only your verified, actively linked children.',
            'icon' => 'heart',
            'accent' => '#B42318',
            'path' => 'parent',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'accountant' => [
            'key' => 'accountant',
            'role' => 'accountant',
            'label' => 'Accountant',
            'short' => 'Accountant',
            'tagline' => 'Fees, billing and financial control',
            'scope' => 'Assigned school finance records, within your transaction limits.',
            'icon' => 'calculator',
            'accent' => '#16794B',
            'path' => 'accountant',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'hr' => [
            'key' => 'hr',
            'role' => 'hr',
            'label' => 'HR',
            'short' => 'HR',
            'tagline' => 'People, leave and payroll readiness',
            'scope' => 'Assigned school staff. Sensitive fields need separate grants.',
            'icon' => 'briefcase',
            'accent' => '#174B80',
            'path' => 'hr',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'librarian' => [
            'key' => 'librarian',
            'role' => 'librarian',
            'label' => 'Librarian',
            'short' => 'Librarian',
            'tagline' => 'Catalogue, loans and returns',
            'scope' => 'Assigned library/campus inventory and active borrowers.',
            'icon' => 'book',
            'accent' => '#9A6700',
            'path' => 'librarian',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],

        'transport_manager' => [
            'key' => 'transport_manager',
            'role' => 'transport_manager',
            'label' => 'Transport Manager',
            'short' => 'Transport',
            'tagline' => 'Routes, fleet and rider safety',
            'scope' => 'Assigned school routes, fleet and riders.',
            'icon' => 'branch',
            'accent' => '#0E827B',
            'path' => 'transport-manager',
            'home_route' => 'dashboard',
            'login_route' => 'login',
            'register_route' => 'register',
            'public' => false,
        ],
    ],
];
