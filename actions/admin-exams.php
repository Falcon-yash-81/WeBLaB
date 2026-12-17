<?php
/**
 * Administrator Examination & Result Publishing Handler
 * Protected by requireAdmin().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $admin = requireAdmin($pdo, true);
    $adminId = (int) $admin['admin_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = sanitizeText($_GET['action'] ?? '');
        if ($action === 'exam_roster') {
            $examId = (int) ($_GET['exam_id'] ?? 0);
            $eStmt = $pdo->prepare('
                SELECT e.*, c.course_name, c.course_code
                FROM Examinations e
                INNER JOIN Courses c ON c.course_id = e.course_id
                WHERE e.exam_id = ?
                LIMIT 1
            ');
            $eStmt->execute([$examId]);
            $exam = $eStmt->fetch();
            if (!$exam) {
                jsonResponse(false, 'Examination not found.', [], 404);
            }

            $sStmt = $pdo->prepare('
                SELECT s.student_id, s.register_number, s.student_name, s.is_active,
                       er.result_id, er.marks_obtained, er.grade, er.result_status, er.is_published, er.remarks
                FROM Students s
                LEFT JOIN ExaminationResults er ON er.student_id = s.student_id AND er.exam_id = ?
                WHERE s.course_id = ? AND s.semester = ? AND s.is_active = 1
                ORDER BY s.register_number ASC
            ');
            $sStmt->execute([$examId, (int) $exam['course_id'], (int) $exam['semester']]);
            $students = $sStmt->fetchAll();

            jsonResponse(true, 'Examination roster loaded.', [
                'exam'     => $exam,
                'students' => $students,
            ]);
        }
        jsonResponse(false, 'Invalid GET action.', [], 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        jsonResponse(false, 'Security token expired.', [], 403);
    }

    $action = sanitizeText($_POST['action'] ?? '');
    $allowedStatuses = ['Not Scheduled', 'Scheduled', 'Ongoing', 'Completed', 'Results Pending', 'Results Published'];

    if ($action === 'create_exam') {
        $examTitle    = sanitizeText($_POST['exam_title'] ?? '');
        $courseId     = (int) ($_POST['course_id'] ?? 0);
        $semester     = (int) ($_POST['semester'] ?? 1);
        $subjectName  = sanitizeText($_POST['subject_name'] ?? '');
        $examDate     = sanitizeText($_POST['exam_date'] ?? '');
        $examTime     = sanitizeText($_POST['exam_time'] ?? '');
        $venue        = sanitizeText($_POST['venue'] ?? '');
        $maxMarks     = (int) ($_POST['max_marks'] ?? 100);
        $passingMarks = (int) ($_POST['passing_marks'] ?? 40);
        $status       = sanitizeText($_POST['status'] ?? 'Scheduled');

        $course = getCourseById($pdo, $courseId);
        if (!$course || $examTitle === '' || $subjectName === '' || $semester < 1 || $semester > 8 || $maxMarks <= 0 || $passingMarks < 0 || $passingMarks > $maxMarks || !in_array($status, $allowedStatuses, true)) {
            jsonResponse(false, 'Please provide valid examination details, course, semester, marks, and status.', [], 422);
        }

        $examCode = generateExamCode($pdo, (string) $course['course_code'], $semester);
        $dateVal = $examDate !== '' ? $examDate : null;

        $ins = $pdo->prepare('
            INSERT INTO Examinations (
                exam_code, exam_title, course_id, semester, subject_name,
                exam_date, exam_time, venue, max_marks, passing_marks, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $examCode, $examTitle, $courseId, $semester, $subjectName,
            $dateVal, $examTime ?: null, $venue ?: null, $maxMarks, $passingMarks, $status, $adminId,
        ]);

        jsonResponse(true, "Examination $examCode created successfully.");
    }

    if ($action === 'update_exam_status') {
        $examId = (int) ($_POST['exam_id'] ?? 0);
        $status = sanitizeText($_POST['status'] ?? '');
        $examDate = sanitizeText($_POST['exam_date'] ?? '');
        $examTime = sanitizeText($_POST['exam_time'] ?? '');
        $venue = sanitizeText($_POST['venue'] ?? '');

        if ($examId <= 0 || !in_array($status, $allowedStatuses, true)) {
            jsonResponse(false, 'Invalid examination status update.', [], 422);
        }

        $pdo->beginTransaction();

        $upd = $pdo->prepare('
            UPDATE Examinations
            SET status = ?, exam_date = COALESCE(NULLIF(?, \'\'), exam_date),
                exam_time = COALESCE(NULLIF(?, \'\'), exam_time),
                venue = COALESCE(NULLIF(?, \'\'), venue)
            WHERE exam_id = ?
        ');
        $upd->execute([$status, $examDate, $examTime, $venue, $examId]);

        if ($status === 'Results Published') {
            $pubStmt = $pdo->prepare('UPDATE ExaminationResults SET is_published = 1, published_at = COALESCE(published_at, NOW()), updated_by = ? WHERE exam_id = ?');
            $pubStmt->execute([$adminId, $examId]);
        } else {
            // Keep results hidden from students unless exam status is Results Published
            $unpubStmt = $pdo->prepare('UPDATE ExaminationResults SET is_published = 0 WHERE exam_id = ?');
            $unpubStmt->execute([$examId]);
        }

        $pdo->commit();
        jsonResponse(true, "Examination status updated to $status.");
    }

    if ($action === 'save_results') {
        $examId = (int) ($_POST['exam_id'] ?? 0);
        $publishNow = (int) ($_POST['publish_now'] ?? 0) === 1;
        $marksMap = $_POST['marks'] ?? [];
        $statusMap = $_POST['result_status'] ?? [];
        $remarksMap = $_POST['remarks'] ?? [];

        $eStmt = $pdo->prepare('SELECT * FROM Examinations WHERE exam_id = ? LIMIT 1');
        $eStmt->execute([$examId]);
        $exam = $eStmt->fetch();
        if (!$exam) {
            jsonResponse(false, 'Examination not found.', [], 404);
        }

        $maxMarks = (int) $exam['max_marks'];
        $passingMarks = (int) $exam['passing_marks'];

        $pdo->beginTransaction();

        $upsert = $pdo->prepare('
            INSERT INTO ExaminationResults (
                exam_id, student_id, marks_obtained, grade, result_status, is_published, remarks, published_at, updated_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                marks_obtained = VALUES(marks_obtained),
                grade = VALUES(grade),
                result_status = VALUES(result_status),
                is_published = VALUES(is_published),
                remarks = VALUES(remarks),
                published_at = VALUES(published_at),
                updated_by = VALUES(updated_by)
        ');

        $count = 0;
        foreach ($marksMap as $stuIdRaw => $rawMarks) {
            $stuId = (int) $stuIdRaw;
            if ($stuId <= 0 || $rawMarks === '') {
                continue;
            }
            $marks = round((float) $rawMarks, 2);
            if ($marks < 0 || $marks > $maxMarks) {
                $pdo->rollBack();
                jsonResponse(false, "Marks must be between 0 and $maxMarks.", [], 422);
            }

            $rStatus = sanitizeText($statusMap[$stuIdRaw] ?? '');
            if (!in_array($rStatus, ['Pass', 'Fail', 'Absent'], true)) {
                $rStatus = $marks >= $passingMarks ? 'Pass' : 'Fail';
            }
            if ($rStatus !== 'Absent') {
                $rStatus = $marks >= $passingMarks ? 'Pass' : 'Fail';
            } else {
                $marks = 0.00;
            }

            $grade = computeGrade($marks, $maxMarks, $passingMarks, $rStatus);
            $rem = sanitizeText($remarksMap[$stuIdRaw] ?? '');
            $pubFlag = $publishNow ? 1 : 0;
            $pubAt = $publishNow ? date('Y-m-d H:i:s') : null;

            $upsert->execute([$examId, $stuId, $marks, $grade, $rStatus, $pubFlag, $rem ?: null, $pubAt, $adminId]);
            $count++;
        }

        if ($publishNow) {
            $pdo->prepare("UPDATE Examinations SET status = 'Results Published' WHERE exam_id = ?")->execute([$examId]);
        } elseif ($count > 0 && $exam['status'] === 'Completed') {
            $pdo->prepare("UPDATE Examinations SET status = 'Results Pending' WHERE exam_id = ?")->execute([$examId]);
        }

        $pdo->commit();
        jsonResponse(true, $publishNow
            ? "Saved and published $count student result(s) for {$exam['exam_code']}."
            : "Saved $count draft result(s) for {$exam['exam_code']} (hidden from students until published).");
    }

    jsonResponse(false, 'Unsupported examination action.', [], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin exam error: ' . $e->getMessage());
    jsonResponse(false, 'Unable to process examination operation.', [], 500);
}
