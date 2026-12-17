<?php
/**
 * Student Portal: Leave Application
 * Protected by requireStudent(). Submit leave requests and withdraw Pending requests.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];

$pageTitle = 'Leave Application';
$activePage = 'student-leave';
$portalContext = 'student';
$basePath = '../';

$leaves = getStudentLeaves($pdo, $studentId);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Student Leave Application</h1>
        <p class="page-subtitle">Submit leave applications, view administrator remarks, and withdraw pending requests.</p>
    </div>
    <a href="status.php?tab=leaves" class="btn btn-light border btn-sm">
        <i class="bi bi-clipboard2-pulse me-1"></i> Full Status Tracker
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="erp-card">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-calendar2-plus text-primary"></i> Submit Leave Request</h2>
            </div>
            <div class="erp-card-body">
                <div id="leaveFormAlert" class="alert d-none erp-alert mb-3" role="alert"></div>

                <form id="leaveApplicationForm" action="../actions/student-leave.php" method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label class="form-label">Register Number</label>
                        <input type="text" class="form-control bg-light mono fw-semibold" value="<?= e($activeStudent['register_number']) ?>" readonly disabled>
                    </div>

                    <div class="mb-3">
                        <label for="leave_type" class="form-label">Leave Type<span class="required-star">*</span></label>
                        <select class="form-select" id="leave_type" name="leave_type" required>
                            <option value="">-- Select Leave Type --</option>
                            <option value="Medical Leave">Medical Leave</option>
                            <option value="Personal Leave">Personal Leave</option>
                            <option value="Emergency Leave">Emergency Leave</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback">Please select a leave type.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="start_date" class="form-label">Start Date<span class="required-star">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="end_date" class="form-label">End Date<span class="required-star">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                            <div class="invalid-feedback">End date cannot be earlier than start date.</div>
                        </div>
                    </div>

                    <div class="p-2 px-3 rounded-3 bg-light border mb-3 d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Calculated Leave Duration</span>
                        <span class="fw-bold text-primary" id="leaveDurationDisplay">—</span>
                    </div>

                    <div class="mb-3">
                        <label for="leave_reason" class="form-label">Reason for Leave<span class="required-star">*</span></label>
                        <textarea class="form-control" id="leave_reason" name="reason" rows="3"
                                  placeholder="Explain the reason for your leave (minimum 10 characters)" required maxlength="1000"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold" id="leaveSubmitBtn">
                        <i class="bi bi-send-check me-1"></i> Submit Leave Application
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-list-ul text-primary"></i> My Leave Applications</h2>
                <span class="badge bg-secondary-subtle text-secondary-emphasis" id="leaveTotalBadge"><?= count($leaves) ?> Request(s)</span>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0" id="leaveHistoryTable">
                    <thead>
                        <tr><th>Reference No</th><th>Type &amp; Reason</th><th>Duration</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaves)): ?>
                            <tr id="noLeavesRow"><td colspan="5" class="text-center py-4 text-muted">No leave applications submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($leaves as $lv): ?>
                                <tr data-leave-row="<?= (int) $lv['leave_id'] ?>">
                                    <td class="mono small fw-semibold"><?= e($lv['leave_reference_number']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($lv['leave_type']) ?></div>
                                        <div class="text-muted text-truncate" style="max-width: 190px; font-size: 0.78rem;"><?= e($lv['reason']) ?></div>
                                        <?php if (!empty($lv['admin_remarks'])): ?>
                                            <div class="text-primary fst-italic" style="font-size:0.74rem;">Admin: <?= e($lv['admin_remarks']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?= e(formatDate($lv['start_date'], 'd M')) ?> – <?= e(formatDate($lv['end_date'], 'd M Y')) ?>
                                        <div><span class="badge bg-light text-dark border"><?= (int) $lv['total_days'] ?>d</span></div>
                                    </td>
                                    <td><span class="status-badge <?= statusBadgeClass((string) $lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary js-view-leave" data-leave-id="<?= (int) $lv['leave_id'] ?>"><i class="bi bi-eye"></i></button>
                                            <?php if ($lv['status'] === 'Pending'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-delete-leave"
                                                        data-leave-id="<?= (int) $lv['leave_id'] ?>"
                                                        data-leave-ref="<?= e($lv['leave_reference_number']) ?>">
                                                    <i class="bi bi-trash"></i>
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
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
