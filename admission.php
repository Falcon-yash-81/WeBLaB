<?php
/**
 * Public Admission Application Page
 * Prospective students submit applications here. Applications remain Pending until approved by Admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Apply for Admission';
$activePage = 'admission';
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

<div class="page-header-box">
    <div>
        <h1 class="page-title">Online Admission Application</h1>
        <p class="page-subtitle">Apply for Academic Year <?= e(ACADEMIC_YEAR) ?> at <?= e(INSTITUTION_NAME) ?>. Applications are reviewed by the Admissions Administrator.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="check-status.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-search me-1"></i> Check Application Status
        </a>
        <a href="login.php" class="btn btn-light border btn-sm">
            <i class="bi bi-person-badge me-1"></i> Student Login
        </a>
    </div>
</div>

<?php if (!empty($dbError)): ?>
    <div class="alert alert-danger erp-alert"><?= e($dbError) ?></div>
<?php endif; ?>

<!-- Formatted Admission Summary (Displayed dynamically via AJAX after submission) -->
<div id="admissionSummaryWrapper" class="d-none mb-4">
    <div class="erp-card border-success">
        <div class="erp-card-header bg-success-subtle">
            <h2 class="erp-card-title text-success-emphasis">
                <i class="bi bi-check-circle-fill"></i> Admission Application Submitted Successfully
            </h2>
            <div class="d-flex gap-2 no-print">
                <button type="button" class="btn btn-sm btn-outline-success" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Summary
                </button>
                <a href="check-status.php" class="btn btn-sm btn-success">
                    Check Status Online <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <div class="erp-card-body" id="admissionSummaryContent"></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header">
                <h2 class="erp-card-title"><i class="bi bi-pencil-square text-primary"></i> Prospective Student Application Form</h2>
                <span class="badge bg-primary-subtle text-primary">All * fields mandatory</span>
            </div>
            <div class="erp-card-body">
                <div id="admissionFormAlert" class="alert d-none erp-alert mb-3" role="alert"></div>

                <form id="admissionForm" action="actions/public-admission.php" method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="submit">

                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h3 class="h6 fw-bold text-primary mb-0">
                                <i class="bi bi-1-circle-fill me-1"></i> Personal &amp; Contact Details
                            </h3>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 js-toggle-section" data-target="#personalSectionBody">Hide/Show</button>
                        </div>
                        <div id="personalSectionBody" class="row g-3">
                            <div class="col-md-6">
                                <label for="student_name" class="form-label">Applicant Full Name<span class="required-star">*</span></label>
                                <input type="text" class="form-control" id="student_name" name="student_name" placeholder="e.g., Priya Nair" required maxlength="120">
                                <div class="invalid-feedback">Enter a valid full name (minimum 3 letters).</div>
                            </div>
                            <div class="col-md-3">
                                <label for="dob" class="form-label">Date of Birth<span class="required-star">*</span></label>
                                <input type="date" class="form-control" id="dob" name="dob" max="<?= date('Y-m-d', strtotime('-15 years')) ?>" required>
                                <div class="invalid-feedback">Applicant must be 15–60 years old.</div>
                            </div>
                            <div class="col-md-3">
                                <label for="gender" class="form-label">Gender<span class="required-star">*</span></label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email ID<span class="required-star">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="applicant@example.com" required maxlength="150">
                                <div class="invalid-feedback">Enter a valid Email ID.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="mobile" class="form-label">Mobile Number<span class="required-star">*</span></label>
                                <input type="tel" class="form-control" id="mobile" name="mobile" placeholder="10-digit mobile number" maxlength="10" required>
                                <div class="invalid-feedback">Enter a valid 10-digit mobile number starting with 6–9.</div>
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Residential Address<span class="required-star">*</span></label>
                                <textarea class="form-control" id="address" name="address" rows="2" placeholder="Door No, Street, Area, City, PIN Code" required maxlength="500"></textarea>
                                <div class="invalid-feedback">Enter complete address (min 10 characters).</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h3 class="h6 fw-bold text-primary mb-0">
                                <i class="bi bi-2-circle-fill me-1"></i> Academic &amp; Course Selection
                            </h3>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 js-toggle-section" data-target="#academicSectionBody">Hide/Show</button>
                        </div>
                        <div id="academicSectionBody" class="row g-3">
                            <div class="col-md-5">
                                <label for="qualifying_exam" class="form-label">Qualifying Examination<span class="required-star">*</span></label>
                                <select class="form-select" id="qualifying_exam" name="qualifying_exam" required>
                                    <option value="">Select Qualifying Exam</option>
                                    <option value="2nd PUC / Class 12 (Karnataka Board)">2nd PUC / Class 12 (Karnataka Board)</option>
                                    <option value="CBSE Class 12">CBSE Class 12</option>
                                    <option value="ICSE / ISC Class 12">ICSE / ISC Class 12</option>
                                    <option value="Diploma in Engineering">Diploma in Engineering</option>
                                    <option value="Other Equivalent Board">Other Equivalent Board</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="score_type" class="form-label">Score Format<span class="required-star">*</span></label>
                                <select class="form-select" id="score_type" name="score_type" required>
                                    <option value="Percentage" selected>Percentage (%)</option>
                                    <option value="CGPA">CGPA (out of 10)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="percentage_cgpa" class="form-label">Percentage / CGPA<span class="required-star">*</span></label>
                                <input type="number" step="0.01" class="form-control" id="percentage_cgpa" name="percentage_cgpa" placeholder="e.g., 88.50" required>
                                <div class="invalid-feedback" id="scoreFeedback">Enter valid percentage (35–100) or CGPA (4.0–10.0).</div>
                            </div>
                            <div class="col-md-8">
                                <label for="course_id" class="form-label">Course Selection<span class="required-star">*</span></label>
                                <select class="form-select" id="course_id" name="course_id" required>
                                    <option value="">-- Select Engineering Program --</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?= (int) $course['course_id'] ?>">
                                            <?= e($course['course_name']) ?> (<?= e($course['course_code']) ?>) — <?= e(formatCurrency($course['total_fee'])) ?>/yr
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="study_mode" class="form-label">Preferred Mode of Study<span class="required-star">*</span></label>
                                <select class="form-select" id="study_mode" name="study_mode" required>
                                    <option value="">Select Mode</option>
                                    <option value="Regular">Regular</option>
                                    <option value="Online">Online</option>
                                    <option value="Hybrid">Hybrid</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <button type="reset" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="admissionSubmitBtn">
                            <i class="bi bi-send-check me-1"></i> Submit Admission Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card mb-4">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-journal-text text-primary"></i> Courses &amp; Annual Fees</h2></div>
            <div class="erp-card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($courses as $c): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div>
                                <div class="fw-semibold small"><?= e($c['course_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= e($c['course_code']) ?> &bull; <?= (int) $c['duration_years'] ?> Years</div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary-emphasis fw-bold"><?= e(formatCurrency($c['total_fee'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="erp-card">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-info-circle text-warning"></i> Admission Process</h2></div>
            <div class="erp-card-body small text-muted">
                <ol class="ps-3 mb-0 d-grid gap-2">
                    <li>Submit your application online and note your unique <strong>Application Number</strong>.</li>
                    <li>Your initial status is <span class="status-badge badge-warning">Pending</span> while the College Administrator reviews your eligibility.</li>
                    <li>Check your decision anytime via the <a href="check-status.php" class="fw-semibold">Application Status Checker</a>.</li>
                    <li>Once approved, your official <strong>Register Number</strong> and Student Portal login credentials are issued.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
