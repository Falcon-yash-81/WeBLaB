<?php
/**
 * Student Portal: Personal Profile Management
 * Protected by requireStudent(). Allows updating permitted personal/contact details only.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);

$pageTitle = 'Student Profile';
$activePage = 'student-profile';
$portalContext = 'student';
$basePath = '../';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Student Profile</h1>
        <p class="page-subtitle">View your academic profile and update permitted personal or contact information.</p>
    </div>
    <button type="button" class="btn btn-primary" id="toggleEditProfileBtn">
        <i class="bi bi-pencil-square me-1"></i> Edit Profile
    </button>
</div>

<div id="profileAlert" class="alert d-none erp-alert mb-3" role="alert"></div>

<div id="profileViewSection" class="row g-4">
    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-person-circle text-primary"></i> Personal Information</h2></div>
            <div class="erp-card-body">
                <div class="kv-item"><div class="kv-label">Student Name</div><div class="kv-value" id="viewStudentName"><?= e($activeStudent['student_name']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Date of Birth</div><div class="kv-value" id="viewDob"><?= e(formatDate($activeStudent['dob'] ?? null)) ?></div></div>
                <div class="kv-item"><div class="kv-label">Gender</div><div class="kv-value" id="viewGender"><?= e($activeStudent['gender'] ?? '—') ?></div></div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-telephone-fill text-primary"></i> Contact Information</h2></div>
            <div class="erp-card-body">
                <div class="kv-item"><div class="kv-label">Email Address</div><div class="kv-value text-break" id="viewEmail"><?= e($activeStudent['email']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Mobile Number</div><div class="kv-value mono" id="viewMobile"><?= e($activeStudent['mobile']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Residential Address</div><div class="kv-value" id="viewAddress"><?= nl2br(e($activeStudent['address'] ?? '—')) ?></div></div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header"><h2 class="erp-card-title h6"><i class="bi bi-mortarboard-fill text-primary"></i> Academic Information</h2></div>
            <div class="erp-card-body">
                <div class="kv-item"><div class="kv-label">Register Number <span class="badge bg-light text-muted border ms-1">Admin Controlled</span></div><div class="kv-value mono text-primary"><?= e($activeStudent['register_number']) ?></div></div>
                <div class="kv-item"><div class="kv-label">Course &amp; Semester <span class="badge bg-light text-muted border ms-1">Admin Controlled</span></div><div class="kv-value"><?= e($activeStudent['course'] ?? '—') ?> (Sem <?= (int) $activeStudent['semester'] ?>)</div></div>
                <div class="kv-item"><div class="kv-label">Qualifying Exam</div><div class="kv-value" id="viewQualifyingExam"><?= e($activeStudent['qualifying_exam'] ?? '—') ?></div></div>
                <div class="kv-item"><div class="kv-label">Percentage / CGPA</div><div class="kv-value" id="viewScore"><?= e((string) ($activeStudent['percentage_cgpa'] ?? '—')) ?> <?= ($activeStudent['score_type'] ?? 'Percentage') === 'CGPA' ? 'CGPA' : '%' ?></div></div>
                <div class="kv-item"><div class="kv-label">Study Mode</div><div class="kv-value" id="viewStudyMode"><?= e($activeStudent['study_mode'] ?? 'Regular') ?></div></div>
            </div>
        </div>
    </div>
</div>

<div id="profileEditSection" class="erp-card mt-4 d-none">
    <div class="erp-card-header bg-light">
        <h2 class="erp-card-title h6"><i class="bi bi-pencil-fill text-primary"></i> Update Permitted Profile Details</h2>
        <span class="small text-muted">Register Number, Course, Semester, and Admission Status can only be changed by an Administrator.</span>
    </div>
    <div class="erp-card-body">
        <form id="profileUpdateForm" action="../actions/student-profile.php" method="POST" novalidate>
            <?= csrfField() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Register Number</label><input type="text" class="form-control bg-light mono" value="<?= e($activeStudent['register_number']) ?>" readonly disabled></div>
                <div class="col-md-5"><label class="form-label">Assigned Course</label><input type="text" class="form-control bg-light" value="<?= e($activeStudent['course'] ?? '—') ?>" readonly disabled></div>
                <div class="col-md-3"><label class="form-label">Semester</label><input type="text" class="form-control bg-light" value="Semester <?= (int) $activeStudent['semester'] ?>" readonly disabled></div>

                <div class="col-md-6">
                    <label for="prof_student_name" class="form-label">Student Name<span class="required-star">*</span></label>
                    <input type="text" class="form-control" id="prof_student_name" name="student_name" value="<?= e($activeStudent['student_name']) ?>" required maxlength="120">
                </div>
                <div class="col-md-3">
                    <label for="prof_dob" class="form-label">Date of Birth<span class="required-star">*</span></label>
                    <input type="date" class="form-control" id="prof_dob" name="dob" value="<?= e($activeStudent['dob'] ?? '') ?>" max="<?= date('Y-m-d', strtotime('-15 years')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="prof_gender" class="form-label">Gender<span class="required-star">*</span></label>
                    <select class="form-select" id="prof_gender" name="gender" required>
                        <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                            <option value="<?= e($g) ?>" <?= ($activeStudent['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="prof_email" class="form-label">Email Address<span class="required-star">*</span></label>
                    <input type="email" class="form-control" id="prof_email" name="email" value="<?= e($activeStudent['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="prof_mobile" class="form-label">Mobile Number<span class="required-star">*</span></label>
                    <input type="tel" class="form-control" id="prof_mobile" name="mobile" value="<?= e($activeStudent['mobile']) ?>" required maxlength="10">
                </div>
                <div class="col-12">
                    <label for="prof_address" class="form-label">Residential Address<span class="required-star">*</span></label>
                    <textarea class="form-control" id="prof_address" name="address" rows="2" required><?= e($activeStudent['address'] ?? '') ?></textarea>
                </div>
                <div class="col-md-5">
                    <label for="prof_qualifying_exam" class="form-label">Qualifying Exam<span class="required-star">*</span></label>
                    <input type="text" class="form-control" id="prof_qualifying_exam" name="qualifying_exam" value="<?= e($activeStudent['qualifying_exam'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label for="prof_score_type" class="form-label">Format</label>
                    <select class="form-select" id="prof_score_type" name="score_type">
                        <option value="Percentage" <?= ($activeStudent['score_type'] ?? 'Percentage') === 'Percentage' ? 'selected' : '' ?>>Percentage</option>
                        <option value="CGPA" <?= ($activeStudent['score_type'] ?? '') === 'CGPA' ? 'selected' : '' ?>>CGPA</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="prof_percentage_cgpa" class="form-label">Score</label>
                    <input type="number" step="0.01" class="form-control" id="prof_percentage_cgpa" name="percentage_cgpa" value="<?= e((string) ($activeStudent['percentage_cgpa'] ?? '')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="prof_study_mode" class="form-label">Study Mode</label>
                    <select class="form-select" id="prof_study_mode" name="study_mode">
                        <?php foreach (['Regular', 'Online', 'Hybrid'] as $mode): ?>
                            <option value="<?= e($mode) ?>" <?= ($activeStudent['study_mode'] ?? 'Regular') === $mode ? 'selected' : '' ?>><?= e($mode) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <button type="button" class="btn btn-light border" id="cancelEditProfileBtn">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 fw-semibold" id="saveProfileBtn">Save Profile Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
