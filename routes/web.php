<?php

/**
 * Route modules are loaded in a stable order so existing URLs and names remain backwards compatible.
 */
require __DIR__.'/web/api.php';
require __DIR__.'/web/public.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/marketplace.php';
require __DIR__.'/web/portals.php';
require __DIR__.'/web/school-admin.php';
require __DIR__.'/web/super-admin.php';
