<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/anycart.lk/';
$_SERVER['SCRIPT_NAME'] = '/anycart.lk/index.php';
$_SERVER['HTTPS'] = 'off';
$t = microtime(true);
require __DIR__ . '/../index.php';
echo "\ncli " . round(microtime(true) - $t, 2) . "\n";
