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
        if (strtolower($_SESSION['user_role'] ?? '') !== 'admin' && $_SESSION['role_id'] != 1) sendErrorResponse('Forbidden', 403);
        
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $role_id = intval($_POST['role_id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($username) || empty($email) || empty($password) || $role_id <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }
        
        // Check if username exists
        $existing = fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            sendErrorResponse('Username already exists', 400);
        }
        
        $password_hash = hashPassword($password);
        $query = "INSERT INTO users (username, email, full_name, password_hash, role_id, is_active) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = executeQuery($query, [$username, $email, $full_name, $password_hash, $role_id, $is_active]);
        
        if ($stmt) {
            logAuditAction('INSERT', 'users', getLastInsertId(), null, ['username' => $username]);
            sendSuccessResponse(['id' => getLastInsertId()], 'User created successfully');
        } else {
            sendErrorResponse('Failed to create user', 500);
        }
        break;
    
    case 'delete':
        if (strtolower($_SESSION['user_role'] ?? '') !== 'admin' && $_SESSION['role_id'] != 1) sendErrorResponse('Forbidden', 403);
        
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = executeQuery($query, [$id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('DELETE', 'users', $id);
            sendSuccessResponse([], 'User deleted successfully');
        } else {
            sendErrorResponse('Failed to delete user', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $user = fetchOne('SELECT id, username, email, full_name, role_id, is_active FROM users WHERE id = ?', [$id]);
        if ($user) sendSuccessResponse($user);
        sendErrorResponse('User not found', 404);
        break;

    case 'update':
        if (strtolower($_SESSION['user_role'] ?? '') !== 'admin' && $_SESSION['role_id'] != 1) sendErrorResponse('Forbidden', 403);

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $role_id = intval($_POST['role_id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($username) || empty($email) || $role_id <= 0) sendErrorResponse('Missing required fields', 400);

        // Check uniqueness of username/email excluding current user
        $existing = fetchOne('SELECT id FROM users WHERE username = ? AND id != ?', [$username, $id]);
        if ($existing) sendErrorResponse('Username already exists', 400);

        $existingEmail = fetchOne('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $id]);
        if ($existingEmail) sendErrorResponse('Email already exists', 400);

        $query = 'UPDATE users SET username = ?, email = ?, full_name = ?, role_id = ?, is_active = ? WHERE id = ?';
        $stmt = executeQuery($query, [$username, $email, $full_name, $role_id, $is_active, $id]);
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'users', $id, null, ['username' => $username]);
            sendSuccessResponse([], 'User updated successfully');
        }
        sendErrorResponse('Failed to update user', 500);
        break;
    
    case 'reset-password':
        if (strtolower($_SESSION['user_role'] ?? '') !== 'admin' && $_SESSION['role_id'] != 1) sendErrorResponse('Forbidden', 403);
        
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        $default_password = 'default123';
        $password_hash = hashPassword($default_password);
        
        $query = "UPDATE users SET password_hash = ? WHERE id = ?";
        $stmt = executeQuery($query, [$password_hash, $id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'users', $id, null, ['action' => 'password_reset']);
            sendSuccessResponse([], 'Password reset successfully');
        } else {
            sendErrorResponse('Failed to reset password', 500);
        }
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
