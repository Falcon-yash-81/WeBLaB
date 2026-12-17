<?php
/**
 * Dedicated Administrator Login Page
 * No public administrator registration exists.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (getAuthRole() === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

$pageTitle = 'Administrator Login';
$activePage = 'admin-login';
$portalContext = 'public';
$basePath = '';

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-5">
        <div class="erp-card shadow-sm border-danger-subtle">
            <div class="erp-card-header bg-danger-subtle">
                <h1 class="erp-card-title h5 text-danger-emphasis"><i class="bi bi-shield-lock-fill"></i> Administrator ERP Sign In</h1>
                <span class="badge bg-danger text-white">Restricted</span>
            </div>
            <div class="erp-card-body p-4">
                <p class="small text-muted mb-3">
                    Authorized institutional administrators only. All administrative actions are logged and role-verified on the server.
                </p>

                <form action="actions/auth-admin.php" method="POST" id="adminLoginForm" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="admin_identifier" class="form-label">Admin Username or Email<span class="required-star">*</span></label>
                        <input type="text" class="form-control" id="admin_identifier" name="identifier"
                               placeholder="e.g., admin or admin@jyothyit.ac.in" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="admin_password" class="form-label">Password<span class="required-star">*</span></label>
                        <input type="password" class="form-control" id="admin_password" name="password"
                               placeholder="Enter administrator password" required>
                    </div>

                    <button type="submit" class="btn btn-danger w-100 py-2 fw-semibold mb-3">
                        <i class="bi bi-shield-check me-1"></i> Sign In as Administrator
                    </button>
                </form>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                    <a href="index.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Public Portal</a>
                    <a href="login.php" class="text-decoration-none fw-semibold"><i class="bi bi-person-badge me-1"></i> Student Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
