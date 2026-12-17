<?php
/**
 * Student Portal: Printable Official Fee Receipt
 * Protected by requireStudent() and ownership check.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];

$paymentId = (int) ($_GET['id'] ?? 0);
$payment = $paymentId > 0 ? getPaymentById($pdo, $paymentId, $studentId) : null;

if (!$payment) {
    setFlash('error', 'Requested payment receipt not found or access denied.');
    header('Location: fees.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt <?= e($payment['receipt_number']) ?> | <?= e(INSTITUTION_SHORT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="fees.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Fee Details</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Receipt</button>
    </div>

    <div class="receipt-sheet shadow">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <img src="../assets/images/jit-logo.svg" alt="JIT Crest" style="width:60px;height:60px;">
                <div>
                    <h1 class="h5 fw-bold mb-0"><?= e(INSTITUTION_NAME) ?></h1>
                    <div class="small text-muted"><?= e(INSTITUTION_ADDRESS) ?></div>
                    <div class="small text-muted"><?= e(INSTITUTION_EMAIL) ?> &bull; <?= e(INSTITUTION_PHONE) ?></div>
                </div>
            </div>
            <div class="text-md-end">
                <span class="receipt-watermark"><?= e($payment['verification_status']) ?></span>
                <div class="small text-muted mt-2">Receipt No: <strong class="mono text-dark"><?= e($payment['receipt_number']) ?></strong></div>
                <div class="small text-muted">Transaction ID: <strong class="mono text-dark"><?= e($payment['transaction_id']) ?></strong></div>
            </div>
        </div>

        <h2 class="h6 text-uppercase fw-bold text-center my-3 py-2 bg-light rounded border">
            Simulated Tuition Fee Payment Receipt
        </h2>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <div class="kv-item"><div class="kv-label">Student Name</div><div class="kv-value"><?= e($payment['student_name']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Register Number</div><div class="kv-value mono"><?= e($payment['register_number']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Course</div><div class="kv-value"><?= e($payment['course']) ?></div></div>
            </div>
            <div class="col-sm-6">
                <div class="kv-item"><div class="kv-label">Payment Date</div><div class="kv-value"><?= e(formatDateTime($payment['payment_date'])) ?></div></div>
                <div class="kv-item"><div class="kv-label">Payment Method</div><div class="kv-value"><?= e($payment['payment_method']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Verification Status</div><div class="kv-value"><?= e($payment['verification_status']) ?></div></div>
            </div>
        </div>

        <table class="table table-bordered mb-3">
            <thead class="table-light"><tr><th>Particulars</th><th class="text-end">Amount (INR)</th></tr></thead>
            <tbody>
                <tr><td>Previous Payable Balance</td><td class="text-end"><?= e(formatCurrency($payment['previous_balance'])) ?></td></tr>
                <tr class="table-success"><td class="fw-bold">Amount Paid (<?= e($payment['remarks'] ?: 'Academic Tuition Fee') ?>)</td><td class="text-end fw-bold text-success"><?= e(formatCurrency($payment['amount'])) ?></td></tr>
                <tr><td class="fw-bold">Remaining Payable Balance</td><td class="text-end fw-bold text-primary"><?= e(formatCurrency($payment['remaining_balance'])) ?></td></tr>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-end pt-3 mt-4 border-top small text-muted">
            <div>
                <div>Generated on <?= e(date('d M Y, h:i A')) ?></div>
                <div>Computer-generated simulated receipt; no signature required.</div>
            </div>
            <div class="text-end fw-semibold text-dark">Accounts Office<br><?= e(INSTITUTION_SHORT) ?></div>
        </div>
    </div>
</div>
</body>
</html>
