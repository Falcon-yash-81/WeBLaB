<?php
/**
 * Student Simulated Fee Payment Handler
 * Protected by requireStudent(). Records simulated payments with verification_status = 'Pending'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/fees.php');
    exit;
}

$isAjax = isAjaxRequest();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) {
        jsonResponse(false, 'Security token expired. Please reload the page.', [], 403);
    }
    setFlash('error', 'Security token expired.');
    header('Location: ../student/fees.php');
    exit;
}

try {
    $pdo = getDBConnection();
    $student = requireStudent($pdo, $isAjax, '../');
    $studentId = (int) $student['student_id'];

    $amountRaw = $_POST['amount'] ?? '';
    $method = sanitizeText($_POST['payment_method'] ?? '');
    $remarks = sanitizeText($_POST['remarks'] ?? '');

    $allowedMethods = ['UPI', 'Debit Card', 'Credit Card', 'Net Banking', 'Cash'];
    if (!in_array($method, $allowedMethods, true)) {
        $msg = 'Please select a valid simulated payment method.';
        if ($isAjax) jsonResponse(false, $msg, [], 422);
        setFlash('error', $msg);
        header('Location: ../student/fees.php');
        exit;
    }

    if (!is_numeric($amountRaw) || (float) $amountRaw <= 0) {
        $msg = 'Payment amount must be greater than zero.';
        if ($isAjax) jsonResponse(false, $msg, [], 422);
        setFlash('error', $msg);
        header('Location: ../student/fees.php');
        exit;
    }

    $amount = round((float) $amountRaw, 2);

    $pdo->beginTransaction();

    // Lock the authenticated student's row
    $lockStmt = $pdo->prepare('SELECT student_id FROM Students WHERE student_id = ? LIMIT 1 FOR UPDATE');
    $lockStmt->execute([$studentId]);
    $lockStmt->fetch();

    $ctx = getStudentFullContext($pdo, $studentId);
    $availableToPay = (float) ($ctx['available_to_pay'] ?? 0);
    $currentPendingFee = (float) ($ctx['pending_fee'] ?? 0);

    if ($availableToPay <= 0) {
        $pdo->rollBack();
        $msg = $currentPendingFee > 0
            ? 'Your remaining balance is already covered by payments awaiting Administrator verification.'
            : 'Your course fee is already fully paid.';
        if ($isAjax) jsonResponse(false, $msg, [], 422);
        setFlash('warning', $msg);
        header('Location: ../student/fees.php');
        exit;
    }

    if ($amount > $availableToPay + 0.001) {
        $pdo->rollBack();
        $msg = 'Payment amount (' . formatCurrency($amount) . ') cannot exceed the payable balance (' . formatCurrency($availableToPay) . ').';
        if ($isAjax) jsonResponse(false, $msg, [], 422);
        setFlash('error', $msg);
        header('Location: ../student/fees.php');
        exit;
    }

    $remainingAfter = round(max(0.0, $availableToPay - $amount), 2);
    $transactionId = generateTransactionId($pdo);
    $receiptNumber = generateReceiptNumber($pdo);

    $insertStmt = $pdo->prepare("
        INSERT INTO FeePayments (
            student_id, transaction_id, receipt_number, amount,
            previous_balance, remaining_balance, payment_method, payment_status, verification_status, remarks
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Success', 'Pending', ?)
    ");
    $insertStmt->execute([
        $studentId,
        $transactionId,
        $receiptNumber,
        $amount,
        $availableToPay,
        $remainingAfter,
        $method,
        $remarks !== '' ? $remarks : 'Academic Tuition Fee Payment',
    ]);
    $paymentId = (int) $pdo->lastInsertId();

    $pdo->commit();

    $_SESSION['last_payment_id'] = $paymentId;
    $receipt = getPaymentById($pdo, $paymentId, $studentId);
    $updatedContext = getStudentFullContext($pdo, $studentId);

    if ($isAjax) {
        $receipt['formatted_date'] = formatDateTime($receipt['payment_date']);
        $receipt['formatted_short_date'] = formatDate($receipt['payment_date']);
        $receipt['formatted_amount'] = formatCurrency($receipt['amount']);
        $receipt['formatted_prev_balance'] = formatCurrency($receipt['previous_balance']);
        $receipt['formatted_rem_balance'] = formatCurrency($receipt['remaining_balance']);

        jsonResponse(true, 'Simulated payment recorded! Awaiting Administrator verification. Receipt: ' . $receiptNumber, [
            'receipt' => $receipt,
            'summary' => [
                'total_fee'                  => $updatedContext['total_fee'],
                'amount_paid'                => $updatedContext['amount_paid'],
                'pending_verification'       => $updatedContext['pending_verification_amount'],
                'pending_fee'                => $updatedContext['pending_fee'],
                'available_to_pay'           => $updatedContext['available_to_pay'],
                'payment_count'              => $updatedContext['payment_count'],
                'formatted_total_fee'        => formatCurrency($updatedContext['total_fee']),
                'formatted_amount_paid'      => formatCurrency($updatedContext['amount_paid']),
                'formatted_pending_verify'   => formatCurrency($updatedContext['pending_verification_amount']),
                'formatted_pending_fee'      => formatCurrency($updatedContext['pending_fee']),
                'formatted_available_to_pay' => formatCurrency($updatedContext['available_to_pay']),
            ],
        ]);
    }

    setFlash('success', 'Payment of ' . formatCurrency($amount) . ' submitted for verification! Transaction ID: ' . $transactionId);
    header('Location: ../student/fees.php');
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student payment error: ' . $e->getMessage());
    $msg = 'Unable to process simulated payment.';
    if ($isAjax) jsonResponse(false, $msg, [], 500);
    setFlash('error', $msg);
    header('Location: ../student/fees.php');
    exit;
}
