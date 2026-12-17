<?php
/**
 * Student Portal: Examinations & Published Results
 * Protected by requireStudent(). Unpublished results are strictly hidden.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$activeStudent = requireStudent($pdo);
$studentId = (int) $activeStudent['student_id'];
$courseId = (int) ($activeStudent['course_id'] ?? 0);
$semester = (int) ($activeStudent['semester'] ?? 1);

$pageTitle = 'Examinations & Results';
$activePage = 'student-exams';
$portalContext = 'student';
$basePath = '../';

$examinations = getStudentExaminations($pdo, $courseId, $semester);
$publishedResults = getStudentPublishedResults($pdo, $studentId);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header-box">
    <div>
        <h1 class="page-title">Examinations &amp; Published Results</h1>
        <p class="page-subtitle">
            <?= e($activeStudent['course'] ?? 'Program') ?> &bull; Semester <?= $semester ?>
        </p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
    </a>
</div>

<div class="row g-4">
    <!-- Examination Schedule & Status -->
    <div class="col-12">
        <div class="erp-card">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-calendar-event text-primary"></i> Examination Schedule &amp; Status</h2>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead>
                        <tr>
                            <th>Exam Code</th>
                            <th>Subject &amp; Examination</th>
                            <th>Date &amp; Time</th>
                            <th>Venue</th>
                            <th>Max / Pass Marks</th>
                            <th>Current Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($examinations)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No examinations scheduled for your course &amp; semester yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($examinations as $ex): ?>
                                <tr>
                                    <td class="mono fw-semibold text-primary"><?= e($ex['exam_code']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($ex['subject_name']) ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;"><?= e($ex['exam_title']) ?></div>
                                    </td>
                                    <td class="small">
                                        <div><?= e(formatDate($ex['exam_date'])) ?></div>
                                        <div class="text-muted"><?= e($ex['exam_time'] ?: 'TBA') ?></div>
                                    </td>
                                    <td class="small"><?= e($ex['venue'] ?: 'Venue TBA') ?></td>
                                    <td class="small"><?= (int) $ex['max_marks'] ?> / <?= (int) $ex['passing_marks'] ?></td>
                                    <td>
                                        <span class="status-badge <?= statusBadgeClass((string) $ex['status']) ?>">
                                            <?= e($ex['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Published Results Only -->
    <div class="col-12">
        <div class="erp-card">
            <div class="erp-card-header">
                <h2 class="erp-card-title h6"><i class="bi bi-award-fill text-success"></i> Published Examination Results</h2>
                <span class="badge bg-success-subtle text-success-emphasis">Official Published Records Only</span>
            </div>
            <div class="table-responsive">
                <table class="table erp-table mb-0">
                    <thead>
                        <tr>
                            <th>Exam Code</th>
                            <th>Subject</th>
                            <th>Semester</th>
                            <th>Marks Obtained</th>
                            <th>Grade</th>
                            <th>Result</th>
                            <th>Published On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($publishedResults)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">No examination results have been published for your account yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($publishedResults as $res): ?>
                                <tr>
                                    <td class="mono fw-semibold text-primary"><?= e($res['exam_code']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($res['subject_name']) ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;"><?= e($res['exam_title']) ?></div>
                                    </td>
                                    <td>Sem <?= (int) $res['semester'] ?></td>
                                    <td class="fw-bold"><?= e((string) $res['marks_obtained']) ?> / <?= (int) $res['max_marks'] ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary-emphasis fw-bold"><?= e($res['grade']) ?></span></td>
                                    <td><span class="status-badge <?= statusBadgeClass((string) $res['result_status']) ?>"><?= e($res['result_status']) ?></span></td>
                                    <td class="small"><?= e(formatDateTime($res['published_at'])) ?></td>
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
