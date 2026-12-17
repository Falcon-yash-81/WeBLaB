<?php
/**
 * Core Helper Functions, RBAC Authorization Middleware, Security & Database Queries
 * Jyothy Institute of Technology, Bengaluru - Role-Based College ERP Portal
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

// ============================================================================
// 1. Escaping, Sanitization & Formatting
// ============================================================================

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeText(?string $value): string
{
    $value = trim((string) ($value ?? ''));
    return preg_replace('/\s+/u', ' ', $value) ?? '';
}

function sanitizeMultiline(?string $value): string
{
    $value = trim((string) ($value ?? ''));
    return preg_replace("/\r\n|\r/", "\n", $value) ?? '';
}

function strLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function formatCurrency(float|int|string $amount): string
{
    $num = (float) $amount;
    $isNegative = $num < 0;
    $num = abs($num);

    $formatted = number_format($num, 2, '.', '');
    [$intPart, $decPart] = explode('.', $formatted);

    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $restUnits = substr($intPart, 0, -3);
        $restUnits = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $restUnits);
        $intPart = $restUnits . ',' . $lastThree;
    }

    return ($isNegative ? '-' : '') . '₹' . $intPart . '.' . $decPart;
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) {
        return '—';
    }
    try {
        return (new DateTime($date))->format($format);
    } catch (Exception) {
        return e($date);
    }
}

function formatDateTime(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    return formatDate($datetime, $format);
}

function statusBadgeClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'approved', 'success', 'verified', 'completed', 'paid', 'active', 'pass', 'results published' => 'badge-success',
        'pending', 'under review', 'partial', 'scheduled', 'ongoing', 'results pending'              => 'badge-warning',
        'rejected', 'failed', 'cancelled', 'inactive', 'fail', 'absent'                              => 'badge-danger',
        default                                                                                       => 'badge-neutral',
    };
}

// ============================================================================
// 2. CSRF, Flash & JSON Response Utilities
// ============================================================================

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}

function isAjaxRequest(): bool
{
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return strtolower($requestedWith) === 'xmlhttprequest'
        || str_contains(strtolower($accept), 'application/json');
}

function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ============================================================================
// 3. Role-Based Access Control (RBAC) & Authentication Middleware
// ============================================================================

function getAuthRole(): ?string
{
    $role = $_SESSION['auth_role'] ?? null;
    return in_array($role, ['admin', 'student'], true) ? $role : null;
}

function getAuthenticatedAdmin(PDO $pdo): ?array
{
    if (getAuthRole() !== 'admin' || empty($_SESSION['admin_id'])) {
        return null;
    }

    $stmt = $pdo->prepare('
        SELECT admin_id, username, full_name, email, role_title, is_active, last_login
        FROM Admins
        WHERE admin_id = ? AND is_active = 1
        LIMIT 1
    ');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    return $admin ?: null;
}

function getAuthenticatedStudent(PDO $pdo): ?array
{
    if (getAuthRole() !== 'student' || empty($_SESSION['student_id'])) {
        return null;
    }

    $student = getStudentFullContext($pdo, (int) $_SESSION['student_id']);
    if (!$student || (int) ($student['is_active'] ?? 0) !== 1) {
        return null;
    }
    return $student;
}

/**
 * Renders a 403 Forbidden HTML response when an authenticated user hits an unauthorized role portal.
 */
