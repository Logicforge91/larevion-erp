<?php

/**
 * Role portals are loaded independently so each workspace can evolve without
 * changing another role's navigation or authorization boundary.
 */
require __DIR__.'/portals/parent.php';
require __DIR__.'/portals/student.php';
require __DIR__.'/portals/teacher.php';
require __DIR__.'/portals/principal.php';
require __DIR__.'/portals/accountant.php';
require __DIR__.'/portals/hr.php';
require __DIR__.'/portals/platform.php';
require __DIR__.'/portals/school-admin.php';
require __DIR__.'/portals/vendor.php';
