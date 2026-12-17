<?php
/**
 * Student Portal: Fee Details & Simulated Payment
 * Protected by requireStudent(). Simulated payments enter Pending Verification until verified by Admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];

$pageTitle = 'Fee Details & Payment';
$activePage = 'student-fees';
$portalContext = 'student';
$basePath = '../';

$payments = getStudentPayments($pdo, $studentId);
$adjustments = getStudentFeeAdjustments($pdo, $studentId);

$latestReceipt = null;
if (!empty($_SESSION['last_payment_id'])) {
    $latestReceipt = getPaymentById($pdo, (int) $_SESSION['last_payment_id'], $studentId);
    unset($_SESSION['last_payment_id']);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box no-print">
    <div>
        <h1 class="page-title">Fee Details &amp; Simulated Payment</h1>
        <p class="page-subtitle">View your course fee structure, verified paid balance, and submit simulated payments for verification.</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
    </a>
</div>

<!-- Fee KPI Cards -->
<div class="row g-3 mb-4 no-print">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Net Payable Course Fee</div>
            <div class="stat-value" id="feeTotalDisplay"><?= e(formatCurrency($activeStudent['total_fee'])) ?></div>
            <div class="small text-muted mt-1">
                Base: <?= e(formatCurrency($activeStudent['base_course_fee'])) ?>
                <?php if ($activeStudent['fee_waivers'] > 0): ?> &bull; Waiver -<?= e(formatCurrency($activeStudent['fee_waivers'])) ?><?php endif; ?>
                <?php if ($activeStudent['fee_additions'] > 0): ?> &bull; Add +<?= e(formatCurrency($activeStudent['fee_additions'])) ?><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Verified Paid</div>
            <div class="stat-value text-success" id="feePaidDisplay"><?= e(formatCurrency($activeStudent['amount_paid'])) ?></div>
            <div class="small text-muted mt-1" id="feeCountDisplay"><?= (int) $activeStudent['payment_count'] ?> payment record(s)</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Awaiting Verification</div>
            <div class="stat-value text-warning-emphasis" id="feePendingVerifyDisplay"><?= e(formatCurrency($activeStudent['pending_verification_amount'])) ?></div>
            <div class="small text-muted mt-1">Reviewed by Accounts Admin</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Payable Balance</div>
            <div class="stat-value <?= $activeStudent['available_to_pay'] > 0 ? 'text-danger' : 'text-success' ?>" id="feePendingDisplay">
                <?= e(formatCurrency($activeStudent['available_to_pay'])) ?>
            </div>
            <div class="small text-muted mt-1" id="feeBalanceNote">
                Total Pending: <?= e(formatCurrency($activeStudent['pending_fee'])) ?>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Preview Banner -->
<div id="paymentReceiptWrapper" class="<?= $latestReceipt ? '' : 'd-none' ?> mb-4">
    <div class="receipt-sheet shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <img src="../assets/images/jit-logo.svg" alt="JIT Logo" style="width:52px;height:52px;">
                <div>
                    <h2 class="h5 fw-bold mb-0 text-dark"><?= e(INSTITUTION_NAME) ?></h2>
                    <div class="small text-muted"><?= e(INSTITUTION_ADDRESS) ?></div>
                    <div class="small text-muted">Simulated Fee Payment Receipt</div>
                </div>
            </div>
            <div class="text-md-end">
                <span class="receipt-watermark" id="rcptStatusBadge"><?= e($latestReceipt['verification_status'] ?? 'Pending') ?> Verification</span>
                <div class="small text-muted mt-2">Receipt No: <strong class="mono text-dark" id="rcptNumber"><?= e($latestReceipt['receipt_number'] ?? '') ?></strong></div>
                <div class="small text-muted">Transaction ID: <strong class="mono text-dark" id="rcptTxnId"><?= e($latestReceipt['transaction_id'] ?? '') ?></strong></div>
            </div>
        </div>

        <div class="row g-3 my-3">
            <div class="col-md-6">
                <div class="kv-item"><div class="kv-label">Student Name</div><div class="kv-value" id="rcptStudentName"><?= e($latestReceipt['student_name'] ?? $activeStudent['student_name']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Register Number</div><div class="kv-value mono" id="rcptRegisterNo"><?= e($latestReceipt['register_number'] ?? $activeStudent['register_number']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Course</div><div class="kv-value" id="rcptCourse"><?= e($latestReceipt['course'] ?? ($activeStudent['course'] ?? '—')) ?></div></div>
            </div>
            <div class="col-md-6">
                <div class="kv-item"><div class="kv-label">Payment Date</div><div class="kv-value" id="rcptDate"><?= e(isset($latestReceipt['payment_date']) ? formatDateTime($latestReceipt['payment_date']) : '') ?></div></div>
                <div class="kv-item"><div class="kv-label">Payment Method</div><div class="kv-value" id="rcptMethod"><?= e($latestReceipt['payment_method'] ?? '') ?></div></div>
                <div class="kv-item"><div class="kv-label">Verification Status</div><div class="kv-value" id="rcptVerifyText"><?= e($latestReceipt['verification_status'] ?? 'Pending') ?></div></div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered mb-3">
                <thead class="table-light"><tr><th>Fee Description</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    <tr><td>Previous Payable Balance</td><td class="text-end" id="rcptPrevBalance"><?= e(isset($latestReceipt['previous_balance']) ? formatCurrency($latestReceipt['previous_balance']) : '') ?></td></tr>
                    <tr class="table-success"><td class="fw-bold">Amount Paid</td><td class="text-end fw-bold text-success" id="rcptAmountPaid"><?= e(isset($latestReceipt['amount']) ? formatCurrency($latestReceipt['amount']) : '') ?></td></tr>
                    <tr><td class="fw-bold">Remaining Payable Balance</td><td class="text-end fw-bold text-primary" id="rcptRemBalance"><?= e(isset($latestReceipt['remaining_balance']) ? formatCurrency($latestReceipt['remaining_balance']) : '') ?></td></tr>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center no-print">
            <small class="text-muted">Simulated payment; requires Administrator verification to reflect in Verified Paid balance.</small>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="receipt.php?id=<?= (int) ($latestReceipt['payment_id'] ?? 0) ?>" target="_blank" id="rcptOpenDedicatedLink" class="btn btn-outline-secondary btn-sm">Printable View</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 no-print">
    <div class="col-lg-5">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-credit-card-2-front text-primary"></i> Make Simulated Payment</h2>
                <span class="badge bg-info-subtle text-info-emphasis">Simulated</span>
            </div>
            <div class="erp-card-body">
                <div id="paymentFormAlert" class="alert d-none erp-alert mb-3" role="alert"></div>

                <?php if ($activeStudent['available_to_pay'] <= 0): ?>
                    <div class="alert alert-success erp-alert mb-0">
                        <i class="bi bi-patch-check-fill me-2"></i>
                        <?= $activeStudent['pending_fee'] > 0 ? 'Your pending balance is covered by payments currently awaiting Administrator verification.' : 'All course fees are paid and verified!' ?>
                    </div>
                <?php else: ?>
                    <form id="feePaymentForm" action="../actions/student-payment.php" method="POST"
                          data-pending-fee="<?= e((string) $activeStudent['available_to_pay']) ?>" novalidate>
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="payment_amount" class="form-label mb-0">Payment Amount (INR ₹)<span class="required-star">*</span></label>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2 small js-quick-amount" data-ratio="0.5">50%</button>
                                    <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2 small js-quick-amount" data-ratio="1">Full Balance</button>
                                </div>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">₹</span>
                                <input type="number" step="0.01" min="1" max="<?= e((string) $activeStudent['available_to_pay']) ?>"
                                       class="form-control form-control-lg fw-bold" id="payment_amount" name="amount"
                                       placeholder="Max <?= e(number_format((float) $activeStudent['available_to_pay'], 2, '.', '')) ?>" required>
                            </div>
                            <div class="invalid-feedback d-block d-none" id="paymentAmountError"></div>
                        </div>

                        <div class="p-3 rounded-3 border bg-primary-subtle border-primary-subtle mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Payable Balance</span>
                                <span class="fw-semibold" id="calcCurrentPending"><?= e(formatCurrency($activeStudent['available_to_pay'])) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Entered Payment</span>
                                <span class="fw-semibold text-success" id="calcEnteredAmount">₹0.00</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary-emphasis">Remaining Payable</span>
                                <span class="fs-5 fw-bold text-primary" id="calcRemainingBalance"><?= e(formatCurrency($activeStudent['available_to_pay'])) ?></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Payment Method<span class="required-star">*</span></label>
                            <div class="row g-2">
                                <?php
                                $methods = [
                                    ['id' => 'pm_upi',  'val' => 'UPI',         'icon' => 'bi-qr-code-scan'],
                                    ['id' => 'pm_dc',   'val' => 'Debit Card',  'icon' => 'bi-credit-card'],
                                    ['id' => 'pm_cc',   'val' => 'Credit Card', 'icon' => 'bi-credit-card-2-back'],
                                    ['id' => 'pm_nb',   'val' => 'Net Banking', 'icon' => 'bi-bank2'],
                                    ['id' => 'pm_cash', 'val' => 'Cash',        'icon' => 'bi-cash-stack'],
                                ];
                                ?>
                                <?php foreach ($methods as $idx => $m): ?>
                                    <div class="col-4 col-sm method-option">
                                        <input type="radio" name="payment_method" id="<?= e($m['id']) ?>" value="<?= e($m['val']) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                                        <label for="<?= e($m['id']) ?>"><i class="bi <?= e($m['icon']) ?>"></i><span><?= e($m['val']) ?></span></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="payment_remarks" class="form-label">Remarks <span class="text-muted small">(Optional)</span></label>
                            <input type="text" class="form-control" id="payment_remarks" name="remarks" placeholder="e.g., Semester 1 Tuition Fee" maxlength="200">
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" id="paySubmitBtn">
                            <i class="bi bi-shield-check me-1"></i> Submit Simulated Payment
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="erp-card mb-4">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-list-check text-success"></i> Payment History</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0" id="feeHistoryTable">
                    <thead><tr><th>Transaction ID</th><th>Date</th><th>Method</th><th>Amount</th><th>Verification</th><th>Receipt</th></tr></thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr id="noPaymentsRow"><td colspan="6" class="text-center py-4 text-muted">No payments recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td class="mono small fw-semibold"><?= e($p['transaction_id']) ?></td>
                                    <td class="small"><?= e(formatDate($p['payment_date'])) ?></td>
                                    <td class="small"><?= e($p['payment_method']) ?></td>
                                    <td class="fw-semibold text-success"><?= e(formatCurrency($p['amount'])) ?></td>
                                    <td><span class="status-badge <?= statusBadgeClass((string) $p['verification_status']) ?>"><?= e($p['verification_status']) ?></span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary js-view-receipt" data-payment-id="<?= (int) $p['payment_id'] ?>"><i class="bi bi-eye"></i></button>
                                            <a href="receipt.php?id=<?= (int) $p['payment_id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($adjustments)): ?>
            <div class="erp-card">
                <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-sliders text-primary"></i> Administrative Fee Adjustments</h2></div>
                <div class="table-responsive">
                    <table class="table erp-table mb-0">
                        <thead><tr><th>Type</th><th>Amount</th><th>Reason</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($adjustments as $adj): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= e($adj['adjustment_type']) ?></td>
                                    <td class="fw-semibold"><?= e(formatCurrency($adj['amount'])) ?></td>
                                    <td class="small text-muted"><?= e($adj['reason']) ?></td>
                                    <td class="small"><?= e(formatDate($adj['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
