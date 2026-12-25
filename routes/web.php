<?php

/**
 * Web route modules are loaded in a stable order so existing URLs and names remain backwards compatible.
 *
 * Keep the broad workspace dispatchers after their concrete modules. This makes
 * the route table easier to audit and prevents a fallback route from taking a
 * request that belongs to a concrete endpoint.
 */
$webRouteFiles = [
    // Public website and account access.
    __DIR__.'/web/public.php',
    __DIR__.'/web/auth.php',

    // Authenticated workspaces and commerce.
    __DIR__.'/web/dashboard.php',
    __DIR__.'/web/lms.php',
    __DIR__.'/web/marketplace.php',
    __DIR__.'/web/approvals.php',
    __DIR__.'/web/portals/vendor.php',

    // Concrete school and platform administration routes.
    __DIR__.'/web/school-admin.php',
    __DIR__.'/web/super-admin.php',

    // Generic workspace fallback; this must remain last.
    __DIR__.'/web/school-admin/operations.php',
];

foreach ($webRouteFiles as $routeFile) {
    require $routeFile;
}
