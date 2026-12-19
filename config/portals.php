<?php

return [
    'modules' => [
        'platform' => [
            'role' => 'super_admin',
            'label' => 'Platform',
        ],
        'school_owner' => [
            'role' => 'school_owner',
            'label' => 'School Owner',
        ],
        'school_admin' => [
            'role' => 'school_admin',
            'label' => 'School Admin',
        ],
        'principal' => [
            'role' => 'principal',
            'label' => 'Principal',
        ],
        'teacher' => [
            'role' => 'teacher',
            'label' => 'Teacher',
        ],
        'student' => [
            'role' => 'student',
            'label' => 'Student',
        ],
        'parent' => [
            'role' => 'parent',
            'label' => 'Parent',
        ],
        'accountant' => [
            'role' => 'accountant',
            'label' => 'Accountant',
        ],
        'hr' => [
            'role' => 'hr',
            'label' => 'HR',
        ],
        'vendor' => [
            'role' => 'vendor',
            'label' => 'Vendor',
        ],
        'librarian' => [
            'role' => 'librarian',
            'label' => 'Librarian',
        ],
        'transport_manager' => [
            'role' => 'transport_manager',
            'label' => 'Transport Manager',
        ],
    ],

    'demo_credentials' => [
        'platform' => [
            'email' => env('DEMO_PLATFORM_EMAIL'),
            'password' => env('DEMO_PLATFORM_PASSWORD'),
        ],
    ],
];
