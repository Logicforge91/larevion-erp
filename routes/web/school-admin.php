<?php

/**
 * School administration routes are isolated by operating module.
 */
$schoolAdminRouteFiles = [
    __DIR__.'/school-admin/academics.php',
    __DIR__.'/school-admin/admissions.php',
    __DIR__.'/school-admin/attendance.php',
    __DIR__.'/school-admin/communication.php',
    __DIR__.'/school-admin/documents.php',
    __DIR__.'/school-admin/events.php',
    __DIR__.'/school-admin/examinations.php',
    __DIR__.'/school-admin/finance.php',
    __DIR__.'/school-admin/front-office.php',
    __DIR__.'/school-admin/health.php',
    __DIR__.'/school-admin/help-desk.php',
    __DIR__.'/school-admin/hostel.php',
    __DIR__.'/school-admin/hr.php',
    __DIR__.'/school-admin/inventory.php',
    __DIR__.'/school-admin/library.php',
    __DIR__.'/school-admin/lms.php',
    __DIR__.'/school-admin/reports.php',
    __DIR__.'/school-admin/settings-workflows.php',
    __DIR__.'/school-admin/payroll.php',
    __DIR__.'/school-admin/students.php',
    __DIR__.'/school-admin/timetable.php',
    __DIR__.'/school-admin/transport.php',
    __DIR__.'/import-center.php',
];

foreach ($schoolAdminRouteFiles as $routeFile) {
    require $routeFile;
}
