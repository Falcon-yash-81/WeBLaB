<?php
/**
 * Student Portal: Centralized Status & History Tracker
 * Protected by requireStudent().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];

$pageTitle = 'Status & History';
$activePage = 'student-status';
$portalContext = 'student';
$basePath = '../';

$payments = getStudentPayments($pdo, $studentId);
$leaves = getStudentLeaves($pdo, $studentId);
$publishedResults = getStudentPublishedResults($pdo, $studentId);

$admStmt = $pdo->prepare('
    SELECT a.*, c.course_code, c.total_fee
    FROM Admissions a
    INNER JOIN Courses c ON c.course_id = a.course_id
    WHERE a.student_id = ?
    ORDER BY a.application_date DESC
');
$admStmt->execute([$studentId]);
$admissions = $admStmt->fetchAll();

$initialTab = $_GET['tab'] ?? 'all';
if (!in_array($initialTab, ['all', 'admission', 'payments', 'leaves'], true)) {
    $initialTab = 'all';
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Application &amp; Request Status Tracker</h1>
        <p class="page-subtitle">Track your admission status, payment verification, leave decisions, and published results.</p>
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm" id="refreshStatusBtn">
        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
    </button>
</div>

<div class="erp-card mb-4">
    <div class="erp-card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" id="statusSearchInput" class="form-control" placeholder="Search by Reference No, Transaction ID, Method...">
                </div>
            </div>
            <div class="col-md-3">
                <select id="statusFilterSelect" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="approved">Approved / Verified</option>
                    <option value="pending">Pending / Under Review</option>
                    <option value="rejected">Rejected / Failed</option>
                </select>
            </div>
            <div class="col-md-3 text-md-end small text-muted">
                Register No: <strong class="mono text-dark"><?= e($activeStudent['register_number']) ?></strong>
            </div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs erp-tabs mb-4" id="statusTabs" role="tablist">
    <li class="nav-item"><button class="nav-link <?= $initialTab === 'all' ? 'active' : '' ?>" data-tab-target="all" type="button">All Records</button></li>
    <li class="nav-item"><button class="nav-link <?= $initialTab === 'admission' ? 'active' : '' ?>" data-tab-target="admission" type="button">Admission (<?= count($admissions) ?>)</button></li>
    <li class="nav-item"><button class="nav-link <?= $initialTab === 'payments' ? 'active' : '' ?>" data-tab-target="payments" type="button">Payments (<?= count($payments) ?>)</button></li>
    <li class="nav-item"><button class="nav-link <?= $initialTab === 'leaves' ? 'active' : '' ?>" data-tab-target="leaves" type="button">Leaves (<?= count($leaves) ?>)</button></li>
</ul>

<div class="erp-card mb-4 status-panel" data-panel="admission" <?= $initialTab !== 'all' && $initialTab !== 'admission' ? 'style="display:none;"' : '' ?>>
    <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-file-earmark-check text-primary"></i> Admission Record</h2></div>
    <div class="table-responsive">
        <table class="table erp-table mb-0 status-searchable-table">
            <thead><tr><th>Application No</th><th>Course</th><th>Applied On</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (empty($admissions)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">Direct admin-enrolled student account (no separate online application).</td></tr>
                <?php else: ?>
                    <?php foreach ($admissions as $adm): ?>
                        <tr data-status="<?= e(strtolower($adm['admission_status'])) ?>">
                            <td class="mono fw-semibold text-primary"><?= e($adm['application_number']) ?></td>
                            <td><?= e($adm['course']) ?> (<?= e($adm['study_mode']) ?>)</td>
                            <td><?= e(formatDateTime($adm['application_date'])) ?></td>
                            <td><span class="status-badge <?= statusBadgeClass((string) $adm['admission_status']) ?>"><?= e($adm['admission_status']) ?></span></td>
                            <td><button type="button" class="btn btn-sm btn-outline-primary js-view-admission" data-admission-id="<?= (int) $adm['admission_id'] ?>">View Summary</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="erp-card mb-4 status-panel" data-panel="payments" <?= $initialTab !== 'all' && $initialTab !== 'payments' ? 'style="display:none;"' : '' ?>>
    <div class="erp-card-header">
        <h2 class="erp-card-title h6"><i class="bi bi-credit-card text-success"></i> Fee Payment History</h2>
        <a href="fees.php" class="btn btn-sm btn-success">Pay Fee</a>
    </div>
    <div class="table-responsive">
        <table class="table erp-table mb-0 status-searchable-table">
            <thead><tr><th>Transaction ID</th><th>Date</th><th>Amount</th><th>Method</th><th>Verification</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No fee payment records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $pay): ?>
                        <tr data-status="<?= e(strtolower($pay['verification_status'])) ?>">
                            <td class="mono fw-semibold"><?= e($pay['transaction_id']) ?></td>
                            <td><?= e(formatDateTime($pay['payment_date'])) ?></td>
                            <td class="fw-semibold text-success"><?= e(formatCurrency($pay['amount'])) ?></td>
                            <td><?= e($pay['payment_method']) ?></td>
                            <td><span class="status-badge <?= statusBadgeClass((string) $pay['verification_status']) ?>"><?= e($pay['verification_status']) ?></span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-view-receipt" data-payment-id="<?= (int) $pay['payment_id'] ?>">Receipt</button>
                                    <a href="receipt.php?id=<?= (int) $pay['payment_id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="erp-card status-panel" data-panel="leaves" <?= $initialTab !== 'all' && $initialTab !== 'leaves' ? 'style="display:none;"' : '' ?>>
    <div class="erp-card-header">
        <h2 class="erp-card-title h6"><i class="bi bi-calendar2-week text-warning"></i> Leave Application History</h2>
        <a href="leave.php" class="btn btn-sm btn-outline-primary">Apply Leave</a>
    </div>
    <div class="table-responsive">
        <table class="table erp-table mb-0 status-searchable-table">
            <thead><tr><th>Leave Ref</th><th>Type</th><th>Duration</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (empty($leaves)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No leave records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($leaves as $lv): ?>
                        <tr data-status="<?= e(strtolower($lv['status'])) ?>" data-leave-row="<?= (int) $lv['leave_id'] ?>">
                            <td class="mono fw-semibold"><?= e($lv['leave_reference_number']) ?></td>
                            <td><?= e($lv['leave_type']) ?></td>
                            <td><?= e(formatDate($lv['start_date'])) ?> to <?= e(formatDate($lv['end_date'])) ?> (<?= (int) $lv['total_days'] ?>d)</td>
                            <td><span class="status-badge <?= statusBadgeClass((string) $lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-view-leave" data-leave-id="<?= (int) $lv['leave_id'] ?>">Details</button>
                                    <?php if ($lv['status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger js-delete-leave" data-leave-id="<?= (int) $lv['leave_id'] ?>" data-leave-ref="<?= e($lv['leave_reference_number']) ?>"><i class="bi bi-trash"></i></button>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
