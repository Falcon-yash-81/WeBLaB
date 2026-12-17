<?php
/**
 * Public Admission Portal Home
 * Displays institutional information, available courses, and role-separated entry points.
 * Never exposes private student records.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Public Admission & ERP Portal';
$activePage = 'public-home';
$portalContext = 'public';
$basePath = '';

$courses = [];
try {
    $pdo = getDBConnection();
    $courses = getAllCourses($pdo);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

include __DIR__ . '/includes/header.php';
?>

<section class="erp-hero mb-4">
    <div class="row align-items-center gy-3">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark fw-semibold mb-2">
                <i class="bi bi-stars me-1"></i> Admissions Open for Academic Year <?= e(ACADEMIC_YEAR) ?>
            </span>
            <h1 class="h2 fw-bold mb-2"><?= e(INSTITUTION_NAME) ?></h1>
            <p class="mb-0 text-white-50">
                Welcome to the Integrated College Management &amp; Student Services ERP Portal.
                Prospective students may apply online and track admission status; enrolled students and administrators can sign into their respective portals.
            </p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="admission.php" class="btn btn-warning text-dark fw-semibold">
                    <i class="bi bi-file-earmark-plus me-1"></i> Apply for Admission
                </a>
                <a href="check-status.php" class="btn btn-outline-light fw-semibold">
                    <i class="bi bi-search me-1"></i> Check App Status
                </a>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($dbError)): ?>
    <div class="alert alert-danger erp-alert"><?= e($dbError) ?></div>
<?php endif; ?>

<!-- Role Portal Entry Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="erp-card erp-card-hover h-100">
            <div class="erp-card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="stat-icon bg-warning-subtle text-warning mb-3"><i class="bi bi-mortarboard-fill"></i></div>
                    <h2 class="h5 fw-bold text-dark">Public Admission Portal</h2>
                    <p class="small text-muted">
                        Explore undergraduate engineering programs, submit a new online admission application, and track verification status using your Application Number.
                    </p>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <a href="admission.php" class="btn btn-primary btn-sm fw-semibold">Apply Now</a>
                    <a href="check-status.php" class="btn btn-outline-secondary btn-sm">Track Status</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="erp-card erp-card-hover h-100">
            <div class="erp-card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="stat-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-person-badge-fill"></i></div>
                    <h2 class="h5 fw-bold text-dark">Student Services Portal</h2>
                    <p class="small text-muted">
                        Enrolled students can sign in with their issued Register Number &amp; Password to manage fees, print receipts, apply for leave, and view published exam results.
                    </p>
                </div>
                <div class="mt-3">
                    <a href="login.php" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Student Sign In
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="erp-card erp-card-hover h-100 border-danger-subtle">
            <div class="erp-card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="stat-icon bg-danger-subtle text-danger mb-3"><i class="bi bi-shield-lock-fill"></i></div>
                    <h2 class="h5 fw-bold text-dark">Administrator ERP Portal</h2>
                    <p class="small text-muted">
                        Institutional administrators manage admission approvals, student provisioning, fee structures, payment verification, examinations, leaves, and analytics.
                    </p>
                </div>
                <div class="mt-3">
                    <a href="admin-login.php" class="btn btn-danger btn-sm fw-semibold">
                        <i class="bi bi-shield-check me-1"></i> Administrator Sign In
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Available Courses & Fee Details -->
<div class="erp-card">
    <div class="erp-card-header">
        <h2 class="erp-card-title"><i class="bi bi-journal-text text-primary"></i> Engineering Programs &amp; Annual Fee Structure (AY <?= e(ACADEMIC_YEAR) ?>)</h2>
        <a href="admission.php" class="btn btn-sm btn-primary">Start Application</a>
    </div>
    <div class="table-responsive">
        <table class="table erp-table mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Program Name</th>
                    <th>Department</th>
                    <th>Duration</th>
                    <th class="text-end">Annual Course Fee</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td class="mono fw-bold text-primary"><?= e($c['course_code']) ?></td>
                        <td class="fw-semibold"><?= e($c['course_name']) ?></td>
                        <td class="small text-muted"><?= e($c['department']) ?></td>
                        <td class="small"><?= (int) $c['duration_years'] ?> Years</td>
                        <td class="text-end fw-bold text-dark"><?= e(formatCurrency($c['total_fee'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
