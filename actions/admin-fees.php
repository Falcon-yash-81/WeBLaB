<?php
/**
 * Administrator Fee Management & Payment Verification Action Handler
 * Protected by requireAdmin().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $admin = requireAdmin($pdo, true);
    $adminId = (int) $admin['admin_id'];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        jsonResponse(false, 'Security token expired.', [], 403);
    }

    $action = sanitizeText($_POST['action'] ?? '');

    // 1. Verify or Reject a simulated payment
    if ($action === 'verify_payment') {
        $paymentId = (int) ($_POST['payment_id'] ?? 0);
        $decision = sanitizeText($_POST['verification_status'] ?? '');
        $adminNote = sanitizeText($_POST['admin_note'] ?? '');

        if ($paymentId <= 0 || !in_array($decision, ['Verified', 'Rejected', 'Pending'], true)) {
            jsonResponse(false, 'Invalid payment verification parameters.', [], 422);
        }

        $pdo->beginTransaction();

        $pStmt = $pdo->prepare('SELECT payment_id, transaction_id, student_id, amount FROM FeePayments WHERE payment_id = ? LIMIT 1 FOR UPDATE');
        $pStmt->execute([$paymentId]);
        $payment = $pStmt->fetch();

        if (!$payment) {
            $pdo->rollBack();
            jsonResponse(false, 'Payment transaction not found.', [], 404);
        }

        $payStatus = $decision === 'Rejected' ? 'Failed' : 'Success';
        $upd = $pdo->prepare('
            UPDATE FeePayments
            SET verification_status = ?, payment_status = ?, verified_by = ?, verified_at = NOW(), admin_note = ?
            WHERE payment_id = ?
        ');
        $upd->execute([
            $decision,
            $payStatus,
            $adminId,
            $adminNote !== '' ? $adminNote : ($decision === 'Verified' ? 'Verified by Accounts Admin' : 'Rejected by Accounts Admin'),
            $paymentId,
        ]);

        $pdo->commit();
        jsonResponse(true, 'Transaction ' . $payment['transaction_id'] . ' updated to ' . $decision . '.');
    }

    // 2. Configure Course Fee Structure
    if ($action === 'update_fee_structure') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $tuitionFee = round((float) ($_POST['tuition_fee'] ?? -1), 2);
        $examFee = round((float) ($_POST['exam_fee'] ?? -1), 2);
        $labFee = round((float) ($_POST['lab_library_fee'] ?? -1), 2);

        if ($courseId <= 0 || $tuitionFee < 0 || $examFee < 0 || $labFee < 0) {
            jsonResponse(false, 'All fee components must be non-negative amounts.', [], 422);
        }

        $totalFee = round($tuitionFee + $examFee + $labFee, 2);
        if ($totalFee <= 0) {
            jsonResponse(false, 'Total course fee must be greater than zero.', [], 422);
        }

        $pdo->beginTransaction();

        $cCheck = $pdo->prepare('SELECT course_name FROM Courses WHERE course_id = ? LIMIT 1');
        $cCheck->execute([$courseId]);
        $courseName = $cCheck->fetchColumn();
        if (!$courseName) {
            $pdo->rollBack();
            jsonResponse(false, 'Course not found.', [], 404);
        }

        $upsert = $pdo->prepare('
            INSERT INTO FeeStructures (course_id, academic_year, tuition_fee, exam_fee, lab_library_fee, total_fee)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                tuition_fee = VALUES(tuition_fee),
                exam_fee = VALUES(exam_fee),
                lab_library_fee = VALUES(lab_library_fee),
                total_fee = VALUES(total_fee)
        ');
        $upsert->execute([$courseId, ACADEMIC_YEAR, $tuitionFee, $examFee, $labFee, $totalFee]);

        $updCourse = $pdo->prepare('UPDATE Courses SET total_fee = ? WHERE course_id = ?');
        $updCourse->execute([$totalFee, $courseId]);

        $pdo->commit();
        jsonResponse(true, "Fee structure for $courseName updated to " . formatCurrency($totalFee) . '.');
    }

    // 3. Record Administrative Fee Adjustment
    if ($action === 'add_adjustment') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $adjType = sanitizeText($_POST['adjustment_type'] ?? '');
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $reason = sanitizeText($_POST['reason'] ?? '');

        $allowedTypes = ['Scholarship / Waiver', 'Additional Fee / Fine', 'Discount'];
        if ($studentId <= 0 || !in_array($adjType, $allowedTypes, true) || $amount <= 0 || strLength($reason) < 5) {
            jsonResponse(false, 'Please provide a valid student, adjustment type, positive amount, and reason (min 5 chars).', [], 422);
        }

        $stuStmt = $pdo->prepare('SELECT student_name FROM Students WHERE student_id = ? LIMIT 1');
        $stuStmt->execute([$studentId]);
        $stuName = $stuStmt->fetchColumn();
        if (!$stuName) {
            jsonResponse(false, 'Student not found.', [], 404);
        }

        $ins = $pdo->prepare('
            INSERT INTO FeeAdjustments (student_id, adjustment_type, amount, reason, created_by)
            VALUES (?, ?, ?, ?, ?)
        ');
        $ins->execute([$studentId, $adjType, $amount, $reason, $adminId]);

        jsonResponse(true, "$adjType of " . formatCurrency($amount) . " recorded for $stuName.");
    }

    jsonResponse(false, 'Unsupported fee management action.', [], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin fee error: ' . $e->getMessage());
    jsonResponse(false, 'Unable to process fee management operation.', [], 500);
}
