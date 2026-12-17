<?php
/**
 * Student Portal Dashboard
 * Protected by requireStudent(). Displays personal, fee, exam, published result, and leave summaries.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];

$pageTitle = 'Student Dashboard';
$activePage = 'student-dashboard';
$portalContext = 'student';
$basePath = '../';

$recentPayments = getStudentPayments($pdo, $studentId, 5);
$recentLeaves = getStudentLeaves($pdo, $studentId, 5);
$latestPayment = $recentPayments[0] ?? null;
$latestExam = $activeStudent['latest_exam'] ?? null;
$latestResult = $activeStudent['latest_published_result'] ?? null;

include __DIR__ . '/../includes/header.php';
?>

<!-- Welcome Hero Banner -->
<section class="erp-hero mb-4">
    <div class="row align-items-center gy-3">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-warning text-dark fw-semibold px-2 py-1">
                    <i class="bi bi-mortarboard-fill me-1"></i> Semester <?= (int) $activeStudent['semester'] ?>
                </span>
                <span class="status-badge <?= statusBadgeClass((string) ($activeStudent['admission_status'] ?? 'Approved')) ?>">
                    Admission: <?= e($activeStudent['admission_status'] ?? 'Approved') ?>
                </span>
            </div>
            <h1 class="h3 fw-bold mb-1">Welcome, <?= e($activeStudent['student_name']) ?>!</h1>
            <p class="mb-0 text-white-50">
                Register No: <span class="text-white fw-semibold mono"><?= e($activeStudent['register_number']) ?></span>
                &bull; <?= e($activeStudent['course'] ?? 'Program Assigned') ?>
            </p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="fees.php" class="btn btn-warning fw-semibold text-dark btn-sm">
                    <i class="bi bi-credit-card me-1"></i> Pay Fees
                </a>
                <a href="examinations.php" class="btn btn-outline-light fw-semibold btn-sm">
                    <i class="bi bi-award me-1"></i> Exams &amp; Results
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Top KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Course Fees</div>
                    <div class="stat-value"><?= e(formatCurrency($activeStudent['total_fee'])) ?></div>
                    <div class="small text-muted mt-1"><?= e($activeStudent['course_code'] ?? 'Course') ?> &bull; Sem <?= (int) $activeStudent['semester'] ?></div>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-bank"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Paid Fees (Verified)</div>
                    <div class="stat-value text-success"><?= e(formatCurrency($activeStudent['amount_paid'])) ?></div>
                    <div class="small text-muted mt-1">
                        <?php if ($activeStudent['pending_verification_amount'] > 0): ?>
                            + <?= e(formatCurrency($activeStudent['pending_verification_amount'])) ?> awaiting verification
                        <?php else: ?>
                            <?= (int) $activeStudent['payment_count'] ?> payment record(s)
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Pending Fees</div>
                    <div class="stat-value <?= $activeStudent['pending_fee'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= e(formatCurrency($activeStudent['pending_fee'])) ?>
                    </div>
                    <div class="small text-muted mt-1"><?= $activeStudent['pending_fee'] > 0 ? 'Balance due' : 'All fees settled' ?></div>
                </div>
                <div class="stat-icon <?= $activeStudent['pending_fee'] > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Examination Status</div>
                    <?php if ($latestExam): ?>
                        <div class="mt-2">
                            <span class="status-badge <?= statusBadgeClass((string) $latestExam['status']) ?>">
                                <?= e($latestExam['status']) ?>
                            </span>
                        </div>
                        <div class="small text-muted mt-2 text-truncate" style="max-width:170px;" title="<?= e($latestExam['subject_name']) ?>">
                            <?= e($latestExam['subject_name']) ?>
                        </div>
                    <?php else: ?>
                        <div class="stat-value fs-6 mt-2 text-muted">Not Scheduled</div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-journal-check"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Middle Row: Latest Payment, Latest Published Result & Leave Status -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-receipt text-success"></i> Latest Payment</h2>
                <a href="fees.php" class="btn btn-sm btn-outline-primary">Pay / View</a>
            </div>
            <div class="erp-card-body">
                <?php if ($latestPayment): ?>
                    <div class="kv-item">
                        <div class="kv-label">Transaction ID</div>
                        <div class="kv-value mono text-primary"><?= e($latestPayment['transaction_id']) ?></div>
                    </div>
                    <div class="kv-item">
                        <div class="kv-label">Amount &amp; Method</div>
                        <div class="kv-value text-success"><?= e(formatCurrency($latestPayment['amount'])) ?> (<?= e($latestPayment['payment_method']) ?>)</div>
                    </div>
                    <div class="kv-item">
                        <div class="kv-label">Verification Status</div>
                        <div class="kv-value">
                            <span class="status-badge <?= statusBadgeClass((string) $latestPayment['verification_status']) ?>">
                                <?= e($latestPayment['verification_status']) ?>
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No payments submitted yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-award-fill text-primary"></i> Latest Published Result</h2>
                <a href="examinations.php" class="btn btn-sm btn-outline-primary">All Results</a>
            </div>
            <div class="erp-card-body">
                <?php if ($latestResult): ?>
                    <div class="kv-item">
                        <div class="kv-label">Subject</div>
                        <div class="kv-value"><?= e($latestResult['subject_name']) ?></div>
                    </div>
                    <div class="kv-item">
                        <div class="kv-label">Marks &amp; Grade</div>
                        <div class="kv-value"><?= e((string) $latestResult['marks_obtained']) ?> / <?= (int) $latestResult['max_marks'] ?> (Grade <?= e($latestResult['grade']) ?>)</div>
                    </div>
                    <div class="kv-item">
                        <div class="kv-label">Result Status</div>
                        <div class="kv-value">
                            <span class="status-badge <?= statusBadgeClass((string) $latestResult['result_status']) ?>">
                                <?= e($latestResult['result_status']) ?>
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No examination results have been published yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-calendar2-week text-warning"></i> Leave Application Status</h2>
                <a href="leave.php" class="btn btn-sm btn-outline-primary">Apply Leave</a>
            </div>
            <div class="erp-card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="p-2 bg-light rounded border text-center">
                            <div class="small text-muted">Total</div>
                            <div class="fs-4 fw-bold"><?= (int) $activeStudent['total_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 bg-warning-subtle rounded border border-warning-subtle text-center">
                            <div class="small text-warning-emphasis">Pending</div>
                            <div class="fs-4 fw-bold text-warning-emphasis"><?= (int) $activeStudent['pending_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 bg-success-subtle rounded border border-success-subtle text-center">
                            <div class="small text-success-emphasis">Approved</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= (int) $activeStudent['approved_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 bg-danger-subtle rounded border border-danger-subtle text-center">
                            <div class="small text-danger-emphasis">Rejected</div>
                            <div class="fs-4 fw-bold text-danger-emphasis"><?= (int) $activeStudent['rejected_leaves'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Payments & Leave History -->
<div class="row g-4">
    <div class="col-xl-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-credit-card text-success"></i> Recent Payment History</h2>
                <a href="fees.php" class="btn btn-sm btn-primary">Make Payment</a>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Transaction</th><th>Amount</th><th>Verification</th><th>Receipt</th></tr></thead>
                    <tbody>
                        <?php if (empty($recentPayments)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No payments yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentPayments as $p): ?>
                                <tr>
                                    <td class="mono small"><?= e($p['transaction_id']) ?><div class="text-muted"><?= e(formatDate($p['payment_date'])) ?></div></td>
                                    <td class="fw-semibold text-success"><?= e(formatCurrency($p['amount'])) ?></td>
                                    <td><span class="status-badge <?= statusBadgeClass((string) $p['verification_status']) ?>"><?= e($p['verification_status']) ?></span></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-primary js-view-receipt" data-payment-id="<?= (int) $p['payment_id'] ?>"><i class="bi bi-eye"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-calendar2-event text-warning"></i> Recent Leave Applications</h2>
                <a href="leave.php" class="btn btn-sm btn-outline-primary">New Request</a>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Ref No</th><th>Type &amp; Dates</th><th>Status</th><th>Details</th></tr></thead>
                    <tbody>
                        <?php if (empty($recentLeaves)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No leave applications yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLeaves as $lv): ?>
                                <tr>
                                    <td class="mono small fw-semibold"><?= e($lv['leave_reference_number']) ?></td>
                                    <td class="small"><?= e($lv['leave_type']) ?> (<?= (int) $lv['total_days'] ?>d)</td>
                                    <td><span class="status-badge <?= statusBadgeClass((string) $lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-secondary js-view-leave" data-leave-id="<?= (int) $lv['leave_id'] ?>"><i class="bi bi-eye"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
