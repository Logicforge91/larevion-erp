<?php

use App\Support\ApiRouteNameStandardizer;
use Illuminate\Support\Facades\Route;

/**
 * API route modules share the existing middleware and URL contract while keeping
 * learning, platform, and school administration concerns isolated.
 */
$apiRouteFiles = [
    // Core learning and teaching APIs.
    __DIR__.'/api/assignments.php',
    __DIR__.'/api/examinations.php',
    __DIR__.'/api/lms.php',
    __DIR__.'/api/teachers.php',
    __DIR__.'/api/timetable.php',

    // Platform and commerce APIs.
    __DIR__.'/api/marketplace.php',
    __DIR__.'/api/platform.php',

    // School administration APIs.
    __DIR__.'/api/school-admin.php',
    __DIR__.'/api/approvals.php',
    __DIR__.'/api/communication.php',
    __DIR__.'/api/events.php',
    __DIR__.'/api/front-office.php',
    __DIR__.'/api/health.php',
    __DIR__.'/api/help-desk.php',
    __DIR__.'/api/hostel.php',
    __DIR__.'/api/hr.php',
    __DIR__.'/api/inventory.php',
    __DIR__.'/api/library.php',
    __DIR__.'/api/payroll.php',
    __DIR__.'/api/transport.php',

    // Cross-cutting asynchronous and notification APIs.
    __DIR__.'/api/background-tasks.php',
    __DIR__.'/api/notifications.php',
];

foreach ($apiRouteFiles as $routeFile) {
    require $routeFile;
}

ApiRouteNameStandardizer::apply(Route::getRoutes());
