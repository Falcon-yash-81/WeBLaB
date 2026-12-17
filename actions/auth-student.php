<?php
/**
 * Student Authentication Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Security token expired. Please try again.');
    header('Location: ../login.php');
    exit;
}

$identifier = sanitizeText($_POST['identifier'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    setFlash('error', 'Please enter both Register Number / Email and Password.');
    header('Location: ../login.php');
    exit;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare('
        SELECT student_id, student_name, register_number, password_hash, is_active
        FROM Students
        WHERE email = ? OR register_number = ?
        LIMIT 1
    ');
    $stmt->execute([$identifier, $identifier]);
    $student = $stmt->fetch();

    if (!$student || !password_verify($password, $student['password_hash'])) {
        setFlash('error', 'Invalid Register Number / Email or Password.');
        header('Location: ../login.php');
        exit;
    }

    if ((int) $student['is_active'] !== 1) {
        setFlash('error', 'Your student account has been deactivated by the Administrator. Please contact the Admissions Office.');
        header('Location: ../login.php');
        exit;
    }

    // Clear any prior session state and regenerate session ID
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['auth_role'] = 'student';
    $_SESSION['student_id'] = (int) $student['student_id'];

    $upd = $pdo->prepare('UPDATE Students SET last_login = NOW() WHERE student_id = ?');
    $upd->execute([(int) $student['student_id']]);

    setFlash('success', 'Welcome back, ' . $student['student_name'] . '!');
    header('Location: ../student/dashboard.php');
    exit;
} catch (Throwable $e) {
    error_log('Student auth error: ' . $e->getMessage());
    setFlash('error', 'Unable to process login. Please verify database connectivity.');
    header('Location: ../login.php');
    exit;
}
