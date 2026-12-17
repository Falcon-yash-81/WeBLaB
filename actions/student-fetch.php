<?php
/**
 * Student AJAX Record Detail Fetcher
 * Protected by requireStudent(). Strictly scopes all queries to the authenticated student's session ID.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $student = requireStudent($pdo, true, '../');
    $studentId = (int) $student['student_id'];

    $type = sanitizeText($_GET['type'] ?? '');
    $id = (int) ($_GET['id'] ?? 0);

    if ($type === 'admission') {
        $stmt = $pdo->prepare('
            SELECT a.*, s.student_name, s.register_number, s.email, s.mobile, c.course_code, c.total_fee
            FROM Admissions a
            INNER JOIN Students s ON s.student_id = a.student_id
            INNER JOIN Courses c ON c.course_id = a.course_id
            WHERE a.admission_id = ? AND a.student_id = ?
            LIMIT 1
        ');
        $stmt->execute([$id, $studentId]);
        $admission = $stmt->fetch();

        if (!$admission) {
            jsonResponse(false, 'Admission record not found.', [], 404);
        }

        $admission['formatted_dob'] = formatDate($admission['dob']);
        $admission['formatted_date'] = formatDateTime($admission['application_date']);
        $admission['formatted_fee'] = formatCurrency($admission['total_fee']);
        jsonResponse(true, 'Admission summary loaded.', ['admission' => $admission]);
    }

    if ($type === 'payment') {
        $payment = getPaymentById($pdo, $id, $studentId);
        if (!$payment) {
            jsonResponse(false, 'Payment receipt not found or access denied.', [], 404);
        }

        $payment['formatted_date'] = formatDateTime($payment['payment_date']);
        $payment['formatted_amount'] = formatCurrency($payment['amount']);
        $payment['formatted_prev_balance'] = formatCurrency($payment['previous_balance']);
        $payment['formatted_rem_balance'] = formatCurrency($payment['remaining_balance']);
        $payment['institution_name'] = INSTITUTION_NAME;
        $payment['institution_address'] = INSTITUTION_ADDRESS;
        jsonResponse(true, 'Payment receipt loaded.', ['payment' => $payment]);
    }

    if ($type === 'leave') {
        $leave = getLeaveById($pdo, $id, $studentId);
        if (!$leave) {
            jsonResponse(false, 'Leave application not found or access denied.', [], 404);
        }

        $leave['formatted_start'] = formatDate($leave['start_date']);
        $leave['formatted_end'] = formatDate($leave['end_date']);
        $leave['formatted_app_date'] = formatDateTime($leave['application_date']);
        jsonResponse(true, 'Leave details loaded.', ['leave' => $leave]);
    }

    jsonResponse(false, 'Invalid detail request type.', [], 400);
} catch (Throwable $e) {
    error_log('Student fetch error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to fetch record details.', [], 500);
}
