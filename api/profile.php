<?php
require_once __DIR__ . '/../includes/api_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjaxRequest() || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    sendErrorResponse('CSRF token validation failed', 403);
}
if (!isLoggedIn()) sendErrorResponse('Unauthorized', 401);

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

switch ($action) {
    case 'update':
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        
        if (empty($full_name) || empty($email)) {
            sendErrorResponse('Missing required fields', 400);
        }
        
        $query = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
        $stmt = executeQuery($query, [$full_name, $email, $user_id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'users', $user_id, null, ['action' => 'profile_update']);
            sendSuccessResponse([], 'Profile updated successfully');
        } else {
            sendErrorResponse('Failed to update profile', 500);
        }
        break;
    
    case 'change-password':
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        
        if (empty($current_password) || empty($new_password)) {
            sendErrorResponse('Missing required fields', 400);
        }
        
        // Get current password hash
        $user = fetchOne("SELECT password_hash FROM users WHERE id = ?", [$user_id]);
        
        // Verify current password
        if (!password_verify($current_password, $user['password_hash'])) {
            sendErrorResponse('Current password is incorrect', 400);
        }
        
        // Update password
        $new_password_hash = hashPassword($new_password);
        $query = "UPDATE users SET password_hash = ? WHERE id = ?";
        $stmt = executeQuery($query, [$new_password_hash, $user_id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'users', $user_id, null, ['action' => 'password_change']);
            sendSuccessResponse([], 'Password changed successfully');
        } else {
            sendErrorResponse('Failed to change password', 500);
        }
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
