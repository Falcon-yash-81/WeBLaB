<?php
/**
 * Student Permitted Profile Update Handler
 * Protected by requireStudent(). Blocks modifying register_number, course, semester, or admission status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/profile.php');
    exit;
}

$isAjax = isAjaxRequest();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) jsonResponse(false, 'Security token expired.', [], 403);
    setFlash('error', 'Security token expired.');
    header('Location: ../student/profile.php');
    exit;
}

try {
    $pdo = getDBConnection();
    $student = requireStudent($pdo, $isAjax, '../');
    $studentId = (int) $student['student_id'];

    $studentName    = sanitizeText($_POST['student_name'] ?? '');
    $dob            = sanitizeText($_POST['dob'] ?? '');
    $gender         = sanitizeText($_POST['gender'] ?? '');
    $email          = strtolower(sanitizeText($_POST['email'] ?? ''));
    $mobile         = preg_replace('/\s+/', '', (string) ($_POST['mobile'] ?? ''));
    $address        = sanitizeMultiline($_POST['address'] ?? '');
    $qualifyingExam = sanitizeText($_POST['qualifying_exam'] ?? '');
    $scoreType      = sanitizeText($_POST['score_type'] ?? 'Percentage');
    $scoreRaw       = $_POST['percentage_cgpa'] ?? '';
    $studyMode      = sanitizeText($_POST['study_mode'] ?? 'Regular');

    $errors = [];
    if (strLength($studentName) < 3 || strLength($studentName) > 120 || !preg_match("/^[a-zA-Z\s.'-]+$/u", $studentName)) {
        $errors[] = 'Student name must be 3–120 characters and contain valid letters only.';
    }

    $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dobDate || $dobDate->format('Y-m-d') !== $dob) {
        $errors[] = 'Invalid Date of Birth.';
    } else {
        $age = (int) $dobDate->diff(new DateTime('today'))->y;
        if ($age < 15 || $age > 60) {
            $errors[] = 'Age must be between 15 and 60 years.';
        }
    }

    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $errors[] = 'Invalid gender selected.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } else {
        $dupEmail = $pdo->prepare('SELECT student_id FROM Students WHERE email = ? AND student_id != ? LIMIT 1');
        $dupEmail->execute([$email, $studentId]);
        if ($dupEmail->fetchColumn()) {
            $errors[] = 'Another student is already registered with this email address.';
        }
    }

    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $errors[] = 'Mobile number must be a valid 10-digit number starting with 6–9.';
    }

    if (strLength($address) < 10 || strLength($address) > 500) {
        $errors[] = 'Address must be between 10 and 500 characters.';
    }

    if ($qualifyingExam === '' || strLength($qualifyingExam) > 100) {
        $errors[] = 'Qualifying examination is required.';
    }

    if (!in_array($scoreType, ['Percentage', 'CGPA'], true) || !is_numeric($scoreRaw)) {
        $errors[] = 'Invalid academic score.';
    } else {
        $scoreVal = round((float) $scoreRaw, 2);
        if ($scoreType === 'Percentage' && ($scoreVal < 35 || $scoreVal > 100)) {
            $errors[] = 'Percentage must be between 35.00 and 100.00.';
        }
        if ($scoreType === 'CGPA' && ($scoreVal < 4.0 || $scoreVal > 10.0)) {
            $errors[] = 'CGPA must be between 4.00 and 10.00.';
        }
    }

    if (!in_array($studyMode, ['Regular', 'Online', 'Hybrid'], true)) {
        $errors[] = 'Invalid study mode selected.';
    }

    if (!empty($errors)) {
        if ($isAjax) jsonResponse(false, implode(' ', $errors), ['errors' => $errors], 422);
        setFlash('error', implode(' ', $errors));
        header('Location: ../student/profile.php');
        exit;
    }

    $scoreVal = round((float) $scoreRaw, 2);

    $pdo->beginTransaction();

    $pdo->prepare('UPDATE Students SET student_name = ?, email = ?, mobile = ? WHERE student_id = ?')
        ->execute([$studentName, $email, $mobile, $studentId]);

    $pdo->prepare('
        UPDATE StudentProfiles
        SET dob = ?, gender = ?, address = ?, qualifying_exam = ?, percentage_cgpa = ?, score_type = ?, study_mode = ?
        WHERE student_id = ?
    ')->execute([$dob, $gender, $address, $qualifyingExam, $scoreVal, $scoreType, $studyMode, $studentId]);

    $pdo->commit();

    $updatedStudent = getStudentFullContext($pdo, $studentId);

    if ($isAjax) {
        $updatedStudent['formatted_dob'] = formatDate($updatedStudent['dob']);
        jsonResponse(true, 'Personal profile updated successfully.', ['student' => $updatedStudent]);
    }

    setFlash('success', 'Student profile updated successfully!');
    header('Location: ../student/profile.php');
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student profile update error: ' . $e->getMessage());
    $msg = 'Unable to update profile.';
    if ($isAjax) jsonResponse(false, $msg, [], 500);
    setFlash('error', $msg);
    header('Location: ../student/profile.php');
    exit;
}
