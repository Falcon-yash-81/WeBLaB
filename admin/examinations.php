<?php
/**
 * Administrator Module D: Examination Management
 * Create exams, update schedules/statuses, upload student marks, and publish results.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeAdmin = requireAdmin($pdo);

$pageTitle = 'Examination Management';
$activePage = 'admin-exams';
$portalContext = 'admin';
$basePath = '../';

$courses = getAllCourses($pdo);
$exams = $pdo->query('
    SELECT e.*, c.course_code, c.course_name,
           (SELECT COUNT(*) FROM ExaminationResults er WHERE er.exam_id = e.exam_id) AS entered_count,
           (SELECT COUNT(*) FROM ExaminationResults er WHERE er.exam_id = e.exam_id AND er.is_published = 1) AS published_count
    FROM Examinations e
    INNER JOIN Courses c ON c.course_id = e.course_id
    ORDER BY e.exam_date DESC, e.exam_id DESC
')->fetchAll();

$examStatuses = ['Not Scheduled', 'Scheduled', 'Ongoing', 'Completed', 'Results Pending', 'Results Published'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Examination Management</h1>
        <p class="page-subtitle">Schedule examinations, update exam lifecycle statuses, enter student marks, and publish official results.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExamModal">
        <i class="bi bi-plus-circle me-1"></i> Create Examination
    </button>
</div>

<div class="erp-card mb-4">
    <div class="erp-card-header">
        <h2 class="erp-card-title"><i class="bi bi-journal-bookmark-fill text-primary"></i> Scheduled &amp; Completed Examinations</h2>
    </div>
    <div class="table-responsive">
        <table class="table erp-table mb-0">
            <thead>
                <tr>
                    <th>Exam Code</th>
                    <th>Title &amp; Subject</th>
                    <th>Course / Sem</th>
                    <th>Schedule &amp; Venue</th>
                    <th>Status</th>
                    <th>Results</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($exams)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No examinations created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($exams as $ex): ?>
                        <tr>
                            <td class="mono fw-semibold text-primary"><?= e($ex['exam_code']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($ex['subject_name']) ?></div>
                                <div class="text-muted" style="font-size:0.76rem;"><?= e($ex['exam_title']) ?> (Max: <?= (int) $ex['max_marks'] ?>, Pass: <?= (int) $ex['passing_marks'] ?>)</div>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border"><?= e($ex['course_code']) ?></span>
                                Sem <?= (int) $ex['semester'] ?>
                            </td>
                            <td class="small">
                                <div><?= e(formatDate($ex['exam_date'])) ?> <?= $ex['exam_time'] ? '&bull; ' . e($ex['exam_time']) : '' ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= e($ex['venue'] ?: 'Venue TBA') ?></div>
                            </td>
                            <td>
                                <span class="status-badge <?= statusBadgeClass((string) $ex['status']) ?>">
                                    <?= e($ex['status']) ?>
                                </span>
                            </td>
                            <td class="small">
                                <?= (int) $ex['entered_count'] ?> entered
                                <?php if ((int) $ex['published_count'] > 0): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis ms-1">Published</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-admin-edit-exam-status"
                                            data-exam='<?= e(json_encode($ex, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                        Status
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success js-admin-open-results"
                                            data-exam-id="<?= (int) $ex['exam_id'] ?>">
                                        <i class="bi bi-award me-1"></i> Marks &amp; Publish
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

<!-- Create Examination Modal -->
<div class="modal fade" id="createExamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Create Examination Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="createExamForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_exam">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Examination Title<span class="required-star">*</span></label>
                            <input type="text" name="exam_title" class="form-control" placeholder="e.g., Semester 1 End-Term Examination" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subject Name<span class="required-star">*</span></label>
                            <input type="text" name="subject_name" class="form-control" placeholder="e.g., Data Structures" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Course<span class="required-star">*</span></label>
                            <select name="course_id" class="form-select" required>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= (int) $c['course_id'] ?>"><?= e($c['course_name']) ?> (<?= e($c['course_code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Semester<span class="required-star">*</span></label>
                            <select name="semester" class="form-select" required>
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                    <option value="<?= $s ?>">Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Initial Status<span class="required-star">*</span></label>
                            <select name="status" class="form-select" required>
                                <?php foreach ($examStatuses as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $st === 'Scheduled' ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Exam Date</label>
                            <input type="date" name="exam_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Exam Time</label>
                            <input type="text" name="exam_time" class="form-control" placeholder="e.g., 09:30 AM - 12:30 PM">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Venue / Hall</label>
                            <input type="text" name="venue" class="form-control" placeholder="e.g., Main Block Hall A">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Maximum Marks</label>
                            <input type="number" name="max_marks" class="form-control" value="100" min="10" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Passing Marks</label>
                            <input type="number" name="passing_marks" class="form-control" value="40" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Create Examination</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Exam Status Modal -->
<div class="modal fade" id="updateExamStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Update Examination Schedule &amp; Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="updateExamStatusForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_exam_status">
                <input type="hidden" name="exam_id" id="updExamId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Examination</label>
                        <input type="text" id="updExamLabel" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status<span class="required-star">*</span></label>
                        <select name="status" id="updExamStatus" class="form-select" required>
                            <?php foreach ($examStatuses as $st): ?>
                                <option value="<?= e($st) ?>"><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Exam Date</label>
                            <input type="date" name="exam_date" id="updExamDate" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Exam Time</label>
                            <input type="text" name="exam_time" id="updExamTime" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Venue</label>
                            <input type="text" name="venue" id="updExamVenue" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Enter & Publish Marks Modal -->
<div class="modal fade" id="examResultsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="examResultsModalTitle">Enter &amp; Publish Student Marks</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="saveExamResultsForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_results">
                <input type="hidden" name="exam_id" id="resExamId">
                <input type="hidden" name="publish_now" id="resPublishNow" value="0">
                <div class="modal-body" id="examResultsModalBody">
                    Loading roster...
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <small class="text-muted">Draft results remain invisible to students until published.</small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-outline-primary fw-semibold" onclick="$('#resPublishNow').val('0')">
                            Save Draft Results
                        </button>
                        <button type="submit" class="btn btn-success fw-semibold" onclick="$('#resPublishNow').val('1')">
                            <i class="bi bi-megaphone-fill me-1"></i> Save &amp; Publish Results
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
