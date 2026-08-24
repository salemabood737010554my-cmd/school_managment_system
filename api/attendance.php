<?php
/**
 * School Management System - Attendance API
 */

require_once __DIR__ . '/../includes/api_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjaxRequest() || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    sendErrorResponse('CSRF token validation failed', 403);
}


if (!isLoggedIn()) {
    sendErrorResponse('Unauthorized', 401);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        addAttendance();
        break;
    case 'update':
        updateAttendance();
        break;
    case 'delete':
        deleteAttendance();
        break;
    case 'get':
        getAttendance();
        break;
    case 'list':
        listAttendances();
        break;
    default:
        sendErrorResponse('Invalid action', 400);
}

function addAttendance() {
    $student_id = intval($_POST['student_id'] ?? 0);
    $class_id = intval($_POST['class_id'] ?? 0);
    $attendance_date = sanitizeInput($_POST['attendance_date'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if ($student_id <= 0 || $class_id <= 0 || empty($attendance_date) || empty($status)) {
        sendErrorResponse('Missing required fields', 400);
        exit;
    }

    // Validate student and class exist
    $student = fetchOne('SELECT id FROM students WHERE id = ?', [$student_id]);
    $class = fetchOne('SELECT id FROM classes WHERE id = ?', [$class_id]);
    if (!$student) {
        sendErrorResponse('Student not found', 404);
        exit;
    }
    if (!$class) {
        sendErrorResponse('Class not found', 404);
        exit;
    }

    // Validate date format
    $d = DateTime::createFromFormat('Y-m-d', $attendance_date);
    if (!$d) {
        sendErrorResponse('Invalid date format', 400);
        exit;
    }

    // Validate status
    $valid_statuses = ['حاضر', 'غائب', 'متأخر', 'بإذن'];
    if (!in_array($status, $valid_statuses)) {
        sendErrorResponse('Invalid attendance status', 400);
        exit;
    }

    $query = "INSERT INTO attendance (student_id, class_id, attendance_date, status, notes) 
              VALUES (?, ?, ?, ?, ?)";

    $stmt = executeQuery($query, [$student_id, $class_id, $attendance_date, $status, $notes]);

    if ($stmt) {
        $attendanceId = getLastInsertId();
        logAuditAction('INSERT', 'attendance', $attendanceId, null, ['student_id' => $student_id, 'class_id' => $class_id, 'status' => $status]);
        sendSuccessResponse(['id' => $attendanceId], 'Attendance recorded successfully');
        exit;
    } else {
        error_log('Failed to insert attendance: ' . json_encode([$student_id, $class_id, $attendance_date, $status]));
        sendErrorResponse('Failed to record attendance', 500);
        exit;
    }
}

function updateAttendance() {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid attendance ID', 400);
        exit;
    }

    // Accept fields coming from the frontend form
    $student_id = intval($_POST['student_id'] ?? 0);
    $class_id = intval($_POST['class_id'] ?? 0);
    $attendance_date = sanitizeInput($_POST['attendance_date'] ?? null);
    $status = sanitizeInput($_POST['status'] ?? null);
    $notes = sanitizeInput($_POST['notes'] ?? null);

    // Validate status if provided
    if ($status) {
        $valid_statuses = ['حاضر', 'غائب', 'متأخر', 'بإذن'];
        if (!in_array($status, $valid_statuses)) {
            sendErrorResponse('Invalid attendance status', 400);
            exit;
        }
    }

    // Build update query
    $query = "UPDATE attendance SET student_id = ?, class_id = ?, attendance_date = ?, status = ?, notes = ? WHERE id = ?";
    $params = [$student_id ?: null, $class_id ?: null, $attendance_date ?: null, $status ?: null, $notes ?: null, $id];

    error_log('Attendance.update params: ' . json_encode($params));
    $stmt = executeQuery($query, $params);

    if ($stmt) {
        $affected = getAffectedRows($stmt);
        error_log('Attendance.update affected rows: ' . $affected);
        // Return updated attendance so frontend can refresh UI
        $updated = fetchOne('SELECT a.*, s.full_name as student_name, c.name as class_name FROM attendance a LEFT JOIN students s ON a.student_id = s.id LEFT JOIN classes c ON a.class_id = c.id WHERE a.id = ? LIMIT 1', [$id]);
        logAuditAction('UPDATE', 'attendance', $id, null, ['updated' => $updated]);
        sendSuccessResponse($updated, 'Attendance updated successfully');
        exit;
    }
    sendErrorResponse('Failed to update attendance', 500);
}

function deleteAttendance() {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid attendance ID', 400);
        exit;
    }

    $query = "DELETE FROM attendance WHERE id = ?";
    $stmt = executeQuery($query, [$id]);

    if ($stmt && getAffectedRows($stmt) > 0) {
        logAuditAction('DELETE', 'attendance', $id);
        sendSuccessResponse([], 'Attendance deleted successfully');
        exit;
    } else {
        sendErrorResponse('Failed to delete attendance', 500);
        exit;
    }
}

function getAttendance() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid attendance ID', 400);
        exit;
    }

    $query = "SELECT a.*, s.full_name as student_name, c.name as class_name FROM attendance a LEFT JOIN students s ON a.student_id = s.id LEFT JOIN classes c ON a.class_id = c.id WHERE a.id = ? LIMIT 1";
    $attendance = fetchOne($query, [$id]);

    if ($attendance) {
        sendSuccessResponse($attendance);
        exit;
    } else {
        sendErrorResponse('Attendance not found', 404);
        exit;
    }
}

function listAttendances() {
    $query = "SELECT a.*, s.full_name as student_name, c.name as class_name FROM attendance a LEFT JOIN students s ON a.student_id = s.id LEFT JOIN classes c ON a.class_id = c.id ORDER BY a.attendance_date DESC";
    $attendances = fetchAll($query);
    sendSuccessResponse($attendances);
    exit;
}
