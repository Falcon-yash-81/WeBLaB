<?php
/**
 * Secure Session Logout Handler
 * Completely invalidates the PHP session and cookie.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$wasAdmin = (getAuthRole() === 'admin');

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// Re-start clean anonymous session solely to deliver a logout confirmation flash
session_start();
session_regenerate_id(true);
setFlash('info', 'You have been securely logged out.');

header('Location: ' . ($wasAdmin ? 'admin-login.php' : 'login.php'));
exit;
