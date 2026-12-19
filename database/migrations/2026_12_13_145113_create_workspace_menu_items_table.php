<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_menu_items', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->string('icon');
            $table->string('route');
            $table->json('params');
            $table->string('portal')->nullable();
            $table->string('section')->nullable();
            $table->string('parent_label')->nullable();
            $table->string('item_key')->nullable();
            $table->foreignId('permission_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('workspace_menu_items')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('role_menu_items', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('workspace_menu_items')->cascadeOnDelete();
            $table->string('placement', 20);
            $table->unsignedInteger('position');
            $table->boolean('is_primary')->default(false);
            $table->primary(['role_id', 'placement', 'menu_item_id']);
        });

        $defaults = [
            'super_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'platform']],
                    ['label' => 'Schools & onboarding', 'icon' => 'school', 'route' => 'super-admin.schools', 'primary' => true],
                    ['label' => 'Onboard a school', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school']],
                    ['label' => 'School approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals']],
                    ['label' => 'Tenants', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'tenants']],
                    ['label' => 'Branches', 'icon' => 'branch', 'route' => 'super-admin.module', 'params' => ['module' => 'branches']],
                    ['label' => 'Plans & pricing', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'plans']],
                    ['label' => 'Subscriptions', 'icon' => 'chart', 'route' => 'super-admin.module', 'params' => ['module' => 'subscriptions']],
                    ['label' => 'Invoices', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'invoices']],
                    ['label' => 'Transactions', 'icon' => 'calculator', 'route' => 'super-admin.module', 'params' => ['module' => 'transactions']],
                    ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'super-admin.module', 'params' => ['module' => 'coupons']],
                    ['label' => 'Users', 'icon' => 'users', 'route' => 'super-admin.module', 'params' => ['module' => 'users']],
                    ['label' => 'Roles & permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => ['module' => 'roles-permissions']],
                    ['label' => 'Support tickets', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets']],
                    ['label' => 'Vendor approvals', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendor-approvals']],
                    ['label' => 'Vendors', 'icon' => 'store', 'route' => 'super-admin.module', 'params' => ['module' => 'vendors']],
                    ['label' => 'Products & orders', 'icon' => 'marketplace', 'route' => 'super-admin.module', 'params' => ['module' => 'products']],
                    ['label' => 'Audit logs', 'icon' => 'report', 'route' => 'super-admin.module', 'params' => ['module' => 'audit-logs']],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'super-admin.module', 'params' => ['module' => 'notifications']],
                    ['label' => 'Platform settings', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => ['module' => 'settings']],
                ],
                'quick_actions' => [
                    ['label' => 'Onboard school', 'icon' => 'plus', 'route' => 'super-admin.module', 'params' => ['module' => 'create-school']],
                    ['label' => 'Review approvals', 'icon' => 'check', 'route' => 'super-admin.module', 'params' => ['module' => 'school-approvals']],
                    ['label' => 'Open support queue', 'icon' => 'question', 'route' => 'super-admin.module', 'params' => ['module' => 'support-tickets']],
                ],
            ],
            'school_owner' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner']],
                    ['label' => 'Approvals queue', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner'], 'primary' => true],
                    ['label' => 'Campuses & branches', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings']],
                    ['label' => 'Operating reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                    ['label' => 'Users & leaders', 'icon' => 'users', 'route' => 'school-admin.users.index'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr']],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll']],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office']],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events']],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel']],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory']],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'Branding & settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings']],
                    ['label' => 'Audit & history', 'icon' => 'report', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
                'quick_actions' => [
                    ['label' => 'Review approvals', 'icon' => 'check', 'route' => 'dashboard', 'params' => ['workspace' => 'school_owner']],
                    ['label' => 'Operating reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
            ],
            'school_admin' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'school_admin']],
                    ['label' => 'Admissions', 'icon' => 'report', 'route' => 'school-admin.admissions.index', 'primary' => true],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index'],
                    ['label' => 'Guardians', 'icon' => 'heart', 'route' => 'school-admin.guardians.index'],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index'],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.index'],
                    ['label' => 'Examinations', 'icon' => 'chart', 'route' => 'school-admin.examinations.index'],
                    ['label' => 'Finance', 'icon' => 'calculator', 'route' => 'school-admin.finance.index'],
                    ['label' => 'Documents & certificates', 'icon' => 'report', 'route' => 'school-admin.documents.index'],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr']],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll']],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel']],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory']],
                    ['label' => 'Learning management', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'lms']],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                    ['label' => 'Help desk', 'icon' => 'question', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'help-desk']],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office']],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'Users & roles', 'icon' => 'users', 'route' => 'school-admin.users.index'],
                    ['label' => 'Settings', 'icon' => 'settings', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'settings']],
                ],
                'quick_actions' => [
                    ['label' => 'Add student', 'icon' => 'plus', 'route' => 'school-admin.students.create'],
                    ['label' => 'New enquiry', 'icon' => 'report', 'route' => 'school-admin.admissions.enquiries.create'],
                    ['label' => 'Mark attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.student'],
                    ['label' => 'New admission', 'icon' => 'plus', 'route' => 'school-admin.admissions.create'],
                ],
            ],
            'principal' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'principal']],
                    ['label' => 'Exams & results', 'icon' => 'chart', 'route' => 'school-admin.examinations.index', 'primary' => true],
                    ['label' => 'Academics', 'icon' => 'graduation', 'route' => 'school-admin.academics.index'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'school-admin.timetable.index'],
                    ['label' => 'Attendance oversight', 'icon' => 'check', 'route' => 'school-admin.attendance.index'],
                    ['label' => 'Students', 'icon' => 'student', 'route' => 'school-admin.students.index'],
                    ['label' => 'Admissions review', 'icon' => 'report', 'route' => 'school-admin.admissions.screen', 'params' => ['screen' => 'approvals']],
                    ['label' => 'Staff requests', 'icon' => 'users', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals']],
                    ['label' => 'Notices', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'HR', 'icon' => 'briefcase', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr']],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office']],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events']],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Hostel', 'icon' => 'school', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hostel']],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory']],
                    ['label' => 'Health', 'icon' => 'heart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'health']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
                'quick_actions' => [
                    ['label' => 'Review results', 'icon' => 'chart', 'route' => 'school-admin.examinations.screen', 'params' => ['screen' => 'publishing']],
                    ['label' => 'Issue notice', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                ],
            ],
            'teacher' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'teacher']],
                    ['label' => 'Attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance'], 'primary' => true],
                    ['label' => 'My classes', 'icon' => 'school', 'route' => 'teacher.screen', 'params' => ['screen' => 'my-classes']],
                    ['label' => 'Student list', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'student-list']],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'timetable']],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework']],
                    ['label' => 'Lesson planning', 'icon' => 'report', 'route' => 'teacher.screen', 'params' => ['screen' => 'lesson-planning']],
                    ['label' => 'Marks entry', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'teacher.screen', 'params' => ['screen' => 'communication']],
                    ['label' => 'Leave', 'icon' => 'calendar', 'route' => 'teacher.screen', 'params' => ['screen' => 'leave']],
                    ['label' => 'Payslips', 'icon' => 'calculator', 'route' => 'teacher.screen', 'params' => ['screen' => 'payslips']],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'teacher.screen', 'params' => ['screen' => 'profile']],
                ],
                'quick_actions' => [
                    ['label' => 'Mark attendance', 'icon' => 'check', 'route' => 'teacher.screen', 'params' => ['screen' => 'attendance']],
                    ['label' => 'Set homework', 'icon' => 'book', 'route' => 'teacher.screen', 'params' => ['screen' => 'homework']],
                    ['label' => 'Enter marks', 'icon' => 'chart', 'route' => 'teacher.screen', 'params' => ['screen' => 'marks-entry']],
                ],
            ],
            'student' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'student']],
                    ['label' => 'Assignments', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'homework'], 'primary' => true],
                    ['label' => 'Submit work', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission']],
                    ['label' => 'My timetable', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'timetable']],
                    ['label' => 'Courses', 'icon' => 'graduation', 'route' => 'student.screen', 'params' => ['screen' => 'courses']],
                    ['label' => 'Study materials', 'icon' => 'report', 'route' => 'student.screen', 'params' => ['screen' => 'study-materials']],
                    ['label' => 'Online examination', 'icon' => 'clock', 'route' => 'student.screen', 'params' => ['screen' => 'online-examination']],
                    ['label' => 'Results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results']],
                    ['label' => 'Library', 'icon' => 'book', 'route' => 'student.screen', 'params' => ['screen' => 'library']],
                    ['label' => 'Calendar', 'icon' => 'calendar', 'route' => 'student.screen', 'params' => ['screen' => 'calendar']],
                    ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'student.screen', 'params' => ['screen' => 'notifications']],
                    ['label' => 'Profile', 'icon' => 'student', 'route' => 'student.screen', 'params' => ['screen' => 'profile']],
                ],
                'quick_actions' => [
                    ['label' => 'Submit assignment', 'icon' => 'upload', 'route' => 'student.screen', 'params' => ['screen' => 'assignment-submission']],
                    ['label' => 'View results', 'icon' => 'chart', 'route' => 'student.screen', 'params' => ['screen' => 'results']],
                ],
            ],
            'parent' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'parent']],
                    ['label' => 'Fees & receipts', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees'], 'primary' => true],
                    ['label' => 'Child overview', 'icon' => 'student', 'route' => 'parent.screen', 'params' => ['screen' => 'child-profile']],
                    ['label' => 'Attendance', 'icon' => 'chart', 'route' => 'parent.screen', 'params' => ['screen' => 'attendance']],
                    ['label' => 'Homework', 'icon' => 'book', 'route' => 'parent.screen', 'params' => ['screen' => 'homework']],
                    ['label' => 'Examination', 'icon' => 'graduation', 'route' => 'parent.screen', 'params' => ['screen' => 'examination']],
                    ['label' => 'Applications', 'icon' => 'report', 'route' => 'parent.screen', 'params' => ['screen' => 'applications']],
                    ['label' => 'Transport', 'icon' => 'branch', 'route' => 'parent.screen', 'params' => ['screen' => 'transport']],
                    ['label' => 'Leave requests', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication']],
                    ['label' => 'Marketplace', 'icon' => 'store', 'route' => 'parent.screen', 'params' => ['screen' => 'marketplace']],
                    ['label' => 'Profile', 'icon' => 'settings', 'route' => 'parent.screen', 'params' => ['screen' => 'profile']],
                ],
                'quick_actions' => [
                    ['label' => 'Pay fees', 'icon' => 'calculator', 'route' => 'parent.screen', 'params' => ['screen' => 'fees']],
                    ['label' => 'Request leave', 'icon' => 'calendar', 'route' => 'parent.screen', 'params' => ['screen' => 'leave']],
                    ['label' => 'Message school', 'icon' => 'bell', 'route' => 'parent.screen', 'params' => ['screen' => 'communication']],
                ],
            ],
            'accountant' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'accountant']],
                    ['label' => 'Charges & invoices', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice'], 'primary' => true],
                    ['label' => 'Fee collection', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection']],
                    ['label' => 'Outstanding dues', 'icon' => 'warning', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'outstanding']],
                    ['label' => 'Receipts', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'receipt']],
                    ['label' => 'Refunds', 'icon' => 'report', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'refunds']],
                    ['label' => 'Income & expenses', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'income']],
                    ['label' => 'Ledger & accounts', 'icon' => 'book', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'accounts']],
                    ['label' => 'Reconciliation', 'icon' => 'check', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reconciliation']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'reports']],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll']],
                    ['label' => 'Inventory', 'icon' => 'store', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'inventory']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                ],
                'quick_actions' => [
                    ['label' => 'Collect payment', 'icon' => 'calculator', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'collection']],
                    ['label' => 'Raise invoice', 'icon' => 'plus', 'route' => 'school-admin.finance.screen', 'params' => ['screen' => 'invoice']],
                ],
            ],
            'hr' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'hr']],
                    ['label' => 'Leave requests', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals'], 'primary' => true],
                    ['label' => 'Employees (HR)', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr']],
                    ['label' => 'Staff attendance', 'icon' => 'check', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'staff']],
                    ['label' => 'Payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll']],
                    ['label' => 'Departments', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'hr']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'Front office', 'icon' => 'phone', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'front-office']],
                    ['label' => 'Events & calendar', 'icon' => 'calendar', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'events']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
                'quick_actions' => [
                    ['label' => 'Review leave', 'icon' => 'calendar', 'route' => 'school-admin.attendance.screen', 'params' => ['screen' => 'leave-approvals']],
                    ['label' => 'Prepare payroll', 'icon' => 'calculator', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'payroll']],
                ],
            ],
            'librarian' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'librarian']],
                    ['label' => 'Issue & return', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library'], 'primary' => true],
                    ['label' => 'Catalogue', 'icon' => 'search', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Members & loans', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
                'quick_actions' => [
                    ['label' => 'Issue a book', 'icon' => 'book', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                    ['label' => 'Return a book', 'icon' => 'check', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'library']],
                ],
            ],
            'transport_manager' => [
                'nav' => [
                    ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'dashboard', 'params' => ['workspace' => 'transport_manager']],
                    ['label' => 'Rider allocation', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport'], 'primary' => true],
                    ['label' => 'Fleet & vehicles', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Routes & stops', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Drivers', 'icon' => 'users', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Communication', 'icon' => 'bell', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'communication']],
                    ['label' => 'Reports', 'icon' => 'chart', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'reports']],
                ],
                'quick_actions' => [
                    ['label' => 'Allocate rider', 'icon' => 'student', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                    ['label' => 'Check routes', 'icon' => 'branch', 'route' => 'school-admin.operations.index', 'params' => ['module' => 'transport']],
                ],
            ],
        ];
        $catalogue = [];
        foreach ($defaults as $slug => $groups) {
            $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', $slug)->value('id')
                ?? DB::table('roles')->insertGetId(['slug' => $slug, 'name' => str($slug)->headline()->toString(), 'is_system' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($groups as $placement => $items) {
                foreach ($items as $position => $item) {
                    $record = ['label' => $item['label'], 'icon' => $item['icon'], 'route' => $item['route'], 'params' => json_encode($item['params'] ?? [], JSON_THROW_ON_ERROR)];
                    $key = serialize($record);
                    $catalogue[$key] ??= DB::table('workspace_menu_items')->insertGetId($record);
                    DB::table('role_menu_items')->insert(['role_id' => $roleId, 'menu_item_id' => $catalogue[$key], 'placement' => $placement, 'position' => $position, 'is_primary' => $item['primary'] ?? false]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_menu_items');
        Schema::dropIfExists('workspace_menu_items');
    }
};
