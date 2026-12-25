<?php

use App\Support\ApiRouteNameStandardizer;
use Illuminate\Support\Facades\Route;

/**
 * API route modules share the existing middleware and URL contract while keeping
 * learning, platform, and school administration concerns isolated.
 */
require __DIR__.'/api/timetable.php';
require __DIR__.'/api/examinations.php';
require __DIR__.'/api/assignments.php';
require __DIR__.'/api/teachers.php';
require __DIR__.'/api/lms.php';
require __DIR__.'/api/platform.php';
require __DIR__.'/api/marketplace.php';
require __DIR__.'/api/school-admin.php';
require __DIR__.'/api/library.php';
require __DIR__.'/api/transport.php';
require __DIR__.'/api/payroll.php';
require __DIR__.'/api/inventory.php';
require __DIR__.'/api/hostel.php';
require __DIR__.'/api/hr.php';
require __DIR__.'/api/front-office.php';
require __DIR__.'/api/communication.php';
require __DIR__.'/api/events.php';
require __DIR__.'/api/health.php';
require __DIR__.'/api/help-desk.php';
require __DIR__.'/api/approvals.php';
require __DIR__.'/api/notifications.php';
require __DIR__.'/api/background-tasks.php';

ApiRouteNameStandardizer::apply(Route::getRoutes());
