<?php
/**
 * Administrator Module E: Leave Management
 * View, search, filter, approve, or reject student leave requests with administrative remarks.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Leave Management';
$activePage = 'admin-leaves';
$portalContext = 'admin';
$basePath = '../';

$search = sanitizeText($_GET['q'] ?? '');
$statusFilter = sanitizeText($_GET['status'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(la.leave_reference_number LIKE ? OR s.student_name LIKE ? OR s.register_number LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected'], true)) {
    $where[] = 'la.status = ?';
    $params[] = $statusFilter;
}

$sql = '
    SELECT la.*, s.student_name, s.register_number, c.course_code, adm.full_name AS reviewer_name
    FROM LeaveApplications la
    INNER JOIN Students s ON s.student_id = la.student_id
    LEFT JOIN Courses c ON c.course_id = s.course_id
    LEFT JOIN Admins adm ON adm.admin_id = la.reviewed_by
';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY CASE WHEN la.status = "Pending" THEN 0 ELSE 1 END, la.application_date DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Leave Management</h1>
        <p class="page-subtitle">Review student leave applications, approve or reject requests, and record administrative remarks.</p>
    </div>
    <span class="badge bg-primary-subtle text-primary px-3 py-2"><?= count($leaves) ?> Leave Request(s)</span>
</div>

<div class="erp-card mb-4">
    <div class="erp-card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">Search Leave Request</label>
                <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Reference No, Student Name, Register No...">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Filter by Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'Approved', 'Rejected'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="leaves.php" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table erp-table mb-0">
            <thead>
                <tr>
                    <th>Reference No</th>
                    <th>Student</th>
                    <th>Leave Type &amp; Dates</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($leaves)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No leave requests matched your search.</td></tr>
                <?php else: ?>
                    <?php foreach ($leaves as $lv): ?>
                        <tr>
                            <td class="mono fw-semibold text-primary"><?= e($lv['leave_reference_number']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($lv['student_name']) ?></div>
                                <div class="mono text-muted" style="font-size:0.75rem;"><?= e($lv['register_number']) ?> &bull; <?= e($lv['course_code'] ?? '') ?></div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e($lv['leave_type']) ?></div>
                                <div><?= e(formatDate($lv['start_date'], 'd M')) ?> – <?= e(formatDate($lv['end_date'], 'd M Y')) ?> (<?= (int) $lv['total_days'] ?>d)</div>
                            </td>
                            <td class="small" style="max-width: 240px;">
                                <div class="text-truncate" title="<?= e($lv['reason']) ?>"><?= e($lv['reason']) ?></div>
                                <?php if (!empty($lv['admin_remarks'])): ?>
                                    <div class="text-muted fst-italic" style="font-size:0.75rem;">Note: <?= e($lv['admin_remarks']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?= statusBadgeClass((string) $lv['status']) ?>">
                                    <?= e($lv['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-admin-view-leave"
                                            data-leave-id="<?= (int) $lv['leave_id'] ?>" title="View Full Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success js-admin-leave-action"
                                            data-leave-id="<?= (int) $lv['leave_id'] ?>"
                                            data-ref="<?= e($lv['leave_reference_number']) ?>"
                                            data-status="Approved">
                                        Approve
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger js-admin-leave-action"
                                            data-leave-id="<?= (int) $lv['leave_id'] ?>"
                                            data-ref="<?= e($lv['leave_reference_number']) ?>"
                                            data-status="Rejected">
                                        Reject
                                    </button>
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
