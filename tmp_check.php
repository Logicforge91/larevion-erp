<?php

$e = null;
$s = null;
$r = @fsockopen('127.0.0.1', 3306, $e, $s, 2);
var_dump($r ? 'mysql-up' : 'mysql-down');
