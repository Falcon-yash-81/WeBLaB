<?php
/**
 * Administrator Module B: Student Management
 * Search, view, add, edit, activate/deactivate accounts, and reset student passwords.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Student Management';
$activePage = 'admin-students';
$portalContext = 'admin';
$basePath = '../';

$courses = getAllCourses($pdo);
$search = sanitizeText($_GET['q'] ?? '');
$courseFilter = (int) ($_GET['course_id'] ?? 0);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(s.student_name LIKE ? OR s.register_number LIKE ? OR s.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($courseFilter > 0) {
    $where[] = 'COALESCE(s.course_id, sp.course_id) = ?';
    $params[] = $courseFilter;
}

$sql = '
    SELECT s.*, sp.dob, sp.gender, sp.address, sp.qualifying_exam, sp.percentage_cgpa, sp.score_type, sp.study_mode,
           c.course_code, c.course_name
    FROM Students s
    LEFT JOIN StudentProfiles sp ON sp.student_id = s.student_id
    LEFT JOIN Courses c ON c.course_id = COALESCE(s.course_id, sp.course_id)
';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.student_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Student Management</h1>
        <p class="page-subtitle">Manage registered student accounts, course assignments, account status, and password resets.</p>
    </div>
    <button type="button" class="btn btn-primary" id="openAddStudentModalBtn">
        <i class="bi bi-person-plus-fill me-1"></i> Add Student
    </button>
</div>

<!-- Generated / Reset Credentials Alert -->
<div id="studentCredsAlert" class="alert alert-success erp-alert d-none mb-4"></div>

<!-- Search & Filter -->
<div class="erp-card mb-4">
    <div class="erp-card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">Search Student</label>
                <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Name, Register Number, Email...">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Course</label>
                <select name="course_id" class="form-select">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int) $c['course_id'] ?>" <?= $courseFilter === (int) $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code']) ?> — <?= e($c['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Search</button>
                <a href="students.php" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table erp-table mb-0">
            <thead>
                <tr>
                    <th>Register No</th>
                    <th>Student Details</th>
                    <th>Course &amp; Sem</th>
                    <th>Study Mode</th>
                    <th>Account Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No students found.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $stu): ?>
                        <tr>
                            <td class="mono fw-semibold text-primary"><?= e($stu['register_number']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($stu['student_name']) ?></div>
                                <div class="small text-muted"><?= e($stu['email']) ?> &bull; <?= e($stu['mobile']) ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($stu['course_name'] ?? 'Not Assigned') ?></div>
                                <div class="small text-muted">Semester <?= (int) $stu['semester'] ?></div>
                            </td>
                            <td class="small"><?= e($stu['study_mode'] ?? 'Regular') ?></td>
                            <td>
                                <span class="status-badge <?= (int) $stu['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $stu['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-admin-view-student"
                                            data-student-id="<?= (int) $stu['student_id'] ?>" title="View Profile">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary js-admin-edit-student"
                                            data-student='<?= e(json_encode($stu, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>' title="Edit Student">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark js-admin-reset-pwd"
                                            data-student-id="<?= (int) $stu['student_id'] ?>"
                                            data-name="<?= e($stu['student_name']) ?>" title="Reset Password">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm <?= (int) $stu['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?> js-admin-toggle-student"
                                            data-student-id="<?= (int) $stu['student_id'] ?>"
                                            data-next-status="<?= (int) $stu['is_active'] === 1 ? 0 : 1 ?>"
                                            data-name="<?= e($stu['student_name']) ?>">
                                        <?= (int) $stu['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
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

<!-- Add / Edit Student Modal -->
<div class="modal fade" id="studentFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="studentFormModalTitle">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adminStudentForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" id="stuFormAction" value="add">
                <input type="hidden" name="student_id" id="stuFormId" value="0">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Student Name<span class="required-star">*</span></label>
                            <input type="text" name="student_name" id="stuName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address<span class="required-star">*</span></label>
                            <input type="email" name="email" id="stuEmail" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Mobile Number<span class="required-star">*</span></label>
                            <input type="tel" name="mobile" id="stuMobile" class="form-control" maxlength="10" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth<span class="required-star">*</span></label>
                            <input type="date" name="dob" id="stuDob" class="form-control" value="2006-05-15" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender<span class="required-star">*</span></label>
                            <select name="gender" id="stuGender" class="form-select" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Course<span class="required-star">*</span></label>
                            <select name="course_id" id="stuCourseId" class="form-select" required>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= (int) $c['course_id'] ?>"><?= e($c['course_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Semester<span class="required-star">*</span></label>
                            <select name="semester" id="stuSemester" class="form-select" required>
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                    <option value="<?= $s ?>">Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Study Mode</label>
                            <select name="study_mode" id="stuStudyMode" class="form-select">
                                <option value="Regular">Regular</option>
                                <option value="Online">Online</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Qualifying Exam</label>
                            <input type="text" name="qualifying_exam" id="stuExam" class="form-control" value="2nd PUC / Class 12">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Score Type</label>
                            <select name="score_type" id="stuScoreType" class="form-select">
                                <option value="Percentage">Percentage</option>
                                <option value="CGPA">CGPA</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Score</label>
                            <input type="number" step="0.01" name="percentage_cgpa" id="stuScore" class="form-control" value="85.00">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Residential Address</label>
                            <textarea name="address" id="stuAddress" class="form-control" rows="2">Bengaluru, Karnataka</textarea>
                        </div>
                        <div class="col-12" id="stuPasswordRow">
                            <label class="form-label">Initial Password <span class="text-muted small">(Optional; auto-generated if blank)</span></label>
                            <input type="password" name="password" id="stuPassword" class="form-control" placeholder="Min 6 characters">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Save Student Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
