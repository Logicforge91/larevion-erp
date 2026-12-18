<?php

/**
 * Web route modules are loaded in a stable order so existing URLs and names remain backwards compatible.
 */
require __DIR__.'/web/public.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/dashboard.php';
require __DIR__.'/web/marketplace.php';
require __DIR__.'/web/approvals.php';
require __DIR__.'/web/portals/vendor.php';

require __DIR__.'/web/school-admin.php';
require __DIR__.'/web/super-admin.php';
