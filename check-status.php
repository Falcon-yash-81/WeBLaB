<?php
/**
 * Public Admission Application Status Checker
 * Requires both Application Number and Date of Birth so applicants only see their own status.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Check Application Status';
$activePage = 'check-status';
$portalContext = 'public';
$basePath = '';

include __DIR__ . '/includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Check Admission Application Status</h1>
        <p class="page-subtitle">Enter your Application Reference Number and Date of Birth to view your admission review decision.</p>
    </div>
    <a href="admission.php" class="btn btn-primary btn-sm">
        <i class="bi bi-file-earmark-plus me-1"></i> New Application
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="erp-card mb-4">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-search text-primary"></i> Applicant Verification</h2>
            </div>
            <div class="erp-card-body">
                <div id="publicStatusAlert" class="alert d-none erp-alert mb-3"></div>
                <form id="publicStatusCheckForm" action="actions/public-admission.php" method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="check_status">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="chk_app_number" class="form-label">Application Number<span class="required-star">*</span></label>
                            <input type="text" class="form-control mono" id="chk_app_number" name="application_number"
                                   placeholder="e.g., JIT2026ADM0002" required>
                        </div>
                        <div class="col-md-6">
                            <label for="chk_dob" class="form-label">Date of Birth<span class="required-star">*</span></label>
                            <input type="date" class="form-control" id="chk_dob" name="dob" required>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold" id="publicStatusSubmitBtn">
                                <i class="bi bi-search me-1"></i> Check Status
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div id="publicStatusResultBox" class="erp-card d-none">
            <div class="erp-card-header bg-light">
                <h2 class="erp-card-title h6"><i class="bi bi-clipboard2-check text-primary"></i> Application Status Details</h2>
            </div>
            <div class="erp-card-body" id="publicStatusResultContent"></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
