<?php

namespace App\Http\Controllers;

use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    )
    {
    }

    public static function modules(): array
    {
        return [
            'front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms',
            'communication', 'health', 'events', 'certificates', 'id-cards', 'reports', 'help-desk', 'settings',
        ];
    }

    public function index(string $module): View
    {
        $config = $this->moduleConfig($module);

        return $this->render($module, $config['default']);
    }

    public function show(string $module, string $screen): View
    {
        return $this->render($module, $screen);
    }

    private function render(string $module, string $screen): View
    {
        $config = $this->moduleConfig($module);
        abort_unless(isset($config['screens'][$screen]), 404);

        $screenConfig = $config['screens'][$screen];
        return view('operations.index', [
            'school' => $this->workspace->current(),
            'module' => $module,
            'screen' => $screen,
            'moduleConfig' => $config,
            'screenConfig' => $screenConfig,
            'stats' => $this->stats($module),
            'columns' => $this->columns($module),
            'rows' => $this->rows($module),
            'fields' => $this->fields($module, $screen),
            'detailBlocks' => $this->detailBlocks($module, $screen),
            'reportCategories' => $module === 'reports' ? $this->reportCategories() : [],
            'reportFilters' => $module === 'reports' ? $this->reportFilters() : [],
            'settingsSections' => $module === 'settings' ? $this->settingsSections() : [],
            'permissionMatrix' => $module === 'settings' ? $this->permissionMatrix() : [],
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'activeSidebarKey' => $module === 'payroll' ? 'hr' : $module,
        ]);
    }

    private function moduleConfig(string $module): array
    {
        $catalog = [
            'front-office' => [
                'label' => 'Front Office', 'icon' => 'briefcase', 'default' => 'enquiries',
                'screens' => [
                    'enquiries' => self::screen('Enquiries'), 'visitors' => self::screen('Visitors'),
                    'appointments' => self::screen('Appointments'), 'complaints' => self::screen('Complaints'),
                    'correspondence' => self::screen('Correspondence'), 'pickup-authorization' => self::screen('Pickup authorization', 'workflow'),
                ],
            ],
            'hr' => [
                'label' => 'HR', 'icon' => 'users', 'default' => 'employee-list',
                'screens' => [
                    'employee-list' => self::screen('Employee list'), 'create-employee' => self::screen('Create employee', 'form'),
                    'employee-profile' => self::screen('Employee profile', 'detail'), 'departments' => self::screen('Departments'),
                    'designations' => self::screen('Designations'), 'recruitment' => self::screen('Recruitment', 'workflow'),
                    'leave' => self::screen('Leave'), 'offboarding' => self::screen('Offboarding', 'workflow'),
                ],
            ],
            'payroll' => [
                'label' => 'Payroll', 'icon' => 'calculator', 'default' => 'salary-structure',
                'screens' => [
                    'salary-structure' => self::screen('Salary structure'), 'payroll-run' => self::screen('Payroll run', 'workflow'),
                    'deductions' => self::screen('Deductions'), 'approvals' => self::screen('Approvals'),
                    'payslip' => self::screen('Payslip', 'detail'), 'payment-history' => self::screen('Payment history'),
                ],
            ],
            'library' => [
                'label' => 'Library', 'icon' => 'book', 'default' => 'catalogue',
                'screens' => [
                    'catalogue' => self::screen('Book catalogue'), 'add-book' => self::screen('Add book', 'form'),
                    'book-copies' => self::screen('Book copies'), 'issue' => self::screen('Issue', 'form'),
                    'return' => self::screen('Return', 'workflow'), 'reservation' => self::screen('Reservation'),
                    'overdue' => self::screen('Overdue'), 'stock-verification' => self::screen('Stock verification', 'workflow'),
                ],
            ],
            'transport' => [
                'label' => 'Transport', 'icon' => 'branch', 'default' => 'vehicles',
                'screens' => [
                    'vehicles' => self::screen('Vehicle list'), 'drivers' => self::screen('Driver list'),
                    'route-builder' => self::screen('Route builder', 'workflow'), 'stops' => self::screen('Stops'),
                    'allocation' => self::screen('Allocation'), 'authorized-tracking' => self::screen('Authorized tracking', 'detail'),
                    'maintenance' => self::screen('Maintenance'),
                ],
            ],
            'hostel' => [
                'label' => 'Hostel', 'icon' => 'school', 'default' => 'hostels',
                'screens' => [
                    'hostels' => self::screen('Hostel list'), 'room-layout' => self::screen('Room layout', 'detail'),
                    'bed-availability' => self::screen('Bed availability'), 'allocation' => self::screen('Allocation', 'form'),
                    'attendance' => self::screen('Attendance'), 'mess' => self::screen('Mess'), 'complaints' => self::screen('Complaints'),
                ],
            ],
            'inventory' => [
                'label' => 'Inventory', 'icon' => 'store', 'default' => 'items',
                'screens' => [
                    'items' => self::screen('Items'), 'categories' => self::screen('Categories'),
                    'warehouses' => self::screen('Warehouses'), 'stock-movements' => self::screen('Stock movements'),
                    'purchase-orders' => self::screen('Purchase orders'), 'goods-receipts' => self::screen('Goods receipts', 'workflow'),
                    'assets' => self::screen('Assets'),
                ],
            ],
            'lms' => [
                'label' => 'LMS', 'icon' => 'report', 'default' => 'courses',
                'screens' => [
                    'courses' => self::screen('Courses'), 'lessons' => self::screen('Lessons'),
                    'study-materials' => self::screen('Study materials'), 'homework' => self::screen('Homework'),
                    'quizzes' => self::screen('Quizzes'), 'question-bank' => self::screen('Question bank'),
                    'submissions' => self::screen('Submissions'),
                ],
            ],
            'communication' => [
                'label' => 'Communication', 'icon' => 'bell', 'default' => 'announcements',
                'screens' => [
                    'announcements' => self::screen('Announcements'), 'inbox' => self::screen('Inbox'),
                    'compose' => self::screen('Compose', 'form'), 'templates' => self::screen('Templates'),
                    'scheduled-messages' => self::screen('Scheduled messages'), 'delivery-history' => self::screen('Delivery history'),
                ],
            ],
            'health' => [
                'label' => 'Health records', 'icon' => 'report', 'default' => 'student-profile',
                'screens' => [
                    'student-profile' => self::screen('Restricted student health profile', 'detail'),
                    'emergency-contacts' => self::screen('Emergency contacts'), 'incidents' => self::screen('Incident records'),
                ],
            ],
            'events' => [
                'label' => 'Events', 'icon' => 'calendar', 'default' => 'calendar',
                'screens' => [
                    'calendar' => self::screen('Calendar', 'calendar'), 'create-event' => self::screen('Create event', 'form'),
                    'participants' => self::screen('Participants'), 'attendance' => self::screen('Attendance'),
                ],
            ],
            'certificates' => [
                'label' => 'Certificates', 'icon' => 'graduation', 'default' => 'templates',
                'screens' => [
                    'templates' => self::screen('Template builder', 'form'), 'student-selection' => self::screen('Student selection'),
                    'preview' => self::screen('Preview', 'detail'), 'generation' => self::screen('Generation', 'workflow'),
                ],
            ],
            'id-cards' => [
                'label' => 'ID cards', 'icon' => 'student', 'default' => 'templates',
                'screens' => [
                    'templates' => self::screen('Template builder', 'form'), 'bulk-generation' => self::screen('Bulk generation', 'workflow'),
                    'printing' => self::screen('Printing', 'detail'),
                ],
            ],
            'reports' => [
                'label' => 'Reports', 'icon' => 'chart', 'default' => 'categories',
                'screens' => [
                    'categories' => self::screen('Report categories'), 'filters' => self::screen('Filters', 'form'),
                    'student-reports' => self::screen('Student Reports'), 'attendance-reports' => self::screen('Attendance Reports'),
                    'academic-reports' => self::screen('Academic Reports'), 'financial-reports' => self::screen('Financial Reports'),
                    'hr-payroll' => self::screen('HR & Payroll'), 'transport-reports' => self::screen('Transport Reports'),
                    'inventory-reports' => self::screen('Inventory Reports'), 'vendor-reports' => self::screen('Vendor Reports'),
                    'preview' => self::screen('Preview', 'detail'), 'export' => self::screen('PDF and Excel export', 'workflow'),
                ],
            ],
            'help-desk' => [
                'label' => 'Help desk', 'icon' => 'question', 'default' => 'tickets',
                'screens' => [
                    'tickets' => self::screen('Ticket list'), 'create-ticket' => self::screen('Create ticket', 'form'),
                    'replies' => self::screen('Replies', 'detail'), 'attachments' => self::screen('Attachments'),
                    'resolution' => self::screen('Resolution', 'workflow'),
                ],
            ],
            'settings' => [
                'label' => 'Settings', 'icon' => 'settings', 'default' => 'profile',
                'screens' => [
                    'profile' => self::screen('Profile', 'form'), 'branding' => self::screen('Branding', 'form'),
                    'branches' => self::screen('Branch management'), 'academic' => self::screen('Academic settings'),
                    'general' => self::screen('General settings'), 'roles-permissions' => self::screen('Roles & permissions'),
                    'roles' => self::screen('Roles'), 'permissions' => self::screen('Permissions'), 'users' => self::screen('User management'),
                    'payment' => self::screen('Payment settings'), 'notifications' => self::screen('Notification settings'),
                    'documents' => self::screen('Document templates'), 'custom-fields' => self::screen('Custom fields'),
                    'subscription' => self::screen('Subscription'), 'security' => self::screen('Security'),
                    'data-management' => self::screen('Data management'), 'audit-logs' => self::screen('Audit logs'),
                    'integrations' => self::screen('Integrations'),
                ],
            ],
        ];

        abort_unless(isset($catalog[$module]), 404);

        return $catalog[$module];
    }

    private static function screen(string $label, string $kind = 'list'): array
    {
        $actions = [
            'list' => 'Add record', 'form' => 'Save changes', 'detail' => 'Edit record',
            'workflow' => 'Continue workflow', 'calendar' => 'Create event',
        ];

        return [
            'label' => $label,
            'title' => $label,
            'kind' => $kind,
            'action' => $actions[$kind] ?? 'Open',
            'description' => match ($kind) {
                'form' => 'Capture the required information with configurable fields and clear validation states.',
                'detail' => 'Review the record, related activity and permission-aware actions in one place.',
                'workflow' => 'Move records through the configured steps with approvals, audit history and safe actions.',
                'calendar' => 'Plan, publish and coordinate school activities across branches and academic years.',
                default => 'Search, filter, review and manage records with a consistent school operations workflow.',
            },
        ];
    }

    private function stats(string $module): array
    {
        $stats = [
            'front-office' => [['label' => 'Open enquiries', 'value' => '42', 'hint' => '8 follow-ups today'], ['label' => 'Visitors today', 'value' => '28', 'hint' => '6 currently on campus'], ['label' => 'Appointments', 'value' => '14', 'hint' => 'Next at 11:30'], ['label' => 'Open complaints', 'value' => '6', 'hint' => '2 high priority']],
            'hr' => [['label' => 'Employees', 'value' => '86', 'hint' => 'Across 3 branches'], ['label' => 'Departments', 'value' => '12', 'hint' => '2 recently updated'], ['label' => 'Open roles', 'value' => '4', 'hint' => '18 applicants in review'], ['label' => 'Leave requests', 'value' => '8', 'hint' => '3 awaiting approval']],
            'payroll' => [['label' => 'Monthly payroll', 'value' => '₹42.8L', 'hint' => 'October 2026 run'], ['label' => 'Employees', 'value' => '86', 'hint' => '100% mapped to structure'], ['label' => 'Deductions', 'value' => '₹4.2L', 'hint' => 'Tax, benefits and advances'], ['label' => 'Approvals', 'value' => '3', 'hint' => 'Ready for review']],
            'library' => [['label' => 'Catalogue titles', 'value' => '8,420', 'hint' => '96 added this term'], ['label' => 'Issued books', 'value' => '684', 'hint' => 'Across 3 branches'], ['label' => 'Reservations', 'value' => '42', 'hint' => '12 ready for pickup'], ['label' => 'Overdue items', 'value' => '18', 'hint' => '₹4,820 in fines']],
            'transport' => [['label' => 'Vehicles', 'value' => '18', 'hint' => '16 active today'], ['label' => 'Drivers', 'value' => '22', 'hint' => '4 relief drivers'], ['label' => 'Routes', 'value' => '24', 'hint' => '3 need review'], ['label' => 'Allocated students', 'value' => '486', 'hint' => '39% of enrolment']],
            'hostel' => [['label' => 'Hostels', 'value' => '4', 'hint' => '2 boys · 2 girls'], ['label' => 'Beds', 'value' => '312', 'hint' => '126 available'], ['label' => 'Residents', 'value' => '186', 'hint' => '98.2% attendance'], ['label' => 'Open complaints', 'value' => '7', 'hint' => '1 urgent']],
            'inventory' => [['label' => 'Items', 'value' => '2,840', 'hint' => 'Across 4 warehouses'], ['label' => 'Low stock', 'value' => '18', 'hint' => 'Needs reorder'], ['label' => 'Purchase orders', 'value' => '24', 'hint' => '₹8.6L committed'], ['label' => 'Assets', 'value' => '1,120', 'hint' => '98% verified']],
            'lms' => [['label' => 'Published courses', 'value' => '68', 'hint' => '12 updated this month'], ['label' => 'Active learners', 'value' => '1,092', 'hint' => '88% weekly activity'], ['label' => 'Pending homework', 'value' => '124', 'hint' => 'Across 18 classes'], ['label' => 'Quiz attempts', 'value' => '2,840', 'hint' => 'This academic year']],
            'communication' => [['label' => 'Announcements', 'value' => '38', 'hint' => '12 published this month'], ['label' => 'Inbox', 'value' => '24', 'hint' => '8 unread messages'], ['label' => 'Scheduled', 'value' => '9', 'hint' => 'Next at 09:00 tomorrow'], ['label' => 'Delivery rate', 'value' => '98.4%', 'hint' => 'Across all channels']],
            'health' => [['label' => 'Protected profiles', 'value' => '1,240', 'hint' => 'Restricted access'], ['label' => 'Emergency contacts', 'value' => '1,218', 'hint' => '98.2% verified'], ['label' => 'Incidents this term', 'value' => '12', 'hint' => '3 follow-ups open'], ['label' => 'Access reviews', 'value' => '4', 'hint' => 'Due this week']],
            'events' => [['label' => 'Upcoming events', 'value' => '18', 'hint' => 'Next: Sports day'], ['label' => 'Participants', 'value' => '2,184', 'hint' => 'Across all events'], ['label' => 'Attendance captured', 'value' => '86%', 'hint' => 'For completed events'], ['label' => 'Draft events', 'value' => '6', 'hint' => 'Need publishing']],
            'certificates' => [['label' => 'Templates', 'value' => '14', 'hint' => '4 school branded'], ['label' => 'Ready to generate', 'value' => '186', 'hint' => 'Students selected'], ['label' => 'Generated this term', 'value' => '842', 'hint' => '98% downloaded'], ['label' => 'Approvals', 'value' => '3', 'hint' => 'Awaiting review']],
            'id-cards' => [['label' => 'Templates', 'value' => '6', 'hint' => '2 active layouts'], ['label' => 'Cards queued', 'value' => '248', 'hint' => 'New admissions'], ['label' => 'Printed this term', 'value' => '1,032', 'hint' => 'Across 3 branches'], ['label' => 'Reprints', 'value' => '12', 'hint' => 'Awaiting approval']],
            'reports' => [['label' => 'Report categories', 'value' => '12', 'hint' => 'Academic, finance and operations'], ['label' => 'Saved reports', 'value' => '48', 'hint' => '18 shared with leaders'], ['label' => 'Exports this month', 'value' => '184', 'hint' => 'PDF and Excel'], ['label' => 'Scheduled reports', 'value' => '9', 'hint' => 'Next run tomorrow']],
            'help-desk' => [['label' => 'Open tickets', 'value' => '24', 'hint' => '6 high priority'], ['label' => 'First response', 'value' => '2h 18m', 'hint' => 'This month average'], ['label' => 'Resolved this month', 'value' => '86', 'hint' => '94% within SLA'], ['label' => 'Satisfaction', 'value' => '4.8/5', 'hint' => 'From 42 ratings']],
            'settings' => [['label' => 'Active users', 'value' => '124', 'hint' => 'Across 8 roles'], ['label' => 'Roles', 'value' => '8', 'hint' => '3 custom roles'], ['label' => 'Notifications', 'value' => '18', 'hint' => '6 active channels'], ['label' => 'Integrations', 'value' => '7', 'hint' => 'All operational']],
        ];

        return array_map(fn (array $stat, int $index): array => $stat + ['icon' => ['users', 'report', 'check', 'chart'][$index % 4], 'tone' => ['indigo', 'green', 'orange', 'blue'][$index % 4]], $stats[$module] ?? [], array_keys($stats[$module] ?? []));
    }

    private function columns(string $module): array
    {
        return match ($module) {
            'hr' => [['key' => 'name', 'label' => 'Employee'], ['key' => 'detail', 'label' => 'Role / department'], ['key' => 'owner', 'label' => 'Branch'], ['key' => 'updated', 'label' => 'Joined'], ['key' => 'status', 'label' => 'Status']],
            'payroll' => [['key' => 'name', 'label' => 'Payroll record'], ['key' => 'detail', 'label' => 'Employee / period'], ['key' => 'owner', 'label' => 'Amount'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'library' => [['key' => 'name', 'label' => 'Book / request'], ['key' => 'detail', 'label' => 'Author / category'], ['key' => 'owner', 'label' => 'Copies'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'transport' => [['key' => 'name', 'label' => 'Vehicle / route'], ['key' => 'detail', 'label' => 'Driver / stops'], ['key' => 'owner', 'label' => 'Capacity'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'hostel' => [['key' => 'name', 'label' => 'Hostel / room'], ['key' => 'detail', 'label' => 'Warden / floor'], ['key' => 'owner', 'label' => 'Occupancy'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'inventory' => [['key' => 'name', 'label' => 'Item / order'], ['key' => 'detail', 'label' => 'Category / supplier'], ['key' => 'owner', 'label' => 'Quantity / value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'lms' => [['key' => 'name', 'label' => 'Course / content'], ['key' => 'detail', 'label' => 'Teacher / class'], ['key' => 'owner', 'label' => 'Learners'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'communication' => [['key' => 'name', 'label' => 'Message'], ['key' => 'detail', 'label' => 'Audience / channel'], ['key' => 'owner', 'label' => 'Delivered'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'health' => [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Access group'], ['key' => 'owner', 'label' => 'Last reviewed'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Access']],
            'events' => [['key' => 'name', 'label' => 'Event'], ['key' => 'detail', 'label' => 'Date / location'], ['key' => 'owner', 'label' => 'Participants'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'certificates' => [['key' => 'name', 'label' => 'Template / batch'], ['key' => 'detail', 'label' => 'Format / audience'], ['key' => 'owner', 'label' => 'Records'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'id-cards' => [['key' => 'name', 'label' => 'Template / batch'], ['key' => 'detail', 'label' => 'Scope / format'], ['key' => 'owner', 'label' => 'Cards'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'reports' => [['key' => 'name', 'label' => 'Report'], ['key' => 'detail', 'label' => 'Category / owner'], ['key' => 'owner', 'label' => 'Format'], ['key' => 'updated', 'label' => 'Last run'], ['key' => 'status', 'label' => 'Status']],
            'help-desk' => [['key' => 'name', 'label' => 'Ticket'], ['key' => 'detail', 'label' => 'Requester / category'], ['key' => 'owner', 'label' => 'Priority'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            'settings' => [['key' => 'name', 'label' => 'Setting'], ['key' => 'detail', 'label' => 'Scope / owner'], ['key' => 'owner', 'label' => 'Value'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
            default => [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Details'], ['key' => 'owner', 'label' => 'Owner'], ['key' => 'updated', 'label' => 'Updated'], ['key' => 'status', 'label' => 'Status']],
        };
    }

    private function rows(string $module): array
    {
        $sets = [
            'front-office' => [['name' => 'Admissions enquiry · ENQ-024', 'detail' => 'Grade 8 · Website', 'owner' => 'Priya Menon', 'updated' => 'Today · 09:42', 'status' => 'Follow-up due', 'tone' => 'pending'], ['name' => 'Visitor · VIS-118', 'detail' => 'Parent meeting · Main gate', 'owner' => 'Reception desk', 'updated' => 'Today · 09:18', 'status' => 'Checked in', 'tone' => 'approved'], ['name' => 'Appointment · APT-083', 'detail' => 'Principal · Grade 10', 'owner' => 'Arjun Rao', 'updated' => '21 Oct 2026', 'status' => 'Confirmed', 'tone' => 'active'], ['name' => 'Complaint · CMP-017', 'detail' => 'Transport · Route 04', 'owner' => 'School admin', 'updated' => '20 Oct 2026', 'status' => 'Open', 'tone' => 'warning']],
            'hr' => [['name' => 'Alex Silva · EMP-001', 'detail' => 'School administrator · Operations', 'owner' => 'Main branch', 'updated' => '12 Jan 2023', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Maya Chen · EMP-014', 'detail' => 'Senior teacher · Academics', 'owner' => 'North branch', 'updated' => '04 Jun 2021', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Rohan Patel · EMP-028', 'detail' => 'Accountant · Finance', 'owner' => 'Main branch', 'updated' => '18 Aug 2024', 'status' => 'On leave', 'tone' => 'pending'], ['name' => 'Science teacher · JOB-004', 'detail' => 'Recruitment · Grade 8–10', 'owner' => 'All branches', 'updated' => 'Posted 2 days ago', 'status' => 'Open', 'tone' => 'information']],
            'payroll' => [['name' => 'October 2026 payroll', 'detail' => '86 employees · Main branch', 'owner' => '₹42,80,000', 'updated' => '21 Oct 2026', 'status' => 'Awaiting approval', 'tone' => 'pending'], ['name' => 'Alex Silva · EMP-001', 'detail' => 'Monthly salary · October', 'owner' => '₹86,400', 'updated' => '20 Oct 2026', 'status' => 'Approved', 'tone' => 'approved'], ['name' => 'Tax deductions · OCT-26', 'detail' => 'Professional tax · Income tax', 'owner' => '₹4,20,000', 'updated' => '20 Oct 2026', 'status' => 'Verified', 'tone' => 'active'], ['name' => 'PAY-2026-088', 'detail' => 'Bank transfer batch · 86 records', 'owner' => '₹42,80,000', 'updated' => '19 Oct 2026', 'status' => 'Paid', 'tone' => 'approved']],
            'library' => [['name' => 'The Design of Everyday Things · BK-2048', 'detail' => 'Don Norman · Design', 'owner' => '12 copies', 'updated' => '21 Oct 2026', 'status' => 'Available', 'tone' => 'active'], ['name' => 'Physics for Grade 10 · BK-1830', 'detail' => 'R. K. Sharma · Science', 'owner' => '8 copies', 'updated' => '20 Oct 2026', 'status' => 'Issued', 'tone' => 'information'], ['name' => 'Student A · ISS-0412', 'detail' => 'The Hobbit · Grade 10-A', 'owner' => 'Due 28 Oct', 'updated' => '14 Oct 2026', 'status' => 'Issued', 'tone' => 'pending'], ['name' => 'Library stock audit · AUD-06', 'detail' => 'North branch · October', 'owner' => '1,240 titles', 'updated' => '12 Oct 2026', 'status' => 'In progress', 'tone' => 'warning']],
            'transport' => [['name' => 'KA-01-AB-2048 · Bus 04', 'detail' => 'Suresh Kumar · Route 04', 'owner' => '42 seats', 'updated' => 'Today · 08:10', 'status' => 'On route', 'tone' => 'active'], ['name' => 'KA-01-CD-1182 · Bus 07', 'detail' => 'Meena Rao · Route 09', 'owner' => '36 seats', 'updated' => 'Today · 07:54', 'status' => 'On route', 'tone' => 'active'], ['name' => 'Route 12 · East corridor', 'detail' => '8 stops · 2 accessible', 'owner' => '48 students', 'updated' => '20 Oct 2026', 'status' => 'Needs review', 'tone' => 'warning'], ['name' => 'Vehicle maintenance · MNT-083', 'detail' => 'Bus 02 · Service due', 'owner' => 'Metro Fleet', 'updated' => '18 Oct 2026', 'status' => 'Scheduled', 'tone' => 'pending']],
            'hostel' => [['name' => 'Cedar House · Boys', 'detail' => 'Warden: David Lee · Block A', 'owner' => '118 / 160 beds', 'updated' => 'Today · 08:30', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Maple House · Girls', 'detail' => 'Warden: Anika Shah · Block B', 'owner' => '68 / 152 beds', 'updated' => 'Today · 08:30', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Room A-204 · 4 beds', 'detail' => 'Floor 2 · Cedar House', 'owner' => '3 / 4 occupied', 'updated' => '20 Oct 2026', 'status' => '1 bed available', 'tone' => 'information'], ['name' => 'Complaint · HST-017', 'detail' => 'Mess menu · Maple House', 'owner' => 'Assigned to warden', 'updated' => '19 Oct 2026', 'status' => 'Open', 'tone' => 'warning']],
            'inventory' => [['name' => 'A4 notebooks · INV-2048', 'detail' => 'Stationery · EduCore Supplies', 'owner' => '420 units', 'updated' => '21 Oct 2026', 'status' => 'In stock', 'tone' => 'active'], ['name' => 'Science lab kit · INV-1882', 'detail' => 'Lab equipment · Main store', 'owner' => '18 units', 'updated' => '20 Oct 2026', 'status' => 'Low stock', 'tone' => 'warning'], ['name' => 'PO-2026-044', 'detail' => 'Classroom furniture · Metro Furnish', 'owner' => '₹2,84,000', 'updated' => '19 Oct 2026', 'status' => 'Pending approval', 'tone' => 'pending'], ['name' => 'Laptop · AST-0082', 'detail' => 'IT asset · Assigned to teacher', 'owner' => 'Asset value ₹68,000', 'updated' => '18 Oct 2026', 'status' => 'Verified', 'tone' => 'approved']],
            'lms' => [['name' => 'Mathematics · Grade 10', 'detail' => 'Maya Chen · 10-A and 10-B', 'owner' => '84 learners', 'updated' => 'Today · 10:10', 'status' => 'Published', 'tone' => 'active'], ['name' => 'Algebraic expressions · Lesson 08', 'detail' => 'Mathematics · Week 12', 'owner' => '42 views', 'updated' => '20 Oct 2026', 'status' => 'Published', 'tone' => 'approved'], ['name' => 'Homework · Quadratic equations', 'detail' => 'Grade 10 · Due 25 Oct', 'owner' => '64 submissions', 'updated' => '19 Oct 2026', 'status' => 'Open', 'tone' => 'information'], ['name' => 'Quiz · Chemical reactions', 'detail' => 'Science · 10-B', 'owner' => '28 attempts', 'updated' => '18 Oct 2026', 'status' => 'Draft', 'tone' => 'pending']],
            'communication' => [['name' => 'Term 2 parent orientation', 'detail' => 'Parents · Email + SMS', 'owner' => '1,218 delivered', 'updated' => 'Today · 09:00', 'status' => 'Delivered', 'tone' => 'approved'], ['name' => 'Message · Parent of Student C', 'detail' => 'Direct inbox · Reception', 'owner' => 'Alex Silva', 'updated' => 'Today · 08:42', 'status' => 'Unread', 'tone' => 'pending'], ['name' => 'Sports day reminder', 'detail' => 'Students · Push notification', 'owner' => 'Scheduled tomorrow', 'updated' => '20 Oct 2026', 'status' => 'Scheduled', 'tone' => 'information'], ['name' => 'Emergency closure template', 'detail' => 'SMS · School-wide', 'owner' => 'Communication team', 'updated' => '18 Oct 2026', 'status' => 'Active', 'tone' => 'active']],
            'health' => [['name' => 'Student A · HLTH-001', 'detail' => 'Nurse + principal access', 'owner' => '21 Oct 2026', 'updated' => 'Medical review', 'status' => 'Restricted', 'tone' => 'inactive'], ['name' => 'Emergency contacts · Grade 10', 'detail' => 'School nurse access', 'owner' => '98% verified', 'updated' => '20 Oct 2026', 'status' => 'Protected', 'tone' => 'approved'], ['name' => 'Incident · HINC-012', 'detail' => 'Health office · Follow-up required', 'owner' => 'Principal only', 'updated' => '18 Oct 2026', 'status' => 'Open', 'tone' => 'warning'], ['name' => 'Quarterly access review', 'detail' => 'Health records · Audit', 'owner' => 'Compliance team', 'updated' => 'Due 25 Oct', 'status' => 'Pending', 'tone' => 'pending']],
            'events' => [['name' => 'Sports day 2026', 'detail' => '05 Nov · Main ground', 'owner' => '620', 'updated' => 'Today · 09:20', 'status' => 'Published', 'tone' => 'approved'], ['name' => 'Parent orientation', 'detail' => '28 Oct · Auditorium', 'owner' => '480', 'updated' => '20 Oct 2026', 'status' => 'Published', 'tone' => 'active'], ['name' => 'Science exhibition', 'detail' => '12 Nov · North branch', 'owner' => '180', 'updated' => '19 Oct 2026', 'status' => 'Draft', 'tone' => 'pending'], ['name' => 'Teacher development day', 'detail' => '18 Nov · Staff room', 'owner' => '86', 'updated' => '18 Oct 2026', 'status' => 'Needs attendance', 'tone' => 'warning']],
            'certificates' => [['name' => 'Transfer certificate · TC-2026', 'detail' => 'PDF · Student records', 'owner' => '24 students', 'updated' => '21 Oct 2026', 'status' => 'Ready', 'tone' => 'approved'], ['name' => 'Achievement certificate', 'detail' => 'A4 landscape · Activities', 'owner' => '186 students', 'updated' => '20 Oct 2026', 'status' => 'Published', 'tone' => 'active'], ['name' => 'Certificate batch · BAT-083', 'detail' => 'Sports day · Preview', 'owner' => '42 records', 'updated' => '19 Oct 2026', 'status' => 'Awaiting approval', 'tone' => 'pending'], ['name' => 'Bonafide certificate', 'detail' => 'A4 portrait · Admissions', 'owner' => 'School office', 'updated' => '18 Oct 2026', 'status' => 'Draft', 'tone' => 'information']],
            'id-cards' => [['name' => 'Student identity card · 2026', 'detail' => 'PVC · All branches', 'owner' => '1,240 cards', 'updated' => '21 Oct 2026', 'status' => 'Active', 'tone' => 'active'], ['name' => 'Staff identity card · 2026', 'detail' => 'PVC · Staff', 'owner' => '86 cards', 'updated' => '20 Oct 2026', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'New admissions batch', 'detail' => 'Grade 6–10 · Print queue', 'owner' => '248 cards', 'updated' => '19 Oct 2026', 'status' => 'Ready to print', 'tone' => 'information'], ['name' => 'Reprint request · ID-014', 'detail' => 'Lost card · Student D', 'owner' => '1 card', 'updated' => '18 Oct 2026', 'status' => 'Pending approval', 'tone' => 'pending']],
            'reports' => [['name' => 'Student attendance summary', 'detail' => 'Academic · Alex Silva', 'owner' => 'PDF / XLSX', 'updated' => 'Today · 10:20', 'status' => 'Ready', 'tone' => 'approved'], ['name' => 'Fee collection report', 'detail' => 'Financial · Finance team', 'owner' => 'PDF / XLSX', 'updated' => 'Yesterday · 17:40', 'status' => 'Scheduled', 'tone' => 'information'], ['name' => 'Staff utilization', 'detail' => 'Operational · HR team', 'owner' => 'XLSX', 'updated' => '20 Oct 2026', 'status' => 'Ready', 'tone' => 'active'], ['name' => 'Custom report · Branch comparison', 'detail' => 'Saved view · Principal', 'owner' => 'PDF', 'updated' => '18 Oct 2026', 'status' => 'Draft', 'tone' => 'pending']],
            'help-desk' => [['name' => 'TKT-2026-104 · Parent portal access', 'detail' => 'Parent · Authentication', 'owner' => 'High', 'updated' => 'Today · 09:42', 'status' => 'Open', 'tone' => 'warning'], ['name' => 'TKT-2026-103 · Fee receipt correction', 'detail' => 'Accountant · Finance', 'owner' => 'Medium', 'updated' => 'Today · 08:36', 'status' => 'In progress', 'tone' => 'information'], ['name' => 'TKT-2026-102 · Bus route update', 'detail' => 'Transport · Configuration', 'owner' => 'Low', 'updated' => '20 Oct 2026', 'status' => 'Resolved', 'tone' => 'approved'], ['name' => 'TKT-2026-101 · New staff account', 'detail' => 'HR · User access', 'owner' => 'Medium', 'updated' => '18 Oct 2026', 'status' => 'Closed', 'tone' => 'inactive']],
            'settings' => [['name' => 'School profile', 'detail' => 'School-wide · Alex Silva', 'owner' => 'Northbridge Academy', 'updated' => 'Today · 09:10', 'status' => 'Published', 'tone' => 'active'], ['name' => 'Branding settings', 'detail' => 'School-wide · Admin only', 'owner' => 'Primary color + logo', 'updated' => '20 Oct 2026', 'status' => 'Configured', 'tone' => 'approved'], ['name' => 'Teacher role', 'detail' => 'Role · 42 users', 'owner' => 'Academics + LMS', 'updated' => '19 Oct 2026', 'status' => 'Active', 'tone' => 'active'], ['name' => 'SMS integration', 'detail' => 'Messaging · System settings', 'owner' => 'Connected', 'updated' => '18 Oct 2026', 'status' => 'Healthy', 'tone' => 'approved']],
        ];

        return $sets[$module] ?? [];
    }

    private function fields(string $module, string $screen): array
    {
        $fields = [
            ['label' => 'Name or title', 'type' => 'text', 'placeholder' => 'Enter a name'],
            ['label' => 'Owner or audience', 'type' => 'text', 'placeholder' => 'Select or enter an owner'],
            ['label' => 'Effective date', 'type' => 'date', 'placeholder' => 'Select a date'],
            ['label' => 'Status', 'type' => 'select', 'options' => ['Draft', 'Active', 'Pending approval']],
            ['label' => 'Notes', 'type' => 'textarea', 'placeholder' => 'Add supporting context'],
        ];

        if ($module === 'health') {
            $fields[1] = ['label' => 'Authorized access group', 'type' => 'select', 'options' => ['School nurse', 'Principal', 'Health office']];
        }
        if ($module === 'settings') {
            $fields[0] = ['label' => $screen === 'branding' ? 'Brand or school name' : 'Setting name', 'type' => 'text', 'placeholder' => 'Northbridge Academy'];
            $fields[2] = ['label' => 'Last reviewed', 'type' => 'date', 'placeholder' => 'Select a date'];
        }
        if ($module === 'communication') {
            $fields[0] = ['label' => 'Subject', 'type' => 'text', 'placeholder' => 'Message subject'];
            $fields[1] = ['label' => 'Audience', 'type' => 'select', 'options' => ['Parents', 'Students', 'Teachers', 'All branches']];
        }
        if ($module === 'library') {
            $fields[0] = ['label' => 'Book title', 'type' => 'text', 'placeholder' => 'Enter book title'];
            $fields[1] = ['label' => 'Category', 'type' => 'select', 'options' => ['Science', 'Literature', 'Reference', 'Design']];
        }
        if ($module === 'help-desk') {
            $fields[0] = ['label' => 'Ticket subject', 'type' => 'text', 'placeholder' => 'Describe the request'];
            $fields[1] = ['label' => 'Priority', 'type' => 'select', 'options' => ['Low', 'Medium', 'High', 'Urgent']];
        }

        return $fields;
    }

    private function detailBlocks(string $module, string $screen): array
    {
        return match ($module) {
            'health' => [['label' => 'Access level', 'value' => 'Restricted · nurse and principal only'], ['label' => 'Student', 'value' => 'Student A · ADM-001'], ['label' => 'Last medical review', 'value' => '21 Oct 2026'], ['label' => 'Emergency status', 'value' => 'No active emergency']],
            'payroll' => [['label' => 'Employee', 'value' => 'Alex Silva · EMP-001'], ['label' => 'Pay period', 'value' => 'October 2026'], ['label' => 'Gross pay', 'value' => '₹92,000'], ['label' => 'Net pay', 'value' => '₹86,400']],
            'transport' => [['label' => 'Tracking scope', 'value' => 'Authorized school transport users'], ['label' => 'Current vehicle', 'value' => 'Bus 04 · KA-01-AB-2048'], ['label' => 'Route', 'value' => 'Route 04 · 8 stops'], ['label' => 'Last signal', 'value' => 'Today · 08:10']],
            'hostel' => [['label' => 'Layout', 'value' => 'Cedar House · Floor 2'], ['label' => 'Room capacity', 'value' => '4 beds'], ['label' => 'Occupied', 'value' => '3 residents'], ['label' => 'Supervisor', 'value' => 'David Lee']],
            'certificates' => [['label' => 'Template', 'value' => 'Achievement certificate'], ['label' => 'Format', 'value' => 'A4 landscape · PDF'], ['label' => 'Branding', 'value' => 'Northbridge Academy'], ['label' => 'Preview status', 'value' => 'Approved for generation']],
            'id-cards' => [['label' => 'Template', 'value' => 'Student identity card · 2026'], ['label' => 'Format', 'value' => 'PVC · double-sided'], ['label' => 'Print queue', 'value' => '248 cards'], ['label' => 'Approval', 'value' => 'Ready to print']],
            'help-desk' => [['label' => 'Ticket', 'value' => 'TKT-2026-104 · Parent portal access'], ['label' => 'Requester', 'value' => 'Parent of Student C'], ['label' => 'SLA target', 'value' => '4 hours'], ['label' => 'Assigned team', 'value' => 'IT support']],
            'reports' => [['label' => 'Report', 'value' => 'Student attendance summary'], ['label' => 'Filters', 'value' => 'All branches · 01–21 Oct 2026'], ['label' => 'Rows', 'value' => '1,240 students'], ['label' => 'Available formats', 'value' => 'PDF and Excel']],
            default => [['label' => 'Record', 'value' => ucfirst(str_replace('-', ' ', $screen))], ['label' => 'Owner', 'value' => 'School operations team'], ['label' => 'Last updated', 'value' => '21 Oct 2026 · 10:20'], ['label' => 'Audit trail', 'value' => 'Available to permitted users']],
        };
    }

    private function reportCategories(): array
    {
        return [
            ['key' => 'student-reports', 'title' => 'Student Reports', 'description' => 'Profiles, enrolment, promotion and document reports.', 'count' => '18 reports', 'icon' => 'student', 'tone' => 'indigo'],
            ['key' => 'attendance-reports', 'title' => 'Attendance Reports', 'description' => 'Daily, monthly, staff and absence trend reporting.', 'count' => '12 reports', 'icon' => 'check', 'tone' => 'green'],
            ['key' => 'academic-reports', 'title' => 'Academic Reports', 'description' => 'Results, performance, curriculum and progress insights.', 'count' => '16 reports', 'icon' => 'graduation', 'tone' => 'blue'],
            ['key' => 'financial-reports', 'title' => 'Financial Reports', 'description' => 'Fees, collections, expenses, income and reconciliation.', 'count' => '14 reports', 'icon' => 'calculator', 'tone' => 'orange'],
            ['key' => 'hr-payroll', 'title' => 'HR & Payroll', 'description' => 'Employee, leave, salary and statutory summaries.', 'count' => '11 reports', 'icon' => 'users', 'tone' => 'purple'],
            ['key' => 'transport-reports', 'title' => 'Transport Reports', 'description' => 'Routes, allocation, utilization and maintenance reports.', 'count' => '8 reports', 'icon' => 'branch', 'tone' => 'cyan'],
            ['key' => 'inventory-reports', 'title' => 'Inventory Reports', 'description' => 'Stock, purchase, assets and warehouse movement reports.', 'count' => '10 reports', 'icon' => 'store', 'tone' => 'teal'],
            ['key' => 'vendor-reports', 'title' => 'Vendor Reports', 'description' => 'Products, orders, commissions and settlement reports.', 'count' => '9 reports', 'icon' => 'marketplace', 'tone' => 'rose'],
        ];
    }

    private function reportFilters(): array
    {
        return [
            ['key' => 'academic_year', 'label' => 'Academic year', 'options' => ['2026 / 27', '2025 / 26', '2024 / 25']],
            ['key' => 'school', 'label' => 'School', 'options' => ['Northbridge Academy', 'Larevion Primary School']],
            ['key' => 'branch', 'label' => 'Branch', 'options' => ['All branches', 'Main branch', 'North branch', 'South branch']],
            ['key' => 'class', 'label' => 'Class', 'options' => ['All classes', 'Grade 10', 'Grade 9', 'Grade 8']],
            ['key' => 'section', 'label' => 'Section', 'options' => ['All sections', '10-A', '10-B', '9-A']],
        ];
    }

    private function settingsSections(): array
    {
        return [
            ['key' => 'profile', 'title' => 'School profile', 'description' => 'School name, logo, address and contact information.', 'icon' => 'school', 'status' => 'Configured'],
            ['key' => 'branding', 'title' => 'Branding', 'description' => 'Colors, theme, typography, login background and logo.', 'icon' => 'grid', 'status' => 'Configured'],
            ['key' => 'branches', 'title' => 'Branch management', 'description' => 'Branch profiles, contacts and workspace configuration.', 'icon' => 'branch', 'status' => '3 branches'],
            ['key' => 'academic', 'title' => 'Academic settings', 'description' => 'Academic year, grading, promotion and terms.', 'icon' => 'graduation', 'status' => '2026 / 27'],
            ['key' => 'general', 'title' => 'General settings', 'description' => 'Timezone, language, currency and regional preferences.', 'icon' => 'settings', 'status' => 'Asia / Colombo'],
            ['key' => 'roles-permissions', 'title' => 'Roles & permissions', 'description' => 'Permission matrix with tenant, branch, class and record scope.', 'icon' => 'check', 'status' => '8 roles'],
            ['key' => 'users', 'title' => 'User management', 'description' => 'Invite, activate, suspend and review user access.', 'icon' => 'users', 'status' => '124 active'],
            ['key' => 'payment', 'title' => 'Payment settings', 'description' => 'Configure secure payment gateway connections.', 'icon' => 'calculator', 'status' => 'Connected'],
            ['key' => 'notifications', 'title' => 'Notification settings', 'description' => 'Email, SMS, push and WhatsApp delivery channels.', 'icon' => 'bell', 'status' => '6 channels'],
            ['key' => 'documents', 'title' => 'Document templates', 'description' => 'Certificates, invoices, receipts and branded outputs.', 'icon' => 'report', 'status' => '14 templates'],
            ['key' => 'custom-fields', 'title' => 'Custom fields', 'description' => 'Configurable fields for school records and forms.', 'icon' => 'plus', 'status' => '24 fields'],
            ['key' => 'subscription', 'title' => 'Subscription', 'description' => 'Current plan, usage, billing and upgrade options.', 'icon' => 'chart', 'status' => 'Growth plan'],
            ['key' => 'security', 'title' => 'Security', 'description' => 'MFA, sessions, password policies and access reviews.', 'icon' => 'warning', 'status' => 'MFA enabled'],
            ['key' => 'data-management', 'title' => 'Data management', 'description' => 'Authorized imports, exports and backup requests.', 'icon' => 'download', 'status' => 'Healthy'],
            ['key' => 'audit-logs', 'title' => 'Audit logs', 'description' => 'Authorized activity and change history across the tenant.', 'icon' => 'report', 'status' => '1,284 events'],
        ];
    }

    private function permissionMatrix(): array
    {
        return [
            ['module' => 'Students', 'view' => true, 'create' => false, 'edit' => true, 'delete' => false, 'approve' => false],
            ['module' => 'Attendance', 'view' => true, 'create' => false, 'edit' => true, 'delete' => false, 'approve' => false],
            ['module' => 'Examination', 'view' => true, 'create' => false, 'edit' => true, 'delete' => false, 'approve' => false],
            ['module' => 'Fees', 'view' => true, 'create' => false, 'edit' => false, 'delete' => false, 'approve' => false],
            ['module' => 'Employees', 'view' => true, 'create' => false, 'edit' => false, 'delete' => false, 'approve' => false],
            ['module' => 'Reports', 'view' => true, 'create' => false, 'edit' => false, 'delete' => false, 'approve' => false],
        ];
    }
}
