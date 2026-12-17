<?php
/**
 * Dedicated Student Portal Login Page
 * Students authenticate with their assigned Register Number / Email and Password.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (getAuthRole() === 'student') {
    header('Location: student/dashboard.php');
    exit;
}

$pageTitle = 'Student Login';
$activePage = 'student-login';
$portalContext = 'public';
$basePath = '';

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-5">
        <div class="erp-card shadow-sm">
            <div class="erp-card-header bg-light">
                <h1 class="erp-card-title h5"><i class="bi bi-person-badge-fill text-primary"></i> Student Portal Sign In</h1>
                <span class="badge bg-primary-subtle text-primary">Student Access</span>
            </div>
            <div class="erp-card-body p-4">
                <p class="small text-muted mb-3">
                    Sign in using your assigned <strong>Register Number</strong> (or registered Email ID) and Password.
                </p>

                <form action="actions/auth-student.php" method="POST" id="studentLoginForm" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="student_identifier" class="form-label">Register Number or Email<span class="required-star">*</span></label>
                        <input type="text" class="form-control" id="student_identifier" name="identifier"
                               placeholder="e.g., 1JT26CS001 or student@jyothyit.ac.in" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="student_password" class="form-label">Password<span class="required-star">*</span></label>
                        <input type="password" class="form-control" id="student_password" name="password"
                               placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Student Portal
                    </button>
                </form>

                <div class="p-3 rounded-3 bg-light border small mb-3">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i> New Applicant?</div>
                    <div class="text-muted">
                        Submit an online application in the <a href="admission.php" class="fw-semibold">Public Admission Portal</a>.
                        Once approved by the College Administrator, your Register Number and login credentials will be issued.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                    <a href="check-status.php" class="text-decoration-none"><i class="bi bi-search me-1"></i> Check Admission Status</a>
                    <a href="admin-login.php" class="text-decoration-none text-danger fw-semibold"><i class="bi bi-shield-lock me-1"></i> Administrator Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
