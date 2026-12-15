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
                ['Admissions & student records', 'Applications, enrollments, classes and student profiles.', 'website.feature:admissions'],
                ['Academics & examinations', 'Timetables, attendance, assignments, marks and results.', 'website.feature:academics'],
                ['Fees & accounting', 'Invoices, payments, receipts and financial reporting.', 'website.feature:fees'],
                ['HR & payroll', 'Staff records, leave, attendance and salary workflows.', 'website.feature:hr-payroll'],
                ['Library & transport', 'Catalog, circulation, routes, vehicles and rider allocation.', 'website.feature:library-transport'],
                ['Communication & services', 'Notices, meetings, events and school service requests.', 'website.feature:communication'],
            ],
        ],
        'solutions' => [
            'label' => 'Solutions',
            'title' => 'Built for every school',
            'summary' => 'Single campuses and multi-campus organizations.',
            'cards' => [
                ['School administration', 'Manage staff, students and campus operations.', 'website.feature:admissions'],
                ['Platform administration', 'Manage schools and subscriptions across the network.', 'login?module=platform'],
                ['Teaching & learning', 'Access your classes and assignments.', 'website.feature:academics'],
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
        'schools' => [
            'label' => 'Schools',
            'title' => 'Find your school',
            'summary' => 'Already at an EduNexa school? Open your portal, visit your school website, or bring EduNexa to a new campus.',
            'cards' => [
                ['Student & parent sign-in', 'Open the learner or family portal with your school-issued account.', 'login?module=student'],
                ['Staff & teacher sign-in', 'School teams sign in to their role-based workspace.', 'login?module=teacher'],
                ['School websites', 'Browse admissions and enquiry pages for EduNexa schools.', 'school.public'],
                ['Register your school', 'Submit your school for review and activate your workspace.', 'school.register'],
                ['Bring EduNexa home', 'Book a demo and see EduNexa running with your own school data.', 'website.demo'],
                ['Compare plans', 'See subscription plans and included modules before you start.', 'website.pricing'],
            ],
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
        'preview_roles' => [
            ['key' => 'principal', 'label' => 'Principal', 'accent' => '#174B80', 'headline' => 'Your school day, at a glance', 'focus' => 0, 'priority' => ['attendance', 'admission', 'fee']],
            ['key' => 'teacher', 'label' => 'Teacher', 'accent' => '#0B7168', 'headline' => 'Today’s classes, in one view', 'focus' => 1, 'priority' => ['attendance', 'register', 'admission']],
            ['key' => 'parent', 'label' => 'Parent', 'accent' => '#8A5F14', 'headline' => 'Your child’s school day', 'focus' => 1, 'priority' => ['fee', 'attendance', 'notice']],
            ['key' => 'accountant', 'label' => 'Accountant', 'accent' => '#1E7A4F', 'headline' => 'Fees and books, up to date', 'focus' => 2, 'priority' => ['fee', 'invoice', 'payment']],
        ],
        'day_title' => 'A day in EduNexa',
        'day_summary' => 'One connected workflow from the first register to the final notice home.',
        'day_steps' => [
            ['07:00', 'Attendance first', 'Teachers mark the register; principals see who is in, class by class.', 'academics'],
            ['08:30', 'New enrolment', 'An enquiry becomes an application, then a student record with guardians attached.', 'admissions'],
            ['10:15', 'Fees recorded', 'The office records a payment and issues a receipt against the right invoice.', 'fees'],
            ['13:00', 'Library & routes', 'Books are issued and bus routes checked before the closing bell.', 'library-transport'],
            ['15:30', 'Notice reaches home', 'Parents get the day’s notice in their own workspace — no paper circulars lost.', 'communication'],
        ],
        'faq_title' => 'Questions, answered',
        'faq' => [
            ['How do I sign in to my school?', 'Use the school code shared by your administrator on the “Find your school” section above, then choose your workspace — student, parent, teacher or staff. Forgot your code? Ask your school administrator or visit the Help center.'],
            ['When does login open?', 'EduNexa is currently in early access while we prepare launch. Schools can book a demo today to help shape the first release; we’ll invite founding schools first.'],
            ['Is my school’s data separate from other schools?', 'Yes. Every school has its own tenant-scoped workspace, and each role only sees the records its permissions allow.'],
            ['What does EduNexa cost?', 'Plans are listed on the Pricing page, with monthly and annual rates and any trial period shown per plan. Book a demo and we’ll confirm the right fit for your campuses.'],
            ['How do we get started?', 'Book a demo, tell us about your school and campuses, and we’ll walk through onboarding and the modules that match your workflows.'],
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

    'features' => [
        'admissions' => [
            'label' => 'Admissions',
            'title' => 'Admissions & student records',
            'summary' => 'Applications, enrollments, classes and student profiles — one record per learner from first enquiry to graduation.',
            'icon' => 'graduation',
            'module' => 'school_admin',
            'module_label' => 'School Admin workspace',
            'roles' => ['School Admin', 'Principal', 'Teacher', 'Parent'],
            'highlights' => [
                ['Admission enquiries & applications', 'Capture enquiries, review applications and confirm enrollments without spreadsheets.'],
                ['Student records & guardians', 'Profiles, guardians, documents and class history stay attached to the learner.'],
                ['Classes & sections', 'Assign students to classes and sections as cohorts change year to year.'],
                ['Transfers & certificates', 'Move records between branches and issue verifiable certificates when students leave.'],
            ],
        ],
        'academics' => [
            'label' => 'Academics',
            'title' => 'Academics & examinations',
            'summary' => 'Timetables, attendance, assignments, marks and results — the daily teaching loop in one workspace.',
            'icon' => 'book',
            'module' => 'teacher',
            'module_label' => 'Teacher workspace',
            'roles' => ['Teacher', 'Principal', 'Student', 'Parent'],
            'highlights' => [
                ['Timetables & attendance', 'Build class timetables and mark attendance from the same daily view.'],
                ['Assignments & learning', 'Post homework and materials; students track deadlines and submissions.'],
                ['Marks & results', 'Enter assessments, publish results and let families see progress in real time.'],
                ['Academic calendar', 'Terms, exams and events stay visible to staff, students and parents.'],
            ],
        ],
        'fees' => [
            'label' => 'Fees & accounting',
            'title' => 'Fees & accounting',
            'summary' => 'Invoices, payments, receipts and financial reporting — a clear ledger for every school.',
            'icon' => 'calculator',
            'module' => 'accountant',
            'module_label' => 'Accountant workspace',
            'roles' => ['Accountant', 'School Owner', 'Principal'],
            'highlights' => [
                ['Fee structures & invoices', 'Configure fee heads per term and generate invoices per student or class.'],
                ['Payments & receipts', 'Record payments, issue receipts and track outstanding balances.'],
                ['Accounting & reports', 'Journals, expenses and financial reports keep the books audit-ready.'],
                ['Parent fee visibility', 'Families see dues and payment history in the parent workspace.'],
            ],
        ],
        'hr-payroll' => [
            'label' => 'HR & payroll',
            'title' => 'HR & payroll',
            'summary' => 'Staff records, leave, attendance and salary workflows — your people operations, organized.',
            'icon' => 'briefcase',
            'module' => 'hr',
            'module_label' => 'HR workspace',
            'roles' => ['HR', 'School Admin', 'Principal'],
            'highlights' => [
                ['Staff records', 'Employee profiles, roles and documents in one secure place.'],
                ['Leave & attendance', 'Requests, approvals and staff attendance without paperwork chains.'],
                ['Payroll runs', 'Prepare salary workflows from approved attendance and staff data.'],
                ['Role-based access', 'HR sees people data; teachers and staff see only their own.'],
            ],
        ],
        'library-transport' => [
            'label' => 'Library & transport',
            'title' => 'Library & transport',
            'summary' => 'Catalog, circulation, routes, vehicles and rider allocation — campus services beyond the classroom.',
            'icon' => 'store',
            'module' => 'librarian',
            'module_label' => 'Librarian workspace',
            'roles' => ['Librarian', 'Transport Manager', 'Teacher'],
            'highlights' => [
                ['Library catalog', 'Books, copies and members managed in a searchable catalog.'],
                ['Issue & return', 'Circulation workflows with clear due and return tracking.'],
                ['Transport routes', 'Routes, vehicles and driver allocation per branch.'],
                ['Rider assignments', 'Students linked to routes and stops for safe daily travel.'],
            ],
        ],
        'communication' => [
            'label' => 'Communication',
            'title' => 'Communication & services',
            'summary' => 'Notices, meetings, events and school service requests — everyone hears about what matters.',
            'icon' => 'bell',
            'module' => 'school_admin',
            'module_label' => 'School Admin workspace',
            'roles' => ['School Admin', 'Principal', 'Teacher', 'Student', 'Parent'],
            'highlights' => [
                ['Notices & announcements', 'Publish updates targeted to classes, staff groups or the whole school.'],
                ['Meetings & events', 'Schedules and participants organized around the school calendar.'],
                ['Service requests', 'Staff and families raise requests; admins track them to closure.'],
                ['Front-office enquiries', 'Appointments, complaints and enquiries handled at the desk.'],
            ],
        ],
    ],
];
