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
        $name = sanitizeInput($_POST['name'] ?? '');
        $grade_level = sanitizeInput($_POST['grade_level'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $location = sanitizeInput($_POST['location'] ?? '');
        
        if (empty($name)) sendErrorResponse('Missing required fields', 400);
        
        $query = "INSERT INTO classes (name, grade_level, description, location) VALUES (?, ?, ?, ?)";
        $stmt = executeQuery($query, [$name, $grade_level, $description, $location]);
        
        if ($stmt) {
            logAuditAction('INSERT', 'classes', getLastInsertId(), null, ['name' => $name]);
            sendSuccessResponse(['id' => getLastInsertId()], 'Class added successfully');
        } else {
            sendErrorResponse('Failed to add class', 500);
        }
        break;
    
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        $query = "DELETE FROM classes WHERE id = ?";
        $stmt = executeQuery($query, [$id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('DELETE', 'classes', $id);
            sendSuccessResponse([], 'Class deleted successfully');
        } else {
            sendErrorResponse('Failed to delete class', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $row = fetchOne('SELECT * FROM classes WHERE id = ?', [$id]);
        if ($row) sendSuccessResponse($row);
        sendErrorResponse('Class not found', 404);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $name = sanitizeInput($_POST['name'] ?? '');
        $grade_level = sanitizeInput($_POST['grade_level'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $location = sanitizeInput($_POST['location'] ?? '');

        if (empty($name)) sendErrorResponse('Missing required fields', 400);

        $stmt = executeQuery('UPDATE classes SET name = ?, grade_level = ?, description = ?, location = ? WHERE id = ?', [$name, $grade_level, $description, $location, $id]);
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'classes', $id, null, ['name' => $name]);
            sendSuccessResponse([], 'Class updated successfully');
        }
        sendErrorResponse('Failed to update class', 500);
        break;

    case 'list':
        $rows = fetchAll('SELECT * FROM classes ORDER BY name ASC');
        sendSuccessResponse($rows);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
