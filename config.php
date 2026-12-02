<?php

declare(strict_types=1);

session_start();

// Session timeout (30 min) — Word §3.13 security
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity'] > 1800)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

define('APP_NAME', 'Dental Clinic Management');
define('APP_URL', 'http://localhost/dentist');

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'dentist');
define('DB_USER', 'root');
define('DB_PASS', '');

if (!function_exists('app_asset')) {
    function app_asset(string $path): string
    {
        return APP_URL . '/assets/' . ltrim($path, '/');
    }
}
