<?php

/**
 * API route modules are loaded separately from browser routes so they receive
 * the API middleware group without browser sessions or CSRF verification.
 */
require __DIR__.'/web/api.php';
