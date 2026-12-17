<?php
/**
 * Administrator Module C: Fee Management & Payment Verification
 * Configure course fee structures, verify/reject student payments, inspect balances, and record adjustments.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Fee Management & Payment Verification';
$activePage = 'admin-fees';
$portalContext = 'admin';
$basePath = '../';

$verifyFilter = sanitizeText($_GET['verification'] ?? '');
$paySql = '
    SELECT fp.*, s.student_name, s.register_number, c.course_code, adm.full_name AS verifier_name
    FROM FeePayments fp
    INNER JOIN Students s ON s.student_id = fp.student_id
    LEFT JOIN Courses c ON c.course_id = s.course_id
    LEFT JOIN Admins adm ON adm.admin_id = fp.verified_by
';
$payParams = [];
if (in_array($verifyFilter, ['Pending', 'Verified', 'Rejected'], true)) {
    $paySql .= ' WHERE fp.verification_status = ?';
    $payParams[] = $verifyFilter;
}
$paySql .= ' ORDER BY CASE WHEN fp.verification_status = "Pending" THEN 0 ELSE 1 END, fp.payment_date DESC';
$pStmt = $pdo->prepare($paySql);
$pStmt->execute($payParams);
$payments = $pStmt->fetchAll();

// Course Fee Structures
$structures = $pdo->query('
    SELECT c.course_id, c.course_code, c.course_name,
           COALESCE(fs.tuition_fee, ROUND(c.total_fee * 0.80, 2)) AS tuition_fee,
           COALESCE(fs.exam_fee, ROUND(c.total_fee * 0.08, 2)) AS exam_fee,
           COALESCE(fs.lab_library_fee, c.total_fee - ROUND(c.total_fee * 0.80, 2) - ROUND(c.total_fee * 0.08, 2)) AS lab_library_fee,
           COALESCE(fs.total_fee, c.total_fee) AS total_fee
    FROM Courses c
    LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = ' . $pdo->quote(ACADEMIC_YEAR) . '
    ORDER BY c.course_name ASC
')->fetchAll();

// Student Fee Ledgers
$ledgers = $pdo->query("
    SELECT s.student_id, s.register_number, s.student_name, c.course_code, c.course_name,
           COALESCE(fs.total_fee, c.total_fee, 0) AS base_fee,
           COALESCE((SELECT SUM(CASE WHEN adjustment_type = 'Additional Fee / Fine' THEN amount ELSE -amount END) FROM FeeAdjustments fa WHERE fa.student_id = s.student_id), 0) AS adj_net,
           COALESCE((SELECT SUM(amount) FROM FeePayments fp WHERE fp.student_id = s.student_id AND fp.payment_status = 'Success' AND fp.verification_status = 'Verified'), 0) AS verified_paid,
           COALESCE((SELECT SUM(amount) FROM FeePayments fp WHERE fp.student_id = s.student_id AND fp.payment_status = 'Success' AND fp.verification_status = 'Pending'), 0) AS pending_verify
    FROM Students s
    LEFT JOIN Courses c ON c.course_id = s.course_id
    LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = " . $pdo->quote(ACADEMIC_YEAR) . "
    ORDER BY s.student_name ASC
")->fetchAll();

$adjustments = $pdo->query('
    SELECT fa.*, s.student_name, s.register_number, a.full_name AS admin_name
    FROM FeeAdjustments fa
    INNER JOIN Students s ON s.student_id = fa.student_id
    LEFT JOIN Admins a ON a.admin_id = fa.created_by
    ORDER BY fa.created_at DESC
    LIMIT 15
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Fee Management &amp; Payment Verification</h1>
        <p class="page-subtitle">Verify simulated student payments, configure course fee structures, and record administrative adjustments.</p>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs erp-tabs mb-4" id="adminFeeTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabVerifyPayments" type="button">Payment Verification</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCourseFees" type="button">Course Fee Structures</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabStudentLedger" type="button">Student Fee Ledger &amp; Adjustments</button></li>
</ul>

<div class="tab-content">
    <!-- Tab 1: Payment Verification -->
    <div class="tab-pane fade show active" id="tabVerifyPayments">
        <div class="erp-card">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-check2-circle text-success"></i> Simulated Payment Verification Queue</h2>
                <form method="GET" class="d-flex gap-2">
                    <select name="verification" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Verifications</option>
                        <?php foreach (['Pending', 'Verified', 'Rejected'] as $v): ?>
                            <option value="<?= e($v) ?>" <?= $verifyFilter === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead>
                        <tr>
                            <th>Transaction / Receipt</th>
                            <th>Student</th>
                            <th>Amount &amp; Method</th>
                            <th>Date</th>
                            <th>Verification</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No payment records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td>
                                        <div class="mono small fw-semibold"><?= e($p['transaction_id']) ?></div>
                                        <div class="mono text-muted" style="font-size:0.75rem;"><?= e($p['receipt_number']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($p['student_name']) ?></div>
                                        <div class="mono text-muted" style="font-size:0.75rem;"><?= e($p['register_number']) ?> &bull; <?= e($p['course_code'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-success"><?= e(formatCurrency($p['amount'])) ?></div>
                                        <div class="small text-muted"><?= e($p['payment_method']) ?></div>
                                    </td>
                                    <td class="small"><?= e(formatDateTime($p['payment_date'])) ?></td>
                                    <td>
                                        <span class="status-badge <?= statusBadgeClass((string) $p['verification_status']) ?>">
                                            <?= e($p['verification_status']) ?>
                                        </span>
                                        <?php if (!empty($p['admin_note'])): ?>
                                            <div class="small text-muted mt-1"><?= e($p['admin_note']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <?php if ($p['verification_status'] !== 'Verified'): ?>
                                                <button type="button" class="btn btn-sm btn-success js-admin-verify-payment"
                                                        data-payment-id="<?= (int) $p['payment_id'] ?>"
                                                        data-txn="<?= e($p['transaction_id']) ?>"
                                                        data-status="Verified">
                                                    Verify
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($p['verification_status'] !== 'Rejected'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-admin-verify-payment"
                                                        data-payment-id="<?= (int) $p['payment_id'] ?>"
                                                        data-txn="<?= e($p['transaction_id']) ?>"
                                                        data-status="Rejected">
                                                    Reject
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab 2: Course Fee Structures -->
    <div class="tab-pane fade" id="tabCourseFees">
        <div class="row g-3">
            <?php foreach ($structures as $st): ?>
                <div class="col-lg-6">
                    <div class="erp-card">
                        <div class="erp-card-header">
                            <h3 class="erp-card-title h6"><?= e($st['course_name']) ?> (<?= e($st['course_code']) ?>)</h3>
                            <span class="badge bg-primary"><?= e(formatCurrency($st['total_fee'])) ?></span>
                        </div>
                        <div class="erp-card-body">
                            <form class="js-fee-structure-form row g-2">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="update_fee_structure">
                                <input type="hidden" name="course_id" value="<?= (int) $st['course_id'] ?>">
                                <div class="col-4">
                                    <label class="form-label small">Tuition Fee</label>
                                    <input type="number" step="0.01" name="tuition_fee" class="form-control form-control-sm" value="<?= e((string) $st['tuition_fee']) ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small">Exam Fee</label>
                                    <input type="number" step="0.01" name="exam_fee" class="form-control form-control-sm" value="<?= e((string) $st['exam_fee']) ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small">Lab &amp; Library</label>
                                    <input type="number" step="0.01" name="lab_library_fee" class="form-control form-control-sm" value="<?= e((string) $st['lab_library_fee']) ?>" required>
                                </div>
                                <div class="col-12 text-end mt-2">
                                    <button type="submit" class="btn btn-sm btn-primary">Save Fee Structure</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tab 3: Student Fee Ledger & Administrative Adjustments -->
    <div class="tab-pane fade" id="tabStudentLedger">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="erp-card">
                    <div class="erp-card-header">
                        <h3 class="erp-card-title h6"><i class="bi bi-sliders text-primary"></i> Record Fee Adjustment</h3>
                    </div>
                    <div class="erp-card-body">
                        <form id="adminFeeAdjustmentForm">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="add_adjustment">
                            <div class="mb-3">
                                <label class="form-label">Student<span class="required-star">*</span></label>
                                <select name="student_id" class="form-select" required>
                                    <option value="">-- Select Student --</option>
                                    <?php foreach ($ledgers as $lg): ?>
                                        <option value="<?= (int) $lg['student_id'] ?>"><?= e($lg['register_number']) ?> — <?= e($lg['student_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Adjustment Type<span class="required-star">*</span></label>
                                <select name="adjustment_type" class="form-select" required>
                                    <option value="Scholarship / Waiver">Scholarship / Waiver (-)</option>
                                    <option value="Discount">Discount (-)</option>
                                    <option value="Additional Fee / Fine">Additional Fee / Fine (+)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Amount (₹)<span class="required-star">*</span></label>
                                <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reason<span class="required-star">*</span></label>
                                <input type="text" name="reason" class="form-control" placeholder="e.g., Merit Scholarship" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">Apply Adjustment</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="erp-card mb-4">
                    <div class="erp-card-header">
                        <h3 class="erp-card-title h6">Student Fee Balances</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table erp-table mb-0">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Net Total Fee</th>
                                    <th>Verified Paid</th>
                                    <th>Awaiting Verify</th>
                                    <th>Pending Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ledgers as $lg): ?>
                                    <?php
                                    $netFee = max(0.0, (float) $lg['base_fee'] + (float) $lg['adj_net']);
                                    $paid = (float) $lg['verified_paid'];
                                    $pendingBal = max(0.0, $netFee - $paid);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small"><?= e($lg['student_name']) ?></div>
                                            <div class="mono text-muted" style="font-size:0.75rem;"><?= e($lg['register_number']) ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($lg['course_code'] ?? '—') ?></span></td>
                                        <td class="fw-semibold"><?= e(formatCurrency($netFee)) ?></td>
                                        <td class="text-success fw-semibold"><?= e(formatCurrency($paid)) ?></td>
                                        <td class="text-warning-emphasis"><?= e(formatCurrency($lg['pending_verify'])) ?></td>
                                        <td class="fw-bold <?= $pendingBal > 0 ? 'text-danger' : 'text-success' ?>"><?= e(formatCurrency($pendingBal)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if (!empty($adjustments)): ?>
                    <div class="erp-card">
                        <div class="erp-card-header"><h3 class="erp-card-title h6">Recent Adjustments</h3></div>
                        <div class="table-responsive">
                            <table class="table erp-table mb-0">
                                <thead><tr><th>Student</th><th>Type</th><th>Amount</th><th>Reason</th></tr></thead>
                                <tbody>
                                    <?php foreach ($adjustments as $adj): ?>
                                        <tr>
                                            <td class="small"><strong><?= e($adj['student_name']) ?></strong> (<?= e($adj['register_number']) ?>)</td>
                                            <td class="small"><?= e($adj['adjustment_type']) ?></td>
                                            <td class="fw-semibold"><?= e(formatCurrency($adj['amount'])) ?></td>
                                            <td class="small text-muted"><?= e($adj['reason']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
