<?php
/**
 * Administrator Module A: Admission Management
 * Search, filter, inspect, approve (auto-provisioning student accounts + credentials), or reject admissions.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Admission Management';
$activePage = 'admin-admissions';
$portalContext = 'admin';
$basePath = '../';

$courses = getAllCourses($pdo);

$search = sanitizeText($_GET['q'] ?? '');
$courseFilter = (int) ($_GET['course_id'] ?? 0);
$statusFilter = sanitizeText($_GET['status'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(a.application_number LIKE ? OR a.applicant_name LIKE ? OR a.applicant_email LIKE ? OR a.applicant_mobile LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($courseFilter > 0) {
    $where[] = 'a.course_id = ?';
    $params[] = $courseFilter;
}
if (in_array($statusFilter, ['Pending', 'Under Review', 'Approved', 'Rejected'], true)) {
    $where[] = 'a.admission_status = ?';
    $params[] = $statusFilter;
}

$sql = '
    SELECT a.*, c.course_code, s.register_number
    FROM Admissions a
    INNER JOIN Courses c ON c.course_id = a.course_id
    LEFT JOIN Students s ON s.student_id = a.student_id
';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.application_date DESC, a.admission_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$admissions = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Admission Management</h1>
        <p class="page-subtitle">Review public applications, approve admissions to provision student accounts, or reject ineligible applications.</p>
    </div>
    <span class="badge bg-primary-subtle text-primary px-3 py-2"><?= count($admissions) ?> Application(s)</span>
</div>

<!-- Provisioned Student Credentials Alert Banner (revealed after approving a new applicant) -->
<div id="provisionedCredentialsBox" class="alert alert-success erp-alert d-none mb-4">
    <h5 class="fw-bold mb-1"><i class="bi bi-person-check-fill me-2"></i>Student Account Provisioned!</h5>
    <p class="mb-2 small">Share these generated login credentials securely with the newly approved student:</p>
    <div class="row g-2 bg-white p-3 rounded border small" id="provisionedCredentialsDetails"></div>
</div>

<!-- Search & Filter Bar -->
<div class="erp-card mb-4">
    <div class="erp-card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Search Applicant</label>
                <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Application No, Name, Email, Mobile...">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Filter by Course</label>
                <select name="course_id" class="form-select">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int) $c['course_id'] ?>" <?= $courseFilter === (int) $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code']) ?> — <?= e($c['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Filter by Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'Under Review', 'Approved', 'Rejected'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="admissions.php" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Applications Table -->
<div class="erp-card">
    <div class="table-responsive">
        <table class="table erp-table mb-0">
            <thead>
                <tr>
                    <th>Application No</th>
                    <th>Applicant Details</th>
                    <th>Course &amp; Score</th>
                    <th>Applied On</th>
                    <th>Status</th>
                    <th>Student Reg No</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($admissions)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No admission applications matched your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($admissions as $adm): ?>
                        <tr>
                            <td class="mono fw-semibold text-primary"><?= e($adm['application_number']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($adm['applicant_name']) ?></div>
                                <div class="small text-muted"><?= e($adm['applicant_email']) ?> &bull; <?= e($adm['applicant_mobile']) ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($adm['course_code']) ?> (<?= e($adm['study_mode']) ?>)</div>
                                <div class="small text-muted">
                                    <?= e((string) $adm['percentage_cgpa']) ?> <?= $adm['score_type'] === 'CGPA' ? 'CGPA' : '%' ?>
                                </div>
                            </td>
                            <td class="small"><?= e(formatDate($adm['application_date'])) ?></td>
                            <td>
                                <span class="status-badge <?= statusBadgeClass((string) $adm['admission_status']) ?>">
                                    <?= e($adm['admission_status']) ?>
                                </span>
                            </td>
                            <td class="mono small">
                                <?= !empty($adm['register_number']) ? '<span class="text-success fw-semibold">' . e($adm['register_number']) . '</span>' : '<span class="text-muted">Not Assigned</span>' ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-admin-view-admission"
                                            data-admission-id="<?= (int) $adm['admission_id'] ?>" title="View Full Applicant Info">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if ($adm['admission_status'] !== 'Approved' || empty($adm['student_id'])): ?>
                                        <button type="button" class="btn btn-sm btn-success js-admin-admission-action"
                                                data-action="approve"
                                                data-admission-id="<?= (int) $adm['admission_id'] ?>"
                                                data-app-no="<?= e($adm['application_number']) ?>"
                                                data-name="<?= e($adm['applicant_name']) ?>">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($adm['admission_status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-sm btn-warning text-dark js-admin-admission-action"
                                                data-action="under_review"
                                                data-admission-id="<?= (int) $adm['admission_id'] ?>"
                                                data-app-no="<?= e($adm['application_number']) ?>"
                                                data-name="<?= e($adm['applicant_name']) ?>">
                                            Review
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($adm['admission_status'] !== 'Approved' && $adm['admission_status'] !== 'Rejected'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger js-admin-admission-action"
                                                data-action="reject"
                                                data-admission-id="<?= (int) $adm['admission_id'] ?>"
                                                data-app-no="<?= e($adm['application_number']) ?>"
                                                data-name="<?= e($adm['applicant_name']) ?>">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
