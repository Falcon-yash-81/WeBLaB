<?php
/**
 * Administrator Admission Management Action Handler
 * Protected by requireAdmin(). Handles Approve (with student account provisioning), Under Review, Reject, and Details fetch.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $admin = requireAdmin($pdo, true);
    $adminId = (int) $admin['admin_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = sanitizeText($_GET['action'] ?? '');
        if ($action === 'details') {
            $admissionId = (int) ($_GET['admission_id'] ?? 0);
            $stmt = $pdo->prepare('
                SELECT a.*, c.course_code, c.total_fee, s.register_number, s.is_active AS student_active,
                       adm.full_name AS reviewer_name
                FROM Admissions a
                INNER JOIN Courses c ON c.course_id = a.course_id
                LEFT JOIN Students s ON s.student_id = a.student_id
                LEFT JOIN Admins adm ON adm.admin_id = a.reviewed_by
                WHERE a.admission_id = ?
                LIMIT 1
            ');
            $stmt->execute([$admissionId]);
            $row = $stmt->fetch();
            if (!$row) {
                jsonResponse(false, 'Admission application not found.', [], 404);
            }
            $row['formatted_dob'] = formatDate($row['dob']);
            $row['formatted_date'] = formatDateTime($row['application_date']);
            $row['formatted_reviewed_at'] = formatDateTime($row['reviewed_at']);
            $row['formatted_fee'] = formatCurrency($row['total_fee']);
            jsonResponse(true, 'Applicant details retrieved.', ['admission' => $row]);
        }
        jsonResponse(false, 'Invalid request.', [], 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        jsonResponse(false, 'Security token expired. Please refresh and try again.', [], 403);
    }

    $action = sanitizeText($_POST['action'] ?? '');
    $admissionId = (int) ($_POST['admission_id'] ?? 0);
    $remarks = sanitizeMultiline($_POST['admin_remarks'] ?? '');

    if ($admissionId <= 0 || !in_array($action, ['approve', 'reject', 'under_review'], true)) {
        jsonResponse(false, 'Invalid admission action parameters.', [], 422);
    }

    $pdo->beginTransaction();

    $admStmt = $pdo->prepare('
        SELECT a.*, c.course_code, c.course_name
        FROM Admissions a
        INNER JOIN Courses c ON c.course_id = a.course_id
        WHERE a.admission_id = ?
        LIMIT 1
        FOR UPDATE
    ');
    $admStmt->execute([$admissionId]);
    $adm = $admStmt->fetch();

    if (!$adm) {
        $pdo->rollBack();
        jsonResponse(false, 'Admission application not found.', [], 404);
    }

    if ($action === 'under_review') {
        if ($adm['admission_status'] === 'Approved' && !empty($adm['student_id'])) {
            $pdo->rollBack();
            jsonResponse(false, 'Approved admissions with provisioned student accounts cannot be reverted to Under Review.', [], 422);
        }
        $upd = $pdo->prepare("
            UPDATE Admissions
            SET admission_status = 'Under Review', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE admission_id = ?
        ");
        $upd->execute([$remarks !== '' ? $remarks : 'Application is currently under verification.', $adminId, $admissionId]);
        $pdo->commit();
        jsonResponse(true, 'Application ' . $adm['application_number'] . ' marked as Under Review.');
    }

    if ($action === 'reject') {
        if ($adm['admission_status'] === 'Approved' && !empty($adm['student_id'])) {
            $pdo->rollBack();
            jsonResponse(false, 'Cannot reject an admission that already has an active student account.', [], 422);
        }
        $upd = $pdo->prepare("
            UPDATE Admissions
            SET admission_status = 'Rejected', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE admission_id = ?
        ");
        $upd->execute([$remarks !== '' ? $remarks : 'Application did not meet admission criteria.', $adminId, $admissionId]);
        $pdo->commit();
        jsonResponse(true, 'Application ' . $adm['application_number'] . ' has been rejected.');
    }

    // Action: approve -> provision student account if not already created
    $provisionedCredentials = null;

    if (!empty($adm['student_id'])) {
        // Legacy or already-linked student row: prevent duplicate creation, just mark Approved
        $upd = $pdo->prepare("
            UPDATE Admissions
            SET admission_status = 'Approved', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE admission_id = ?
        ");
        $upd->execute([$remarks !== '' ? $remarks : 'Admission approved and verified.', $adminId, $admissionId]);
        $pdo->commit();
        jsonResponse(true, 'Application ' . $adm['application_number'] . ' approved for existing student record.');
    }

    // Check duplicate email in Students before creating account
    $dupCheck = $pdo->prepare('SELECT student_id, register_number FROM Students WHERE email = ? LIMIT 1');
    $dupCheck->execute([$adm['applicant_email']]);
    if ($dupCheck->fetch()) {
        $pdo->rollBack();
        jsonResponse(false, 'A student account with email ' . $adm['applicant_email'] . ' already exists. Duplicate account creation prevented.', [], 409);
    }

    $registerNumber = generateRegisterNumber($pdo, (string) $adm['course_code']);
    $tempPassword = generateTemporaryPassword(10);
    $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

    $stuInsert = $pdo->prepare('
        INSERT INTO Students (register_number, student_name, email, mobile, password_hash, course_id, semester, is_active)
        VALUES (?, ?, ?, ?, ?, ?, 1, 1)
    ');
    $stuInsert->execute([
        $registerNumber,
        $adm['applicant_name'],
        $adm['applicant_email'],
        $adm['applicant_mobile'],
        $passwordHash,
        (int) $adm['course_id'],
    ]);
    $newStudentId = (int) $pdo->lastInsertId();

    $profInsert = $pdo->prepare('
        INSERT INTO StudentProfiles (
            student_id, course_id, dob, gender, address,
            course, qualifying_exam, percentage_cgpa, score_type, study_mode, semester
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
    ');
    $profInsert->execute([
        $newStudentId,
        (int) $adm['course_id'],
        $adm['dob'],
        $adm['gender'],
        $adm['address'],
        $adm['course_name'],
        $adm['qualifying_exam'],
        $adm['percentage_cgpa'],
        $adm['score_type'],
        $adm['study_mode'],
    ]);

    $admUpdate = $pdo->prepare("
        UPDATE Admissions
        SET student_id = ?, admission_status = 'Approved', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE admission_id = ?
    ");
    $admUpdate->execute([
        $newStudentId,
        $remarks !== '' ? $remarks : 'Admission approved. Student account provisioned.',
        $adminId,
        $admissionId,
    ]);

    $pdo->commit();

    $provisionedCredentials = [
        'student_id'      => $newStudentId,
        'student_name'    => $adm['applicant_name'],
        'email'           => $adm['applicant_email'],
        'register_number' => $registerNumber,
        'temp_password'   => $tempPassword,
        'course'          => $adm['course_name'],
    ];

    jsonResponse(
        true,
        'Admission ' . $adm['application_number'] . ' approved! Student account ' . $registerNumber . ' created.',
        ['credentials' => $provisionedCredentials]
    );
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin admission error: ' . $e->getMessage());
    jsonResponse(false, 'Unable to process admission action.', [], 500);
}