function renderForbiddenPage(string $requiredRole, string $basePath = '../'): never
{
    http_response_code(403);
    $currentRole = getAuthRole();
    $backHref = $currentRole === 'admin' ? $basePath . 'admin/dashboard.php'
        : ($currentRole === 'student' ? $basePath . 'student/dashboard.php' : $basePath . 'index.php');
    $backLabel = $currentRole === 'admin' ? 'Return to Admin Dashboard'
        : ($currentRole === 'student' ? 'Return to Student Dashboard' : 'Return to Public Portal');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>403 Access Denied | <?= e(INSTITUTION_SHORT) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
        <div class="card border-0 shadow-lg" style="max-width: 520px; width: 100%;">
            <div class="card-body p-4 p-md-5 text-center">
                <div class="display-4 text-danger mb-3"><i class="bi bi-shield-lock-fill"></i></div>
                <h1 class="h4 fw-bold text-dark mb-2">403 — Access Denied</h1>
                <p class="text-muted mb-4">
                    You do not have permission to access this area.
                    <strong><?= e(ucfirst($requiredRole)) ?></strong> role privileges are required.
                </p>
                <a href="<?= e($backHref) ?>" class="btn btn-primary px-4 fw-semibold">
                    <?= e($backLabel) ?>
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Enforces Administrator authorization on pages and API endpoints.
 */
function requireAdmin(PDO $pdo, bool $isApi = false, string $basePath = '../'): array
{
    $role = getAuthRole();
    if ($role === 'student') {
        if ($isApi || isAjaxRequest()) {
            jsonResponse(false, 'Forbidden: Administrator authorization required. Student accounts cannot access admin routes.', [], 403);
        }
        renderForbiddenPage('administrator', $basePath);
    }

    $admin = getAuthenticatedAdmin($pdo);
    if (!$admin) {
        unset($_SESSION['auth_role'], $_SESSION['admin_id']);
        if ($isApi || isAjaxRequest()) {
            jsonResponse(false, 'Unauthorized: Please sign in as Administrator.', [], 401);
        }
        setFlash('warning', 'Please sign in with your Administrator credentials.');
        header('Location: ' . $basePath . 'admin-login.php');
        exit;
    }

    return $admin;
}

/**
 * Enforces Student authorization on student portal pages and API endpoints.
 */
function requireStudent(PDO $pdo, bool $isApi = false, string $basePath = '../'): array
{
    $role = getAuthRole();
    if ($role === 'admin') {
        if ($isApi || isAjaxRequest()) {
            jsonResponse(false, 'Forbidden: Student session required. Administrator sessions cannot access student-only endpoints.', [], 403);
        }
        renderForbiddenPage('student', $basePath);
    }

    $student = getAuthenticatedStudent($pdo);
    if (!$student) {
        unset($_SESSION['auth_role'], $_SESSION['student_id']);
        if ($isApi || isAjaxRequest()) {
            jsonResponse(false, 'Unauthorized: Please sign in with your Student credentials.', [], 401);
        }
        setFlash('warning', 'Please sign in to access your Student Portal.');
        header('Location: ' . $basePath . 'login.php');
        exit;
    }

    return $student;
}

// ============================================================================
// 4. Unique Reference & Credential Generators
// ============================================================================

function generateApplicationNumber(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "JIT{$year}ADM";

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Admissions WHERE application_number LIKE ?');
    $stmt->execute([$prefix . '%']);
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM Admissions WHERE application_number = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateRegisterNumber(PDO $pdo, string $courseCode): string
{
    $yr = date('y');
    $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $courseCode) ?: 'GEN');
    $prefix = "1JT{$yr}{$code}";

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Students WHERE register_number LIKE ?');
    $stmt->execute([$prefix . '%']);
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM Students WHERE register_number = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateTransactionId(PDO $pdo): string
{
    $datePart = date('Ymd');
    $prefix = "TXNJIT{$datePart}";

    $stmt = $pdo->query('SELECT COUNT(*) FROM FeePayments');
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM FeePayments WHERE transaction_id = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateReceiptNumber(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "RCPJIT{$year}";

    $stmt = $pdo->query('SELECT COUNT(*) FROM FeePayments');
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM FeePayments WHERE receipt_number = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateLeaveReference(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "LVJIT{$year}";

    $stmt = $pdo->query('SELECT COUNT(*) FROM LeaveApplications');
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM LeaveApplications WHERE leave_reference_number = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateExamCode(PDO $pdo, string $courseCode, int $semester): string
{
    $yr = date('y');
    $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $courseCode) ?: 'GEN');
    $prefix = "EXJIT{$yr}{$code}{$semester}";

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Examinations WHERE exam_code LIKE ?');
    $stmt->execute([$prefix . '%']);
    $seq = (int) $stmt->fetchColumn() + 1;

    $checkStmt = $pdo->prepare('SELECT 1 FROM Examinations WHERE exam_code = ? LIMIT 1');
    do {
        $candidate = $prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
        $checkStmt->execute([$candidate]);
        $exists = (bool) $checkStmt->fetchColumn();
        $seq++;
    } while ($exists);

    return $candidate;
}

function generateTemporaryPassword(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#';
    $pwd = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $pwd .= $chars[random_int(0, $max)];
    }
    return $pwd;
}

// ============================================================================
// 5. Master & Student Data Queries (Prepared Statements)
// ============================================================================

function getAllCourses(PDO $pdo): array
{
    $stmt = $pdo->query('
        SELECT c.course_id, c.course_code, c.course_name, c.department, c.duration_years,
               COALESCE(fs.total_fee, c.total_fee) AS total_fee,
               fs.tuition_fee, fs.exam_fee, fs.lab_library_fee, fs.academic_year
        FROM Courses c
        LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = ' . $pdo->quote(ACADEMIC_YEAR) . '
        ORDER BY c.course_name ASC
    ');
    return $stmt->fetchAll();
}

function getCourseById(PDO $pdo, int $courseId): ?array
{
    $stmt = $pdo->prepare('
        SELECT c.course_id, c.course_code, c.course_name, c.department, c.duration_years,
               COALESCE(fs.total_fee, c.total_fee) AS total_fee
        FROM Courses c
        LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = ?
        WHERE c.course_id = ?
        LIMIT 1
    ');
    $stmt->execute([ACADEMIC_YEAR, $courseId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Retrieves full student context (personal, academic, financial, leave, and exam summaries).
 */
function getStudentFullContext(PDO $pdo, int $studentId): ?array
{
    $sql = "
        SELECT
            s.student_id,
            s.register_number,
            s.student_name,
            s.email,
            s.mobile,
            s.course_id AS student_course_id,
            s.semester,
            s.is_active,
            s.last_login,
            s.created_at AS student_created_at,
            sp.profile_id,
            COALESCE(s.course_id, sp.course_id, a.course_id) AS course_id,
            sp.dob,
            sp.gender,
            sp.address,
            COALESCE(c.course_name, sp.course, a.course) AS course,
            sp.qualifying_exam,
            sp.percentage_cgpa,
            sp.score_type,
            sp.study_mode,
            sp.updated_at AS profile_updated_at,
            c.course_code,
            c.department,
            c.duration_years,
            COALESCE(fs.total_fee, c.total_fee, 0) AS base_course_fee,
            a.admission_id,
            a.application_number,
            a.admission_status,
            a.application_date
        FROM Students s
        LEFT JOIN StudentProfiles sp ON sp.student_id = s.student_id
        LEFT JOIN Admissions a ON a.student_id = s.student_id
        LEFT JOIN Courses c ON c.course_id = COALESCE(s.course_id, sp.course_id, a.course_id)
        LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = ?
        WHERE s.student_id = ?
        ORDER BY a.admission_id DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([ACADEMIC_YEAR, $studentId]);
    $student = $stmt->fetch();

    if (!$student) {
        return null;
    }

    // Fee adjustments
    $adjStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN adjustment_type = 'Additional Fee / Fine' THEN amount ELSE 0 END), 0) AS additions,
            COALESCE(SUM(CASE WHEN adjustment_type IN ('Scholarship / Waiver', 'Discount') THEN amount ELSE 0 END), 0) AS waivers
        FROM FeeAdjustments
        WHERE student_id = ?
    ");
    $adjStmt->execute([$studentId]);
    $adj = $adjStmt->fetch();

    $baseFee = (float) ($student['base_course_fee'] ?? 0);
    $additions = (float) ($adj['additions'] ?? 0);
    $waivers = (float) ($adj['waivers'] ?? 0);
    $totalFee = max(0.0, round($baseFee + $additions - $waivers, 2));

    // Fee payments breakdown
    $feeStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN payment_status = 'Success' AND verification_status = 'Verified' THEN amount ELSE 0 END), 0) AS verified_paid,
            COALESCE(SUM(CASE WHEN payment_status = 'Success' AND verification_status = 'Pending' THEN amount ELSE 0 END), 0) AS pending_verification,
            COUNT(*) AS payment_count
        FROM FeePayments
        WHERE student_id = ?
    ");
    $feeStmt->execute([$studentId]);
    $feeRow = $feeStmt->fetch();

    $verifiedPaid = round((float) ($feeRow['verified_paid'] ?? 0), 2);
    $pendingVerification = round((float) ($feeRow['pending_verification'] ?? 0), 2);
    $pendingFee = max(0.0, round($totalFee - $verifiedPaid, 2));
    $availableToPay = max(0.0, round($totalFee - $verifiedPaid - $pendingVerification, 2));
    $paymentProgress = $totalFee > 0 ? min(100, round(($verifiedPaid / $totalFee) * 100, 1)) : 0;

    $student['base_course_fee'] = $baseFee;
    $student['fee_additions'] = $additions;
    $student['fee_waivers'] = $waivers;
    $student['total_fee'] = $totalFee;
    $student['amount_paid'] = $verifiedPaid;
    $student['pending_verification_amount'] = $pendingVerification;
    $student['pending_fee'] = $pendingFee;
    $student['available_to_pay'] = $availableToPay;
    $student['payment_progress'] = $paymentProgress;
    $student['payment_count'] = (int) ($feeRow['payment_count'] ?? 0);

    // Leave summary
    $leaveStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_leaves,
            COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_leaves,
            COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_leaves,
            COALESCE(SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_leaves
        FROM LeaveApplications
        WHERE student_id = ?
    ");
    $leaveStmt->execute([$studentId]);
    $leaveRow = $leaveStmt->fetch();

    $student['total_leaves'] = (int) ($leaveRow['total_leaves'] ?? 0);
    $student['pending_leaves'] = (int) ($leaveRow['pending_leaves'] ?? 0);
    $student['approved_leaves'] = (int) ($leaveRow['approved_leaves'] ?? 0);
    $student['rejected_leaves'] = (int) ($leaveRow['rejected_leaves'] ?? 0);

    // Examination summary (only published results exposed!)
    $courseId = (int) ($student['course_id'] ?? 0);
    $semester = (int) ($student['semester'] ?? 1);
    $examStmt = $pdo->prepare('
        SELECT exam_id, exam_code, exam_title, subject_name, exam_date, status
        FROM Examinations
        WHERE course_id = ? AND semester = ?
        ORDER BY exam_date DESC, exam_id DESC
        LIMIT 1
    ');
    $examStmt->execute([$courseId, $semester]);
    $latestExam = $examStmt->fetch() ?: null;

    $resStmt = $pdo->prepare("
        SELECT er.*, e.exam_code, e.exam_title, e.subject_name, e.max_marks, e.passing_marks
        FROM ExaminationResults er
        INNER JOIN Examinations e ON e.exam_id = er.exam_id
        WHERE er.student_id = ? AND er.is_published = 1 AND e.status = 'Results Published'
        ORDER BY er.published_at DESC, er.result_id DESC
        LIMIT 1
    ");
    $resStmt->execute([$studentId]);
    $latestResult = $resStmt->fetch() ?: null;

    $student['latest_exam'] = $latestExam;
    $student['latest_published_result'] = $latestResult;

    return $student;
}

function getStudentPayments(PDO $pdo, int $studentId, ?int $limit = null): array
{
    $sql = 'SELECT * FROM FeePayments WHERE student_id = ? ORDER BY payment_date DESC, payment_id DESC';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getStudentFeeAdjustments(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare('SELECT * FROM FeeAdjustments WHERE student_id = ? ORDER BY created_at DESC, adjustment_id DESC');
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getPaymentById(PDO $pdo, int $paymentId, int $studentId): ?array
{
    $stmt = $pdo->prepare('
        SELECT fp.*, s.student_name, s.register_number, s.email, s.mobile,
               COALESCE(c.course_name, sp.course, a.course) AS course,
               COALESCE(fs.total_fee, c.total_fee, 0) AS total_fee
        FROM FeePayments fp
        INNER JOIN Students s ON s.student_id = fp.student_id
        LEFT JOIN StudentProfiles sp ON sp.student_id = s.student_id
        LEFT JOIN Admissions a ON a.student_id = s.student_id
        LEFT JOIN Courses c ON c.course_id = COALESCE(s.course_id, sp.course_id, a.course_id)
        LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = ?
        WHERE fp.payment_id = ? AND fp.student_id = ?
        LIMIT 1
    ');
    $stmt->execute([ACADEMIC_YEAR, $paymentId, $studentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getStudentLeaves(PDO $pdo, int $studentId, ?int $limit = null): array
{
    $sql = 'SELECT * FROM LeaveApplications WHERE student_id = ? ORDER BY application_date DESC, leave_id DESC';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getLeaveById(PDO $pdo, int $leaveId, int $studentId): ?array
{
    $stmt = $pdo->prepare('
        SELECT la.*, s.student_name, s.register_number, COALESCE(c.course_name, sp.course, a.course) AS course
        FROM LeaveApplications la
        INNER JOIN Students s ON s.student_id = la.student_id
        LEFT JOIN StudentProfiles sp ON sp.student_id = s.student_id
        LEFT JOIN Admissions a ON a.student_id = s.student_id
        LEFT JOIN Courses c ON c.course_id = COALESCE(s.course_id, sp.course_id, a.course_id)
        WHERE la.leave_id = ? AND la.student_id = ?
        LIMIT 1
    ');
    $stmt->execute([$leaveId, $studentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getStudentExaminations(PDO $pdo, int $courseId, int $semester): array
{
    $stmt = $pdo->prepare('
        SELECT e.*, c.course_name, c.course_code
        FROM Examinations e
        INNER JOIN Courses c ON c.course_id = e.course_id
        WHERE e.course_id = ? AND e.semester = ?
        ORDER BY e.exam_date ASC, e.exam_id DESC
    ');
    $stmt->execute([$courseId, $semester]);
    return $stmt->fetchAll();
}

/**
 * Retrieves ONLY published results for the authenticated student.
 */
function getStudentPublishedResults(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare("
        SELECT er.*, e.exam_code, e.exam_title, e.subject_name, e.semester, e.exam_date,
               e.max_marks, e.passing_marks, c.course_name, c.course_code
        FROM ExaminationResults er
        INNER JOIN Examinations e ON e.exam_id = er.exam_id
        INNER JOIN Courses c ON c.course_id = e.course_id
        WHERE er.student_id = ? AND er.is_published = 1 AND e.status = 'Results Published'
        ORDER BY e.semester DESC, e.exam_date DESC
    ");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function computeGrade(float $marks, int $maxMarks, int $passingMarks, string $status): string
{
    if ($status === 'Absent') {
        return 'AB';
    }
    if ($marks < $passingMarks || $status === 'Fail') {
        return 'F';
    }
    $pct = $maxMarks > 0 ? ($marks / $maxMarks) * 100 : 0;
    return match (true) {
        $pct >= 90 => 'O',
        $pct >= 80 => 'A+',
        $pct >= 70 => 'A',
        $pct >= 60 => 'B+',
        $pct >= 50 => 'B',
        default    => 'C',
    };
}
