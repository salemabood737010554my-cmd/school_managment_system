<?php
require_once __DIR__ . '/../includes/api_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjaxRequest() || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    sendErrorResponse('CSRF token validation failed', 403);
}
if (!isLoggedIn()) sendErrorResponse('Unauthorized', 401);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $student_id = intval($_POST['student_id'] ?? 0);
        $exam_name = sanitizeInput($_POST['exam_name'] ?? '');
        $teacher_id = intval($_POST['teacher_id'] ?? 0);
        $exam_date = sanitizeInput($_POST['exam_date'] ?? '');
        $grade = intval($_POST['grade'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? 'مجدول');
        $notes = sanitizeInput($_POST['notes'] ?? '');

        if ($student_id <= 0 || empty($exam_name)) {
            sendErrorResponse('Missing required fields', 400);
        }

        $query = "INSERT INTO exams_grades (student_id, teacher_id, exam_name, exam_date, grade, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = executeQuery($query, [$student_id, ($teacher_id > 0 ? $teacher_id : null), $exam_name, (!empty($exam_date) ? $exam_date : null), ($grade > 0 ? $grade : 0), $status, $notes]);

        if ($stmt) {
            $examId = getLastInsertId();
            error_log('Exam added successfully with ID: ' . $examId);
            logAuditAction('INSERT', 'exams_grades', $examId, null, ['exam_name' => $exam_name]);
            sendSuccessResponse(['id' => $examId], 'Exam added successfully');
        } else {
            error_log('Failed to add exam. Query: ' . $query);
            sendErrorResponse('Failed to add exam', 500);
        }
        break;
    
    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $student_id = intval($_POST['student_id'] ?? 0);
        $exam_name = sanitizeInput($_POST['exam_name'] ?? null);
        $teacher_id = intval($_POST['teacher_id'] ?? 0);
        $exam_date = sanitizeInput($_POST['exam_date'] ?? null);
        $grade = intval($_POST['grade'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? null);
        $notes = sanitizeInput($_POST['notes'] ?? null);

        $fields = [];
        $params = [];

        if ($student_id > 0) { $fields[] = 'student_id = ?'; $params[] = $student_id; }
        if (!is_null($exam_name)) { $fields[] = 'exam_name = ?'; $params[] = $exam_name; }
        if ($teacher_id > 0) { $fields[] = 'teacher_id = ?'; $params[] = $teacher_id; }
        if (!is_null($exam_date)) { $fields[] = 'exam_date = ?'; $params[] = $exam_date; }
        if ($grade >= 0) { $fields[] = 'grade = ?'; $params[] = $grade; }
        if (!is_null($status)) { $fields[] = 'status = ?'; $params[] = $status; }
        if (!is_null($notes)) { $fields[] = 'notes = ?'; $params[] = $notes; }

        if (empty($fields)) {
            sendErrorResponse('No updatable fields provided', 400);
        }

        $params[] = $id;
        $query = 'UPDATE exams_grades SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = executeQuery($query, $params);

        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'exams_grades', $id, null, ['updated_fields' => $fields]);
            sendSuccessResponse([], 'Exam updated successfully');
        }
        sendErrorResponse('Failed to update exam', 500);
        break;
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        // Check existence
        $row = fetchOne('SELECT * FROM exams_grades WHERE id = ?', [$id]);
        if (!$row) sendErrorResponse('Exam not found', 404);

        // Delete safely (transaction) and audit
        global $pdo;
        try {
            $pdo->beginTransaction();

            $del = executeQuery('DELETE FROM exams_grades WHERE id = ?', [$id]);
            if (!$del || getAffectedRows($del) === 0) {
                $pdo->rollBack();
                sendErrorResponse('Failed to delete exam', 500);
            }

            logAuditAction('DELETE', 'exams_grades', $id, $row, null);
            $pdo->commit();
            sendSuccessResponse([], 'Exam deleted successfully');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Error deleting exam: ' . $e->getMessage());
            sendErrorResponse('Failed to delete exam', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $row = fetchOne('SELECT eg.*, s.full_name as student_name, COALESCE(u.full_name, \'\') as teacher_name FROM exams_grades eg LEFT JOIN students s ON eg.student_id = s.id LEFT JOIN teachers t ON eg.teacher_id = t.id LEFT JOIN users u ON t.user_id = u.id WHERE eg.id = ?', [$id]);
        if ($row) sendSuccessResponse($row);
        error_log('Exam not found with ID: ' . $id);
        sendErrorResponse('Exam not found', 404);
        break;

    case 'list':
        $rows = fetchAll('SELECT eg.*, s.full_name as student_name, COALESCE(u.full_name, \'\') as teacher_name FROM exams_grades eg LEFT JOIN students s ON eg.student_id = s.id LEFT JOIN teachers t ON eg.teacher_id = t.id LEFT JOIN users u ON t.user_id = u.id ORDER BY eg.exam_date DESC');
        sendSuccessResponse($rows);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
