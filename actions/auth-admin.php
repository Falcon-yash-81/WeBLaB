<?php
/**
 * Administrator Authentication Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin-login.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Security token expired. Please try again.');
    header('Location: ../admin-login.php');
    exit;
}

$identifier = sanitizeText($_POST['identifier'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    setFlash('error', 'Please enter both Administrator Username / Email and Password.');
    header('Location: ../admin-login.php');
    exit;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare('
        SELECT admin_id, username, full_name, password_hash, is_active
        FROM Admins
        WHERE username = ? OR email = ?
        LIMIT 1
    ');
    $stmt->execute([$identifier, $identifier]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        setFlash('error', 'Invalid Administrator credentials.');
        header('Location: ../admin-login.php');
        exit;
    }

    if ((int) $admin['is_active'] !== 1) {
        setFlash('error', 'This administrator account is disabled.');
        header('Location: ../admin-login.php');
        exit;
    }

    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['auth_role'] = 'admin';
    $_SESSION['admin_id'] = (int) $admin['admin_id'];

    $upd = $pdo->prepare('UPDATE Admins SET last_login = NOW() WHERE admin_id = ?');
    $upd->execute([(int) $admin['admin_id']]);

    setFlash('success', 'Signed in to Administrator ERP Control Center as ' . $admin['full_name'] . '.');
    header('Location: ../admin/dashboard.php');
    exit;
} catch (Throwable $e) {
    error_log('Admin auth error: ' . $e->getMessage());
    setFlash('error', 'Unable to process administrator login.');
    header('Location: ../admin-login.php');
    exit;
}
