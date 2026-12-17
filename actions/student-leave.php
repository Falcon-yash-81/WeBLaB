<?php
/**
 * Student Leave Application Handler
 * Protected by requireStudent(). Uses session student_id exclusively.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/leave.php');
    exit;
}

$isAjax = isAjaxRequest();

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) jsonResponse(false, 'Security token expired.', [], 403);
    setFlash('error', 'Security token expired.');
    header('Location: ../student/leave.php');
    exit;
}

try {
    $pdo = getDBConnection();
    $student = requireStudent($pdo, $isAjax, '../');
    $studentId = (int) $student['student_id'];
    $action = sanitizeText($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $leaveId = (int) ($_POST['leave_id'] ?? 0);
        $checkStmt = $pdo->prepare('SELECT status, leave_reference_number FROM LeaveApplications WHERE leave_id = ? AND student_id = ? LIMIT 1');
        $checkStmt->execute([$leaveId, $studentId]);
        $existing = $checkStmt->fetch();

        if (!$existing) {
            if ($isAjax) jsonResponse(false, 'Leave application not found or access denied.', [], 404);
            setFlash('error', 'Leave application not found.');
            header('Location: ../student/leave.php');
            exit;
        }

        if ($existing['status'] !== 'Pending') {
            $msg = 'Only Pending leave applications can be withdrawn.';
            if ($isAjax) jsonResponse(false, $msg, [], 422);
            setFlash('warning', $msg);
            header('Location: ../student/leave.php');
            exit;
        }

        $delStmt = $pdo->prepare("DELETE FROM LeaveApplications WHERE leave_id = ? AND student_id = ? AND status = 'Pending'");
        $delStmt->execute([$leaveId, $studentId]);

        if ($isAjax) {
            jsonResponse(true, 'Leave application ' . $existing['leave_reference_number'] . ' withdrawn.', ['leave_id' => $leaveId]);
        }
        setFlash('success', 'Leave application withdrawn.');
        header('Location: ../student/leave.php');
        exit;
    }

    $leaveType = sanitizeText($_POST['leave_type'] ?? '');
    $startDate = sanitizeText($_POST['start_date'] ?? '');
    $endDate = sanitizeText($_POST['end_date'] ?? '');
    $reason = sanitizeMultiline($_POST['reason'] ?? '');

    $errors = [];
    $allowedTypes = ['Medical Leave', 'Personal Leave', 'Emergency Leave', 'Other'];
    if (!in_array($leaveType, $allowedTypes, true)) {
        $errors[] = 'Please select a valid leave type.';
    }

    $startDt = DateTime::createFromFormat('Y-m-d', $startDate);
    $endDt = DateTime::createFromFormat('Y-m-d', $endDate);
    if (!$startDt || $startDt->format('Y-m-d') !== $startDate) {
        $errors[] = 'Please select a valid start date.';
    }
    if (!$endDt || $endDt->format('Y-m-d') !== $endDate) {
        $errors[] = 'Please select a valid end date.';
    }
    if ($startDt && $endDt && $endDt < $startDt) {
        $errors[] = 'End date cannot be earlier than start date.';
    }
    if (strLength($reason) < 10 || strLength($reason) > 1000) {
        $errors[] = 'Reason must be between 10 and 1000 characters.';
    }

    if (!empty($errors)) {
        if ($isAjax) jsonResponse(false, implode(' ', $errors), ['errors' => $errors], 422);
        setFlash('error', implode(' ', $errors));
        header('Location: ../student/leave.php');
        exit;
    }

    $totalDays = (int) $startDt->diff($endDt)->days + 1;
    $leaveRef = generateLeaveReference($pdo);

    $insertStmt = $pdo->prepare("
        INSERT INTO LeaveApplications (
            student_id, leave_reference_number, leave_type, start_date, end_date, total_days, reason, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $insertStmt->execute([$studentId, $leaveRef, $leaveType, $startDate, $endDate, $totalDays, $reason]);
    $leaveId = (int) $pdo->lastInsertId();

    $savedLeave = getLeaveById($pdo, $leaveId, $studentId);

    if ($isAjax) {
        $savedLeave['formatted_start'] = formatDate($savedLeave['start_date'], 'd M');
        $savedLeave['formatted_end'] = formatDate($savedLeave['end_date'], 'd M Y');
        $savedLeave['formatted_app_date'] = formatDate($savedLeave['application_date']);
        jsonResponse(true, 'Leave application submitted! Reference No: ' . $leaveRef, ['leave' => $savedLeave]);
    }

    setFlash('success', 'Leave application submitted! Reference No: ' . $leaveRef);
    header('Location: ../student/leave.php');
    exit;
} catch (Throwable $e) {
    error_log('Student leave error: ' . $e->getMessage());
    $msg = 'Unable to submit leave application.';
    if ($isAjax) jsonResponse(false, $msg, [], 500);
    setFlash('error', $msg);
    header('Location: ../student/leave.php');
    exit;
}
