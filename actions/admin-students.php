<?php
/**
 * Administrator Student Management Action Handler
 * Protected by requireAdmin(). Handles Add, Edit, Toggle Active Status, Reset Password, and Details fetch.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    $admin = requireAdmin($pdo, true);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = sanitizeText($_GET['action'] ?? '');
        if ($action === 'details') {
            $studentId = (int) ($_GET['student_id'] ?? 0);
            $student = getStudentFullContext($pdo, $studentId);
            if (!$student) {
                jsonResponse(false, 'Student record not found.', [], 404);
            }
            $student['formatted_dob'] = formatDate($student['dob']);
            $student['formatted_total_fee'] = formatCurrency($student['total_fee']);
            $student['formatted_paid'] = formatCurrency($student['amount_paid']);
            $student['formatted_pending'] = formatCurrency($student['pending_fee']);
            jsonResponse(true, 'Student record retrieved.', ['student' => $student]);
        }
        jsonResponse(false, 'Invalid request.', [], 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        jsonResponse(false, 'Security token expired.', [], 403);
    }

    $action = sanitizeText($_POST['action'] ?? '');

    if ($action === 'toggle_active') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $newStatus = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;

        $stmt = $pdo->prepare('UPDATE Students SET is_active = ? WHERE student_id = ?');
        $stmt->execute([$newStatus, $studentId]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT student_id FROM Students WHERE student_id = ? LIMIT 1');
            $check->execute([$studentId]);
            if (!$check->fetchColumn()) {
                jsonResponse(false, 'Student not found.', [], 404);
            }
        }

        jsonResponse(true, 'Student account ' . ($newStatus ? 'activated' : 'deactivated') . ' successfully.', [
            'student_id' => $studentId,
            'is_active'  => $newStatus,
        ]);
    }

    if ($action === 'reset_password') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $customPwd = (string) ($_POST['new_password'] ?? '');

        if ($customPwd !== '' && strLength($customPwd) < 6) {
            jsonResponse(false, 'New password must be at least 6 characters long.', [], 422);
        }

        $stuStmt = $pdo->prepare('SELECT student_id, student_name, register_number FROM Students WHERE student_id = ? LIMIT 1');
        $stuStmt->execute([$studentId]);
        $stu = $stuStmt->fetch();
        if (!$stu) {
            jsonResponse(false, 'Student not found.', [], 404);
        }

        $plainPassword = $customPwd !== '' ? $customPwd : generateTemporaryPassword(10);
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $upd = $pdo->prepare('UPDATE Students SET password_hash = ? WHERE student_id = ?');
        $upd->execute([$hash, $studentId]);

        jsonResponse(true, 'Password reset for ' . $stu['student_name'] . ' (' . $stu['register_number'] . ').', [
            'register_number' => $stu['register_number'],
            'temp_password'   => $plainPassword,
        ]);
    }

    if ($action === 'add' || $action === 'edit') {
        $studentId      = (int) ($_POST['student_id'] ?? 0);
        $studentName    = sanitizeText($_POST['student_name'] ?? '');
        $email          = strtolower(sanitizeText($_POST['email'] ?? ''));
        $mobile         = preg_replace('/\s+/', '', (string) ($_POST['mobile'] ?? ''));
        $courseId       = (int) ($_POST['course_id'] ?? 0);
        $semester       = (int) ($_POST['semester'] ?? 1);
        $dob            = sanitizeText($_POST['dob'] ?? '2006-01-01');
        $gender         = sanitizeText($_POST['gender'] ?? 'Male');
        $address        = sanitizeMultiline($_POST['address'] ?? '');
        $qualifyingExam = sanitizeText($_POST['qualifying_exam'] ?? '2nd PUC / Class 12');
        $scoreType      = sanitizeText($_POST['score_type'] ?? 'Percentage');
        $scoreRaw       = $_POST['percentage_cgpa'] ?? '75.00';
        $studyMode      = sanitizeText($_POST['study_mode'] ?? 'Regular');
        $passwordRaw    = (string) ($_POST['password'] ?? '');

        $errors = [];
        if (strLength($studentName) < 3 || strLength($studentName) > 120) {
            $errors[] = 'Student name must be 3–120 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }
        if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
            $errors[] = 'Invalid 10-digit mobile number.';
        }
        if ($semester < 1 || $semester > 8) {
            $errors[] = 'Semester must be between 1 and 8.';
        }
        if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $errors[] = 'Invalid gender.';
        }
        if (!in_array($studyMode, ['Regular', 'Online', 'Hybrid'], true)) {
            $errors[] = 'Invalid study mode.';
        }
        if (!in_array($scoreType, ['Percentage', 'CGPA'], true) || !is_numeric($scoreRaw)) {
            $errors[] = 'Invalid academic score.';
        }
        if ($action === 'add' && $passwordRaw !== '' && strLength($passwordRaw) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }

        $course = getCourseById($pdo, $courseId);
        if (!$course) {
            $errors[] = 'Please select a valid course.';
        }

        // Duplicate email check
        $dupStmt = $pdo->prepare('SELECT student_id FROM Students WHERE email = ? AND student_id != ? LIMIT 1');
        $dupStmt->execute([$email, $action === 'edit' ? $studentId : 0]);
        if ($dupStmt->fetchColumn()) {
            $errors[] = 'Another student already uses this email address.';
        }

        if (!empty($errors)) {
            jsonResponse(false, implode(' ', $errors), ['errors' => $errors], 422);
        }

        $scoreVal = round((float) $scoreRaw, 2);
        $addrVal = $address !== '' ? $address : 'Bengaluru, Karnataka';

        $pdo->beginTransaction();

        if ($action === 'add') {
            $regNo = generateRegisterNumber($pdo, (string) $course['course_code']);
            $plainPwd = $passwordRaw !== '' ? $passwordRaw : generateTemporaryPassword(10);
            $hash = password_hash($plainPwd, PASSWORD_DEFAULT);

            $insStu = $pdo->prepare('
                INSERT INTO Students (register_number, student_name, email, mobile, password_hash, course_id, semester, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $insStu->execute([$regNo, $studentName, $email, $mobile, $hash, $courseId, $semester]);
            $newId = (int) $pdo->lastInsertId();

            $insProf = $pdo->prepare('
                INSERT INTO StudentProfiles (
                    student_id, course_id, dob, gender, address, course,
                    qualifying_exam, percentage_cgpa, score_type, study_mode, semester
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insProf->execute([
                $newId, $courseId, $dob, $gender, $addrVal, $course['course_name'],
                $qualifyingExam, $scoreVal, $scoreType, $studyMode, $semester,
            ]);

            $pdo->commit();
            jsonResponse(true, "Student $studentName ($regNo) created successfully.", [
                'credentials' => [
                    'student_name'    => $studentName,
                    'register_number' => $regNo,
                    'temp_password'   => $plainPwd,
                ],
            ]);
        } else {
            $updStu = $pdo->prepare('
                UPDATE Students SET student_name = ?, email = ?, mobile = ?, course_id = ?, semester = ?
                WHERE student_id = ?
            ');
            $updStu->execute([$studentName, $email, $mobile, $courseId, $semester, $studentId]);

            $updProf = $pdo->prepare('
                UPDATE StudentProfiles
                SET course_id = ?, dob = ?, gender = ?, address = ?, course = ?,
                    qualifying_exam = ?, percentage_cgpa = ?, score_type = ?, study_mode = ?, semester = ?
                WHERE student_id = ?
            ');
            $updProf->execute([
                $courseId, $dob, $gender, $addrVal, $course['course_name'],
                $qualifyingExam, $scoreVal, $scoreType, $studyMode, $semester, $studentId,
            ]);

            $pdo->commit();
            jsonResponse(true, "Student record for $studentName updated successfully.");
        }
    }

    jsonResponse(false, 'Unsupported student action.', [], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin student error: ' . $e->getMessage());
    jsonResponse(false, 'Unable to process student management request.', [], 500);
}
