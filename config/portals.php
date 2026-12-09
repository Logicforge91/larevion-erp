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
        'platform' => [
            'email' => env('DEMO_PLATFORM_EMAIL', 'platform.demo@larevion.test'),
            'password' => env('DEMO_PLATFORM_PASSWORD', 'Platform@12345'),
        ],
        'school_admin' => [
            'email' => env('DEMO_SCHOOL_ADMIN_EMAIL', 'schooladmin.demo@larevion.test'),
            'password' => env('DEMO_SCHOOL_ADMIN_PASSWORD', 'SchoolAdmin@12345'),
        ],
        'principal' => [
            'email' => env('DEMO_PRINCIPAL_EMAIL', 'principal.demo@larevion.test'),
            'password' => env('DEMO_PRINCIPAL_PASSWORD', 'Principal@12345'),
        ],
        'teacher' => [
            'email' => env('DEMO_TEACHER_EMAIL', 'teacher.demo@larevion.test'),
            'password' => env('DEMO_TEACHER_PASSWORD', 'Teacher@12345'),
        ],
        'student' => [
            'email' => env('DEMO_STUDENT_EMAIL', 'student.demo@larevion.test'),
            'password' => env('DEMO_STUDENT_PASSWORD', 'Student@12345'),
        ],
        'parent' => [
            'email' => env('DEMO_PARENT_EMAIL', 'parent.demo@larevion.test'),
            'password' => env('DEMO_PARENT_PASSWORD', 'Parent@12345'),
        ],
        'accountant' => [
            'email' => env('DEMO_ACCOUNTANT_EMAIL', 'accountant.demo@larevion.test'),
            'password' => env('DEMO_ACCOUNTANT_PASSWORD', 'Accountant@12345'),
        ],
        'hr' => [
            'email' => env('DEMO_HR_EMAIL', 'hr.demo@larevion.test'),
            'password' => env('DEMO_HR_PASSWORD', 'HrDemo@12345'),
        ],
        'vendor' => [
            'email' => env('DEMO_VENDOR_EMAIL', 'vendor.demo@larevion.test'),
            'password' => env('DEMO_VENDOR_PASSWORD', 'Vendor@12345'),
        ],
    ],
];
