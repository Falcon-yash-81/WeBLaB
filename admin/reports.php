<?php
/**
 * Administrator Module F: Reports and Analytics
 * Live institutional reports for Admissions, Students, Fee Collection, Outstanding Fees, Transactions, Leaves, and Exams.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Reports & Analytics';
$activePage = 'admin-reports';
$portalContext = 'admin';
$basePath = '../';

// 1. Admission Statistics by Course
$admStats = $pdo->query("
    SELECT c.course_code, c.course_name,
           COUNT(a.admission_id) AS total_apps,
           COALESCE(SUM(CASE WHEN a.admission_status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved,
           COALESCE(SUM(CASE WHEN a.admission_status IN ('Pending', 'Under Review') THEN 1 ELSE 0 END), 0) AS pending,
           COALESCE(SUM(CASE WHEN a.admission_status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected
    FROM Courses c
    LEFT JOIN Admissions a ON a.course_id = c.course_id
    GROUP BY c.course_id, c.course_code, c.course_name
    ORDER BY c.course_name ASC
")->fetchAll();

// 2. Registered Students
$students = $pdo->query('
    SELECT s.register_number, s.student_name, s.email, s.mobile, s.semester, s.is_active, c.course_name, s.created_at
    FROM Students s
    LEFT JOIN Courses c ON c.course_id = s.course_id
    ORDER BY s.register_number ASC
')->fetchAll();

// 3 & 4. Fee Collection by Course & Outstanding Fees per Student
$feeCollectionByCourse = $pdo->query("
    SELECT c.course_code, c.course_name,
           COUNT(DISTINCT s.student_id) AS enrolled_students,
           COALESCE(SUM(CASE WHEN fp.payment_status = 'Success' AND fp.verification_status = 'Verified' THEN fp.amount ELSE 0 END), 0) AS collected
    FROM Courses c
    LEFT JOIN Students s ON s.course_id = c.course_id
    LEFT JOIN FeePayments fp ON fp.student_id = s.student_id
    GROUP BY c.course_id, c.course_code, c.course_name
    ORDER BY c.course_name ASC
")->fetchAll();

$outstandingStudents = $pdo->query("
    SELECT s.register_number, s.student_name, c.course_code,
           COALESCE(fs.total_fee, c.total_fee, 0) AS base_fee,
           COALESCE((SELECT SUM(CASE WHEN adjustment_type = 'Additional Fee / Fine' THEN amount ELSE -amount END) FROM FeeAdjustments fa WHERE fa.student_id = s.student_id), 0) AS adj_net,
           COALESCE((SELECT SUM(amount) FROM FeePayments fp WHERE fp.student_id = s.student_id AND fp.payment_status = 'Success' AND fp.verification_status = 'Verified'), 0) AS paid
    FROM Students s
    LEFT JOIN Courses c ON c.course_id = s.course_id
    LEFT JOIN FeeStructures fs ON fs.course_id = c.course_id AND fs.academic_year = " . $pdo->quote(ACADEMIC_YEAR) . "
    ORDER BY s.register_number ASC
")->fetchAll();

// 5. Payment Transactions
$transactions = $pdo->query('
    SELECT fp.transaction_id, fp.receipt_number, fp.amount, fp.payment_method, fp.payment_date, fp.verification_status,
           s.register_number, s.student_name
    FROM FeePayments fp
    INNER JOIN Students s ON s.student_id = fp.student_id
    ORDER BY fp.payment_date DESC
')->fetchAll();

// 6. Leave Applications
$leaves = $pdo->query('
    SELECT la.leave_reference_number, la.leave_type, la.start_date, la.end_date, la.total_days, la.status,
           s.register_number, s.student_name
    FROM LeaveApplications la
    INNER JOIN Students s ON s.student_id = la.student_id
    ORDER BY la.application_date DESC
')->fetchAll();

// 7. Examination Records
$examRecords = $pdo->query('
    SELECT e.exam_code, e.subject_name, e.semester, e.exam_date, e.status, c.course_code,
           COUNT(er.result_id) AS graded_count,
           COALESCE(SUM(CASE WHEN er.result_status = "Pass" THEN 1 ELSE 0 END), 0) AS pass_count
    FROM Examinations e
    INNER JOIN Courses c ON c.course_id = e.course_id
    LEFT JOIN ExaminationResults er ON er.exam_id = e.exam_id
    GROUP BY e.exam_id
    ORDER BY e.exam_date DESC
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box no-print">
    <div>
        <h1 class="page-title">Institutional Reports &amp; Analytics</h1>
        <p class="page-subtitle">Real-time MySQL operational reports across Admissions, Students, Fees, Leaves, and Examinations.</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Print Reports
    </button>
</div>

<div class="row g-4">
    <!-- 1. Admission Statistics -->
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">1. Admission Statistics by Course</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Course</th><th>Total</th><th>Approved</th><th>Pending</th><th>Rejected</th></tr></thead>
                    <tbody>
                        <?php foreach ($admStats as $as): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($as['course_code']) ?> — <?= e($as['course_name']) ?></td>
                                <td class="fw-bold"><?= (int) $as['total_apps'] ?></td>
                                <td class="text-success fw-semibold"><?= (int) $as['approved'] ?></td>
                                <td class="text-warning-emphasis fw-semibold"><?= (int) $as['pending'] ?></td>
                                <td class="text-danger fw-semibold"><?= (int) $as['rejected'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. Fee Collection Summary -->
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">2. Verified Fee Collection by Course</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Course</th><th>Enrolled Students</th><th class="text-end">Collected (Verified)</th></tr></thead>
                    <tbody>
                        <?php foreach ($feeCollectionByCourse as $fc): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($fc['course_code']) ?> — <?= e($fc['course_name']) ?></td>
                                <td><?= (int) $fc['enrolled_students'] ?></td>
                                <td class="text-end fw-bold text-success"><?= e(formatCurrency($fc['collected'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Outstanding Fees Report -->
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">3. Outstanding Fees Report</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Student</th><th>Net Fee</th><th>Paid</th><th class="text-end">Outstanding</th></tr></thead>
                    <tbody>
                        <?php foreach ($outstandingStudents as $os): ?>
                            <?php
                            $net = max(0.0, (float) $os['base_fee'] + (float) $os['adj_net']);
                            $bal = max(0.0, $net - (float) $os['paid']);
                            if ($bal <= 0) continue;
                            ?>
                            <tr>
                                <td class="small"><strong><?= e($os['student_name']) ?></strong> <span class="mono text-muted">(<?= e($os['register_number']) ?>)</span></td>
                                <td class="small"><?= e(formatCurrency($net)) ?></td>
                                <td class="small text-success"><?= e(formatCurrency($os['paid'])) ?></td>
                                <td class="text-end fw-bold text-danger"><?= e(formatCurrency($bal)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. Examination Summary -->
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">4. Examination Records Summary</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Exam Code</th><th>Subject</th><th>Status</th><th>Graded / Pass</th></tr></thead>
                    <tbody>
                        <?php foreach ($examRecords as $er): ?>
                            <tr>
                                <td class="mono small fw-semibold"><?= e($er['exam_code']) ?></td>
                                <td class="small"><?= e($er['subject_name']) ?> (<?= e($er['course_code']) ?> S<?= (int) $er['semester'] ?>)</td>
                                <td><span class="status-badge <?= statusBadgeClass((string) $er['status']) ?>"><?= e($er['status']) ?></span></td>
                                <td class="small"><?= (int) $er['graded_count'] ?> / <?= (int) $er['pass_count'] ?> Pass</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 5. Registered Students Directory -->
    <div class="col-12">
        <div class="erp-card">
            <div class="erp-card-header"><h2 class="erp-card-title h6">5. Registered Students Directory (<?= count($students) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Register No</th><th>Name</th><th>Course &amp; Sem</th><th>Email &amp; Mobile</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td class="mono small fw-semibold"><?= e($st['register_number']) ?></td>
                                <td class="fw-semibold small"><?= e($st['student_name']) ?></td>
                                <td class="small"><?= e($st['course_name'] ?? '—') ?> (Sem <?= (int) $st['semester'] ?>)</td>
                                <td class="small text-muted"><?= e($st['email']) ?> &bull; <?= e($st['mobile']) ?></td>
                                <td><span class="status-badge <?= (int) $st['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $st['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 6. Payment Transactions Ledger & 7. Leave Applications -->
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">6. Payment Transactions (<?= count($transactions) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Transaction</th><th>Student</th><th>Amount</th><th>Verify Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td class="mono small"><?= e($tx['transaction_id']) ?></td>
                                <td class="small"><?= e($tx['register_number']) ?></td>
                                <td class="fw-semibold"><?= e(formatCurrency($tx['amount'])) ?></td>
                                <td><span class="status-badge <?= statusBadgeClass((string) $tx['verification_status']) ?>"><?= e($tx['verification_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6">7. Leave Applications Report (<?= count($leaves) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead><tr><th>Ref No</th><th>Student</th><th>Type &amp; Days</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($leaves as $lv): ?>
                            <tr>
                                <td class="mono small"><?= e($lv['leave_reference_number']) ?></td>
                                <td class="small"><?= e($lv['register_number']) ?></td>
                                <td class="small"><?= e($lv['leave_type']) ?> (<?= (int) $lv['total_days'] ?>d)</td>
                                <td><span class="status-badge <?= statusBadgeClass((string) $lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
