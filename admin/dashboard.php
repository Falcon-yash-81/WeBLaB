<?php
/**
 * Administrator Dashboard
 * Dynamically displays institutional KPIs across Students, Admissions, Fees, Leaves, and Examinations.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Admin Dashboard';
$activePage = 'admin-dashboard';
$portalContext = 'admin';
$basePath = '../';

// Aggregate Student Stats
$stuStats = $pdo->query('
    SELECT COUNT(*) AS total_students,
           COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_students
    FROM Students
')->fetch();

// Aggregate Admission Stats
$admStats = $pdo->query("
    SELECT
        COUNT(*) AS total_admissions,
        COALESCE(SUM(CASE WHEN admission_status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_admissions,
        COALESCE(SUM(CASE WHEN admission_status IN ('Pending', 'Under Review') THEN 1 ELSE 0 END), 0) AS pending_admissions,
        COALESCE(SUM(CASE WHEN admission_status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_admissions
    FROM Admissions
")->fetch();

// Aggregate Fee Stats
$feePayStats = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN payment_status = 'Success' AND verification_status = 'Verified' THEN amount ELSE 0 END), 0) AS total_collected,
        COALESCE(SUM(CASE WHEN payment_status = 'Success' THEN 1 ELSE 0 END), 0) AS successful_payments,
        COALESCE(SUM(CASE WHEN payment_status = 'Success' AND verification_status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_verifications,
        COALESCE(SUM(CASE WHEN payment_status = 'Success' AND verification_status = 'Pending' THEN amount ELSE 0 END), 0) AS pending_verify_amount
    FROM FeePayments
")->fetch();

// Compute Total Pending Fees across all students dynamically
$allStuFees = $pdo->query("
    SELECT
        s.student_id,
        COALESCE(fs.total_fee, c.total_fee, 0) AS base_fee,
        COALESCE((SELECT SUM(CASE WHEN adjustment_type = 'Additional Fee / Fine' THEN amount ELSE -amount END) FROM FeeAdjustments fa WHERE fa.student_id = s.student_id), 0) AS adj_net,
        COALESCE((SELECT SUM(amount) FROM FeePayments fp WHERE fp.student_id = s.student_id AND fp.payment_status = 'Success' AND fp.verification_status = 'Verified'), 0) AS paid
    FROM Students s
    LEFT JOIN StudentProfiles sp ON sp.student_id = s.student_id
    LEFT JOIN Courses c ON c.course_id = COALESCE(s.course_id, sp.course_id)
    LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = " . $pdo->quote(ACADEMIC_YEAR) . "
")->fetchAll();

$totalPendingFees = 0.0;
foreach ($allStuFees as $sf) {
    $net = max(0.0, (float) $sf['base_fee'] + (float) $sf['adj_net']);
    $totalPendingFees += max(0.0, $net - (float) $sf['paid']);
}

// Aggregate Leave Stats
$leaveStats = $pdo->query("
    SELECT
        COUNT(*) AS total_leaves,
        COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_leaves,
        COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_leaves,
        COALESCE(SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_leaves
    FROM LeaveApplications
")->fetch();

// Examination Status Overview
$examStatusRows = $pdo->query('
    SELECT status, COUNT(*) AS cnt
    FROM Examinations
    GROUP BY status
')->fetchAll();
$examStatusMap = [];
foreach ($examStatusRows as $er) {
    $examStatusMap[$er['status']] = (int) $er['cnt'];
}
$totalExams = array_sum($examStatusMap);

$recentAdmissions = $pdo->query('
    SELECT a.*, c.course_code
    FROM Admissions a
    INNER JOIN Courses c ON c.course_id = a.course_id
    ORDER BY a.application_date DESC
    LIMIT 5
')->fetchAll();

$pendingPaymentsList = $pdo->query("
    SELECT fp.*, s.student_name, s.register_number
    FROM FeePayments fp
    INNER JOIN Students s ON s.student_id = fp.student_id
    WHERE fp.verification_status = 'Pending'
    ORDER BY fp.payment_date DESC
    LIMIT 5
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<section class="erp-hero mb-4">
    <div class="row align-items-center gy-3">
        <div class="col-lg-8">
            <span class="badge bg-danger text-white mb-2">
                <i class="bi bi-shield-lock-fill me-1"></i> Administrator ERP Control Center
            </span>
            <h1 class="h3 fw-bold mb-1">Welcome, <?= e($activeAdmin['full_name']) ?></h1>
            <p class="mb-0 text-white-50">
                Institutional overview for <?= e(INSTITUTION_NAME) ?> &bull; Academic Year <?= e(ACADEMIC_YEAR) ?>
            </p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="admissions.php?status=Pending" class="btn btn-warning text-dark fw-semibold btn-sm">
                    <i class="bi bi-check2-square me-1"></i> Review Admissions (<?= (int) $admStats['pending_admissions'] ?>)
                </a>
                <a href="reports.php" class="btn btn-outline-light fw-semibold btn-sm">
                    <i class="bi bi-bar-chart-line me-1"></i> View Reports
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Primary Institutional KPIs -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?= (int) $stuStats['total_students'] ?></div>
                    <div class="small text-muted mt-1"><?= (int) $stuStats['active_students'] ?> active account(s)</div>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Admission Applications</div>
                    <div class="stat-value"><?= (int) $admStats['total_admissions'] ?></div>
                    <div class="small mt-1">
                        <span class="text-success fw-semibold"><?= (int) $admStats['approved_admissions'] ?> Approved</span> &bull;
                        <span class="text-warning-emphasis fw-semibold"><?= (int) $admStats['pending_admissions'] ?> Pending</span> &bull;
                        <span class="text-danger fw-semibold"><?= (int) $admStats['rejected_admissions'] ?> Rejected</span>
                    </div>
                </div>
                <div class="stat-icon bg-info-subtle text-info"><i class="bi bi-file-earmark-text-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Fees Collected</div>
                    <div class="stat-value text-success"><?= e(formatCurrency($feePayStats['total_collected'])) ?></div>
                    <div class="small text-muted mt-1"><?= (int) $feePayStats['successful_payments'] ?> successful transaction(s)</div>
                </div>
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Pending Fees</div>
                    <div class="stat-value text-danger"><?= e(formatCurrency($totalPendingFees)) ?></div>
                    <div class="small text-warning-emphasis mt-1">
                        <?= (int) $feePayStats['pending_verifications'] ?> payment(s) awaiting verification
                    </div>
                </div>
                <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary KPIs: Payments, Leaves & Exam Status Overview -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-credit-card-2-front text-success"></i> Payment Verification</h2>
                <a href="fees.php" class="btn btn-sm btn-outline-primary">Manage Fees</a>
            </div>
            <div class="erp-card-body">
                <div class="kv-item d-flex justify-content-between align-items-center">
                    <span class="kv-label">Successful Payments</span>
                    <span class="fw-bold fs-5 text-success"><?= (int) $feePayStats['successful_payments'] ?></span>
                </div>
                <div class="kv-item d-flex justify-content-between align-items-center">
                    <span class="kv-label">Pending Verifications</span>
                    <span class="fw-bold fs-5 text-warning-emphasis"><?= (int) $feePayStats['pending_verifications'] ?></span>
                </div>
                <div class="kv-item d-flex justify-content-between align-items-center">
                    <span class="kv-label">Awaiting Verification Value</span>
                    <span class="fw-bold text-dark"><?= e(formatCurrency($feePayStats['pending_verify_amount'])) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-calendar2-week text-warning"></i> Leave Overview</h2>
                <a href="leaves.php" class="btn btn-sm btn-outline-primary">Review Leaves</a>
            </div>
            <div class="erp-card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded border text-center">
                            <div class="small text-muted">Total</div>
                            <div class="fs-4 fw-bold"><?= (int) $leaveStats['total_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-warning-subtle rounded border border-warning-subtle text-center">
                            <div class="small text-warning-emphasis">Pending</div>
                            <div class="fs-4 fw-bold text-warning-emphasis"><?= (int) $leaveStats['pending_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-success-subtle rounded border border-success-subtle text-center">
                            <div class="small text-success-emphasis">Approved</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= (int) $leaveStats['approved_leaves'] ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-danger-subtle rounded border border-danger-subtle text-center">
                            <div class="small text-danger-emphasis">Rejected</div>
                            <div class="fs-4 fw-bold text-danger-emphasis"><?= (int) $leaveStats['rejected_leaves'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-journal-bookmark text-primary"></i> Examination Overview</h2>
                <a href="examinations.php" class="btn btn-sm btn-outline-primary">Manage Exams</a>
            </div>
            <div class="erp-card-body">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                    <span class="small fw-semibold text-muted">Total Examinations</span>
                    <span class="badge bg-primary rounded-pill"><?= $totalExams ?></span>
                </div>
                <?php
                $statuses = ['Not Scheduled', 'Scheduled', 'Ongoing', 'Completed', 'Results Pending', 'Results Published'];
                foreach ($statuses as $st):
                ?>
                    <div class="d-flex justify-content-between align-items-center py-1 small">
                        <span><?= e($st) ?></span>
                        <span class="status-badge <?= statusBadgeClass($st) ?>"><?= (int) ($examStatusMap[$st] ?? 0) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Admissions & Pending Payment Verifications -->
<div class="row g-4">
    <div class="col-xl-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-file-earmark-person text-primary"></i> Recent Admission Applications</h2>
                <a href="admissions.php" class="btn btn-sm btn-primary">All Admissions</a>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead>
                        <tr>
                            <th>Application No</th>
                            <th>Applicant</th>
                            <th>Course</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAdmissions as $ra): ?>
                            <tr>
                                <td class="mono small fw-semibold"><?= e($ra['application_number']) ?></td>
                                <td>
                                    <div class="fw-semibold small"><?= e($ra['applicant_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($ra['applicant_email']) ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($ra['course_code']) ?></span></td>
                                <td><span class="status-badge <?= statusBadgeClass((string) $ra['admission_status']) ?>"><?= e($ra['admission_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-shield-exclamation text-warning"></i> Pending Payment Verifications</h2>
                <a href="fees.php" class="btn btn-sm btn-outline-primary">Verify Queue</a>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingPaymentsList)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">All simulated payments are verified.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingPaymentsList as $pp): ?>
                                <tr>
                                    <td class="mono small fw-semibold"><?= e($pp['transaction_id']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($pp['student_name']) ?></div>
                                        <div class="mono text-muted" style="font-size:0.75rem;"><?= e($pp['register_number']) ?></div>
                                    </td>
                                    <td class="fw-semibold text-success"><?= e(formatCurrency($pp['amount'])) ?></td>
                                    <td><?= e($pp['payment_method']) ?></td>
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
