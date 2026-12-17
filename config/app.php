<?php
/**
 * Application Configuration & Session Bootstrap
 * Jyothy Institute of Technology, Bengaluru - Integrated Student Portal
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('INSTITUTION_NAME', 'Jyothy Institute of Technology, Bengaluru');
define('INSTITUTION_SHORT', 'JIT Bengaluru');
define('INSTITUTION_ADDRESS', 'Tataguni, Off Kanakapura Road, Bengaluru - 560082, Karnataka');
define('INSTITUTION_EMAIL', 'admissions@jyothyit.ac.in');
define('INSTITUTION_PHONE', '+91-80-2843-5052');
define('PORTAL_TITLE', 'Integrated College Management & Student Services Portal');
define('ACADEMIC_YEAR', '2026-27');

date_default_timezone_set('Asia/Kolkata');

/**
 * Optional local override file for environment-specific settings.
 */
$localConfigFile = __DIR__ . '/local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}
