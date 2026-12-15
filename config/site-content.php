<?php

/*
|--------------------------------------------------------------------------
| Dynamic site content — defaults
|--------------------------------------------------------------------------
| These values are the fallback copy for every public page. At runtime
| App\Services\SiteContentService merges any active `site_contents`
| database rows over these defaults, so platform administrators can edit
| public content from Super Admin → Settings without a code deploy.
| DatabaseSeeder's SiteContentSeeder also copies these defaults into the
| site_contents table.
*/

return [
    'pages' => [
        'features' => [
            'label' => 'Features',
            'title' => 'Everything your school needs',
            'summary' => 'A connected suite for academics and school operations.',
            'cards' => [
                ['Admissions & academics', 'Manage applications, class timetables and student records.', 'login?module=school_admin'],
                ['Finance & operations', 'Track school fees and review payments.', 'login?module=accountant'],
                ['Connected school community', 'Follow homework and school updates.', 'login?module=parent'],
            ],
        ],
        'solutions' => [
            'label' => 'Solutions',
            'title' => 'Built for every school',
            'summary' => 'Single campuses and multi-campus organizations.',
            'cards' => [
                ['School administration', 'Manage staff, students and campus operations.', 'login?module=school_admin'],
                ['Platform administration', 'Manage schools and subscriptions across the network.', 'platform.owner.home'],
                ['Teaching & learning', 'Access your classes and assignments.', 'login?module=teacher'],
            ],
        ],
        'about' => [
            'label' => 'About',
            'title' => 'Make school management simpler',
            'summary' => 'A unified experience for your school community.',
            'cards' => [
                ['School leaders', 'Review school activity in the principal workspace.', 'login?module=principal'],
                ['School teams', 'Coordinate staffing and school operations.', 'login?module=hr'],
                ['Families', 'Access your family’s school information.', 'login?module=parent'],
            ],
        ],
        'help-center' => [
            'label' => 'Help center',
            'title' => 'How can we help?',
            'summary' => 'Find your workspace or recover access to your account.',
            'cards' => [
                ['Account access', 'Reset your password using your account email.', 'password.request'],
                ['Student sign-in', 'Open your student workspace.', 'login?module=student'],
                ['Parent sign-in', 'Open your parent workspace.', 'login?module=parent'],
            ],
        ],
        'privacy' => [
            'label' => 'Privacy policy',
            'title' => 'Privacy & school data',
            'summary' => 'Contact your school for the privacy notice that applies to your workspace.',
            'cards' => [
                ['Scope and purpose', 'Ask your school which notice covers its use of student and staff records.', null],
                ['Rights and responsibilities', 'Direct questions about your own school records to your school administrator.', null],
                ['Contact and support', 'Get help finding the right workspace or contact channel.', 'website.help-center'],
            ],
        ],
        'terms' => [
            'label' => 'Terms of service',
            'title' => 'Platform terms',
            'summary' => 'Contact your school or platform representative for the agreement that applies to your workspace.',
            'cards' => [
                ['Scope and purpose', 'Ask your administrator for the agreement covering your school’s subscription.', null],
                ['Rights and responsibilities', 'Your school can answer questions about authorized use of its workspace.', null],
                ['Contact and support', 'Contact the EduNexa team with a question about a school subscription.', 'website.contact'],
            ],
        ],
        'accessibility' => [
            'label' => 'Accessibility statement',
            'title' => 'Accessibility at EduNexa',
            'summary' => 'We aim to make every EduNexa workspace usable by everyone, including people who rely on assistive technology.',
            'cards' => [
                ['Keyboard navigation', 'All workspaces support full keyboard operation, visible focus, and skip-to-content links.', null],
                ['Screen reader support', 'Pages use semantic landmarks, labels, and live regions for status messages.', null],
                ['Report an issue', 'Tell us about an accessibility barrier and we will work to fix it.', 'website.contact'],
            ],
        ],
        'pricing' => [
            'label' => 'Pricing',
            'title' => 'Plans that grow with you',
            'summary' => 'Compare subscription prices and included modules for your school.',
            'cards' => [],
        ],
        'contact' => [
            'label' => 'Contact',
            'title' => 'Talk to our team',
            'summary' => 'Tell us about your school and implementation needs.',
            'cards' => [],
            'primary_url' => '#explore',
            'primary_label' => 'Send enquiry',
        ],
        'demo' => [
            'label' => 'Book a demo',
            'title' => 'See EduNexa in action',
            'summary' => 'Request a guided walkthrough for your school.',
            'cards' => [],
            'primary_url' => '#explore',
            'primary_label' => 'Request a demo',
        ],
    ],

    'home' => [
        'eyebrow' => 'ONE CONNECTED SCHOOL PLATFORM',
        'title_lines' => ['Every school.', 'Every role.', 'One {brand}.'],
        'summary' => 'Bring admissions, academics, fees and daily school operations together in a secure, role-based workspace.',
        'features_title' => 'Everything your school needs',
        'features_summary' => 'Choose modules that fit your school’s workflows and subscription.',
        'features' => [
            ['Admissions & student records', 'Applications, enrollments, classes and student profiles.'],
            ['Academics & examinations', 'Timetables, attendance, assignments, marks and results.'],
            ['Fees & accounting', 'Invoices, payments, receipts and financial reporting.'],
            ['HR & payroll', 'Staff records, leave, attendance and salary workflows.'],
            ['Library & transport', 'Catalog, circulation, routes, vehicles and rider allocation.'],
            ['Communication & services', 'Notices, meetings, events and school service requests.'],
        ],
        'stats' => [
            ['Multi-school', 'Tenant-scoped workspaces'],
            ['{workspaces} role workspaces', 'Permission-aware access'],
            ['Connected operations', 'One shared school workflow'],
        ],
    ],

    'platform_owner' => [
        'hero_eyebrow' => 'Platform owner workspace',
        'hero_title_lines' => ['Run the school network', 'from one platform.'],
        'hero_copy' => 'Govern tenant workspaces, school onboarding, subscriptions, marketplace operations and platform-wide access from a dedicated Super Admin workspace.',
        'capabilities_title' => 'Purpose-built for the application owner.',
        'capabilities_summary' => 'Platform governance is separate from each school’s daily workspace.',
        'capabilities' => [
            ['school', 'purple', 'Tenant and school network', 'Review onboarding, workspace status, domains, settings and school approvals.'],
            ['chart', 'blue', 'Plans and platform health', 'Manage subscription plans, usage limits and network-level operating metrics.'],
            ['store', 'green', 'Marketplace governance', 'Oversee vendors and marketplace operations across participating schools.'],
        ],
        'cta_title' => 'Continue to Super Admin.',
        'cta_copy' => 'Sign-in is restricted to authorized platform administrator accounts.',
    ],
];
