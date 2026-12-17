<?php
/**
 * Public Admission & Status Check Handler
 * Saves new applications as Pending (student_id = NULL) until reviewed and approved by Admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admission.php');
    exit;
}

$isAjax = isAjaxRequest();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) jsonResponse(false, 'Security token mismatch. Please refresh and try again.', [], 403);
    setFlash('error', 'Security token mismatch.');
    header('Location: ../admission.php');
    exit;
}

$action = sanitizeText($_POST['action'] ?? 'submit');

try {
    $pdo = getDBConnection();

    // 1. Public Application Status Lookup (requires Application Number + DOB)
    if ($action === 'check_status') {
        $appNumber = strtoupper(sanitizeText($_POST['application_number'] ?? ''));
        $dob = sanitizeText($_POST['dob'] ?? '');

        if ($appNumber === '' || $dob === '') {
            jsonResponse(false, 'Please provide both Application Number and Date of Birth.', [], 422);
        }

        $stmt = $pdo->prepare('
            SELECT a.application_number, a.applicant_name, a.course, a.study_mode,
                   a.qualifying_exam, a.percentage_cgpa, a.score_type,
                   a.admission_status, a.admin_remarks, a.application_date, a.reviewed_at,
                   s.register_number
            FROM Admissions a
            LEFT JOIN Students s ON s.student_id = a.student_id
            WHERE a.application_number = ? AND a.dob = ?
            LIMIT 1
        ');
        $stmt->execute([$appNumber, $dob]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(false, 'No matching admission application found for the provided Application Number and Date of Birth.', [], 404);
        }

        $row['formatted_date'] = formatDateTime($row['application_date']);
        $row['formatted_reviewed_at'] = formatDateTime($row['reviewed_at']);
        jsonResponse(true, 'Application status retrieved.', ['application' => $row]);
    }

    // 2. Public Admission Application Submission
    $studentName    = sanitizeText($_POST['student_name'] ?? '');
    $dob            = sanitizeText($_POST['dob'] ?? '');
    $gender         = sanitizeText($_POST['gender'] ?? '');
    $email          = strtolower(sanitizeText($_POST['email'] ?? ''));
    $mobile         = preg_replace('/\s+/', '', (string) ($_POST['mobile'] ?? ''));
    $address        = sanitizeMultiline($_POST['address'] ?? '');
    $qualifyingExam = sanitizeText($_POST['qualifying_exam'] ?? '');
    $scoreType      = sanitizeText($_POST['score_type'] ?? 'Percentage');
    $scoreRaw       = $_POST['percentage_cgpa'] ?? '';
    $courseId       = (int) ($_POST['course_id'] ?? 0);
    $studyMode      = sanitizeText($_POST['study_mode'] ?? '');

    $errors = [];

    if (strLength($studentName) < 3 || strLength($studentName) > 120 || !preg_match("/^[a-zA-Z\s.'-]+$/u", $studentName)) {
        $errors[] = 'Applicant name must be 3–120 characters and contain valid letters only.';
    }

    $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dobDate || $dobDate->format('Y-m-d') !== $dob) {
        $errors[] = 'Please provide a valid Date of Birth.';
    } else {
        $age = (int) $dobDate->diff(new DateTime('today'))->y;
        if ($age < 15 || $age > 60) {
            $errors[] = 'Applicant age must be between 15 and 60 years.';
        }
    }

    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid Email ID.';
    }

    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $errors[] = 'Mobile number must be a valid 10-digit number starting with 6–9.';
    }

    if (strLength($address) < 10 || strLength($address) > 500) {
        $errors[] = 'Residential address must be between 10 and 500 characters.';
    }

    if ($qualifyingExam === '' || strLength($qualifyingExam) > 100) {
        $errors[] = 'Please specify your qualifying examination.';
    }

    if (!in_array($scoreType, ['Percentage', 'CGPA'], true) || !is_numeric($scoreRaw)) {
        $errors[] = 'Percentage / CGPA must be a valid number.';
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
        $errors[] = 'Please select a valid study mode.';
    }

    $course = getCourseById($pdo, $courseId);
    if (!$course) {
        $errors[] = 'Please select a valid course.';
    }

    if ($email !== '') {
        $dupAdm = $pdo->prepare("SELECT application_number FROM Admissions WHERE applicant_email = ? AND admission_status != 'Rejected' LIMIT 1");
        $dupAdm->execute([$email]);
        if ($dupAdm->fetchColumn()) {
            $errors[] = 'An active admission application with this email address already exists.';
        }
        $dupStu = $pdo->prepare('SELECT student_id FROM Students WHERE email = ? LIMIT 1');
        $dupStu->execute([$email]);
        if ($dupStu->fetchColumn()) {
            $errors[] = 'A registered student account with this email address already exists.';
        }
    }

    if (!empty($errors)) {
        if ($isAjax) jsonResponse(false, implode(' ', $errors), ['errors' => $errors], 422);
        setFlash('error', implode(' ', $errors));
        header('Location: ../admission.php');
        exit;
    }

    $scoreVal = round((float) $scoreRaw, 2);
    $applicationNumber = generateApplicationNumber($pdo);

    $admStmt = $pdo->prepare("
        INSERT INTO Admissions (
            student_id, course_id, application_number, applicant_name, applicant_email, applicant_mobile,
            dob, gender, address, qualifying_exam, percentage_cgpa, score_type, course, study_mode, admission_status
        ) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $admStmt->execute([
        (int) $course['course_id'],
        $applicationNumber,
        $studentName,
        $email,
        $mobile,
        $dob,
        $gender,
        $address,
        $qualifyingExam,
        $scoreVal,
        $scoreType,
        $course['course_name'],
        $studyMode,
    ]);
    $admissionId = (int) $pdo->lastInsertId();

    $fetchStmt = $pdo->prepare('
        SELECT a.*, c.course_code, c.total_fee
        FROM Admissions a
        INNER JOIN Courses c ON c.course_id = a.course_id
        WHERE a.admission_id = ?
        LIMIT 1
    ');
    $fetchStmt->execute([$admissionId]);
    $saved = $fetchStmt->fetch();

    if ($isAjax) {
        $saved['formatted_date'] = formatDateTime($saved['application_date']);
        $saved['formatted_fee'] = formatCurrency($saved['total_fee']);
        jsonResponse(true, 'Application submitted! Reference No: ' . $applicationNumber . ' (Status: Pending Review)', [
            'admission' => $saved,
        ]);
    }

    setFlash('success', 'Admission application submitted! Reference No: ' . $applicationNumber);
    header('Location: ../admission.php');
    exit;
} catch (Throwable $e) {
    error_log('Public admission error: ' . $e->getMessage());
    $msg = 'Unable to process admission request.';
    if ($isAjax) jsonResponse(false, $msg, [], 500);
    setFlash('error', $msg);
    header('Location: ../admission.php');
    exit;
}
