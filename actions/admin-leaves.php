<?php
/**
 * Administrator Leave Management Handler
 * Protected by requireAdmin(). Allows reviewing, approving, and rejecting student leaves with remarks.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $admin = requireAdmin($pdo, true);
    $adminId = (int) $admin['admin_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = sanitizeText($_GET['action'] ?? '');
        if ($action === 'details') {
            $leaveId = (int) ($_GET['leave_id'] ?? 0);
            $stmt = $pdo->prepare('
                SELECT la.*, s.student_name, s.register_number, s.email, s.mobile,
                       c.course_name, adm.full_name AS reviewer_name
                FROM LeaveApplications la
                INNER JOIN Students s ON s.student_id = la.student_id
                LEFT JOIN Courses c ON c.course_id = s.course_id
                LEFT JOIN Admins adm ON adm.admin_id = la.reviewed_by
                WHERE la.leave_id = ?
                LIMIT 1
            ');
            $stmt->execute([$leaveId]);
            $row = $stmt->fetch();
            if (!$row) {
                jsonResponse(false, 'Leave application not found.', [], 404);
            }
            $row['formatted_start'] = formatDate($row['start_date']);
            $row['formatted_end'] = formatDate($row['end_date']);
            $row['formatted_app_date'] = formatDateTime($row['application_date']);
            $row['formatted_reviewed_at'] = formatDateTime($row['reviewed_at']);
            jsonResponse(true, 'Leave application details loaded.', ['leave' => $row]);
        }
        jsonResponse(false, 'Invalid request.', [], 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        jsonResponse(false, 'Security token expired.', [], 403);
    }

    $leaveId = (int) ($_POST['leave_id'] ?? 0);
    $decision = sanitizeText($_POST['status'] ?? '');
    $remarks = sanitizeMultiline($_POST['admin_remarks'] ?? '');

    if ($leaveId <= 0 || !in_array($decision, ['Approved', 'Rejected', 'Pending'], true)) {
        jsonResponse(false, 'Invalid leave decision parameters.', [], 422);
    }

    $check = $pdo->prepare('SELECT leave_reference_number FROM LeaveApplications WHERE leave_id = ? LIMIT 1');
    $check->execute([$leaveId]);
    $refNo = $check->fetchColumn();
    if (!$refNo) {
        jsonResponse(false, 'Leave application not found.', [], 404);
    }

    $upd = $pdo->prepare('
        UPDATE LeaveApplications
        SET status = ?, admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE leave_id = ?
    ');
    $upd->execute([
        $decision,
        $remarks !== '' ? $remarks : ($decision === 'Approved' ? 'Leave approved by Administration.' : 'Leave request rejected.'),
        $adminId,
        $leaveId,
    ]);

    jsonResponse(true, "Leave application $refNo marked as $decision.");
} catch (Throwable $e) {
    error_log('Admin leave error: ' . $e->getMessage());
    jsonResponse(false, 'Unable to update leave application.', [], 500);
}
