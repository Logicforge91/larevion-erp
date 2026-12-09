<?php

return [
    'modules' => [
        'platform' => [
            'label' => 'Super Admin',
            'description' => 'Platform governance, schools and subscriptions',
            'role' => 'super_admin',
            'route' => 'dashboard',
            'icon' => 'shield',
            'tone' => 'purple',
        ],
        'school_admin' => [
            'label' => 'School Admin',
            'description' => 'School operations, users and settings',
            'role' => 'school_admin',
            'route' => 'school-admin.dashboard',
            'icon' => 'school',
            'tone' => 'blue',
        ],
        'principal' => [
            'label' => 'Principal',
            'description' => 'Academic leadership and school outcomes',
            'role' => 'principal',
            'route' => 'principal.portal',
            'icon' => 'graduation',
            'tone' => 'green',
        ],
        'teacher' => [
            'label' => 'Teacher',
            'description' => 'Classes, attendance, lessons and assessments',
            'role' => 'teacher',
            'route' => 'teacher.portal',
            'icon' => 'book',
            'tone' => 'blue',
        ],
        'student' => [
            'label' => 'Student',
            'description' => 'Classes, homework, courses and results',
            'role' => 'student',
            'route' => 'student.portal',
            'icon' => 'student',
            'tone' => 'orange',
        ],
        'parent' => [
            'label' => 'Parent',
            'description' => 'Attendance, fees, notices and school updates',
            'role' => 'parent',
            'route' => 'parent.portal',
            'icon' => 'heart',
            'tone' => 'pink',
        ],
        'accountant' => [
            'label' => 'Accountant',
            'description' => 'Fees, invoices and financial reporting',
            'role' => 'accountant',
            'route' => 'accountant.portal',
            'icon' => 'calculator',
            'tone' => 'green',
        ],
        'hr' => [
            'label' => 'HR',
            'description' => 'People operations, leave and payroll',
            'role' => 'hr',
            'route' => 'hr.portal',
            'icon' => 'briefcase',
            'tone' => 'purple',
        ],
        'vendor' => [
            'label' => 'Vendor',
            'description' => 'Products, orders, settlements and support',
            'role' => 'vendor',
            'route' => 'vendor.dashboard',
            'icon' => 'store',
            'tone' => 'orange',
        ],
    ],

    'invitation_roles' => [
        'platform',
        'school_admin',
        'principal',
        'teacher',
        'student',
        'parent',
        'accountant',
        'hr',
    ],

    'demo_credentials' => [
        'student' => [
            'email' => env('DEMO_STUDENT_EMAIL', 'student.demo@larevion.test'),
            'password' => env('DEMO_STUDENT_PASSWORD', 'Student@12345'),
        ],
        'parent' => [
            'email' => env('DEMO_PARENT_EMAIL', 'parent.demo@larevion.test'),
            'password' => env('DEMO_PARENT_PASSWORD', 'Parent@12345'),
        ],
    ],
];
