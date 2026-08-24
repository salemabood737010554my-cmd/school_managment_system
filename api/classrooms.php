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
        $class_id = intval($_POST['class_id'] ?? 0);
        $room_number = sanitizeInput($_POST['room_number'] ?? '');
        $room_type = sanitizeInput($_POST['room_type'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if ($class_id <= 0 || empty($room_number) || empty($room_type) || $capacity <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }

        $query = "INSERT INTO classrooms (class_id, room_number, room_type, capacity, notes, is_available) VALUES (?, ?, ?, ?, ?, 1)";
        $stmt = executeQuery($query, [$class_id, $room_number, $room_type, $capacity, $notes]);
        
        if ($stmt) {
            $classroomId = getLastInsertId();
            logAuditAction('INSERT', 'classrooms', $classroomId, null, ['room_number' => $room_number]);
            sendSuccessResponse(['id' => $classroomId], 'Classroom added successfully');
        } else {
            sendErrorResponse('Failed to add classroom', 500);
        }
        break;
    
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        $query = "DELETE FROM classrooms WHERE id = ?";
        $stmt = executeQuery($query, [$id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('DELETE', 'classrooms', $id);
            sendSuccessResponse([], 'Classroom deleted successfully');
        } else {
            sendErrorResponse('Failed to delete classroom', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $classroom = fetchOne('SELECT cr.*, c.name as class_name FROM classrooms cr LEFT JOIN classes c ON cr.class_id = c.id WHERE cr.id = ?', [$id]);
        if ($classroom) sendSuccessResponse($classroom);
        sendErrorResponse('Classroom not found', 404);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $class_id = intval($_POST['class_id'] ?? 0);
        $room_number = sanitizeInput($_POST['room_number'] ?? '');
        $room_type = sanitizeInput($_POST['room_type'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');

        if ($class_id <= 0 || empty($room_number) || empty($room_type) || $capacity <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }

        $stmt = executeQuery('UPDATE classrooms SET class_id = ?, room_number = ?, room_type = ?, capacity = ?, notes = ? WHERE id = ?', [$class_id, $room_number, $room_type, $capacity, $notes, $id]);
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'classrooms', $id, null, ['room_number' => $room_number]);
            sendSuccessResponse([], 'Classroom updated successfully');
        }
        sendErrorResponse('Failed to update classroom', 500);
        break;

    case 'list':
        $rows = fetchAll('SELECT cr.*, c.name as class_name FROM classrooms cr LEFT JOIN classes c ON cr.class_id = c.id ORDER BY cr.room_number ASC');
        sendSuccessResponse($rows);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
