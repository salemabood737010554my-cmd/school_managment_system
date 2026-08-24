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
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $role_id = intval($_POST['role_id'] ?? 0);
        $class_id = intval($_POST['class_id'] ?? 0);
        $employee_id = sanitizeInput($_POST['employee_id'] ?? '');
        $subject_specialization = sanitizeInput($_POST['subject_specialization'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $working_hours = sanitizeInput($_POST['working_hours'] ?? '');
        $employment_date = sanitizeInput($_POST['employment_date'] ?? '');
        
        if (empty($full_name) || empty($email) || $role_id <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }
        
        // Ensure email provided and valid
        if (!validateEmail($email)) {
            sendErrorResponse('Invalid email address', 400);
        }

        // Ensure role exists
        $roleExists = fetchOne('SELECT id, name FROM roles WHERE id = ?', [$role_id]);
        if (!$roleExists) {
            sendErrorResponse('Invalid role', 400);
        }

        // Ensure class exists if provided
        if ($class_id > 0) {
            $classExists = fetchOne('SELECT id FROM classes WHERE id = ?', [$class_id]);
            if (!$classExists) {
                sendErrorResponse('Invalid class', 400);
            }
        }

        // Create or reuse user account: if a user with this email exists, link to it instead
        $existingUser = fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existingUser) {
            $userId = $existingUser['id'];
        } else {
            // Generate unique username
            $baseUsername = strtolower(preg_replace('/[^a-z0-9\.]/i', '.', str_replace(' ', '.', $full_name)));
            $username = $baseUsername;
            $i = 1;
            while (fetchOne('SELECT id FROM users WHERE username = ?', [$username])) {
                $username = $baseUsername . $i;
                $i++;
            }

            $password_hash = password_hash(bin2hex(random_bytes(4)), PASSWORD_BCRYPT);
            $userQuery = "INSERT INTO users (username, password_hash, full_name, email, role_id, is_active) VALUES (?, ?, ?, ?, ?, 1)";
            $userStmt = executeQuery($userQuery, [$username, $password_hash, $full_name, $email, $role_id]);

            if ($userStmt) {
                $userId = getLastInsertId();
            } else {
                error_log('Failed to create user for teacher: ' . $email);
                sendErrorResponse('Failed to create associated user account', 500);
            }
        }

        // Create teacher record (ensure not duplicate)
        $existsTeacher = fetchOne('SELECT id FROM teachers WHERE user_id = ?', [$userId]);
        if ($existsTeacher) {
            sendErrorResponse('Teacher record already exists for this user', 400);
        }

        $teacherQuery = "INSERT INTO teachers (user_id, class_id, employee_id, subject_specialization, phone, working_hours, employment_date) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $teacherStmt = executeQuery($teacherQuery, [$userId, $class_id ?: null, $employee_id ?: null, $subject_specialization ?: null, $phone ?: null, $working_hours ?: null, $employment_date ?: null]);

        if ($teacherStmt) {
            $teacherId = getLastInsertId();
            logAuditAction('INSERT', 'teachers', $teacherId, null, ['full_name' => $full_name, 'user_id' => $userId]);
            sendSuccessResponse(['id' => $teacherId, 'user_id' => $userId], 'Teacher added successfully');
        } else {
            error_log('Failed to insert teacher record for user_id: ' . $userId . ' class: ' . ($class_id ?? 'NULL'));
            sendErrorResponse('Failed to add teacher', 500);
        }
        break;
    
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        $query = "DELETE FROM teachers WHERE id = ?";
        $stmt = executeQuery($query, [$id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('DELETE', 'teachers', $id);
            sendSuccessResponse([], 'Teacher deleted successfully');
        } else {
            sendErrorResponse('Failed to delete teacher', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $teacherRow = fetchOne('SELECT t.*, u.full_name, u.email, u.role_id FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.id = ?', [$id]);
        if ($teacherRow) sendSuccessResponse($teacherRow);
        sendErrorResponse('Teacher not found', 404);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $role_id = intval($_POST['role_id'] ?? 0);
        $class_id = intval($_POST['class_id'] ?? 0);
        $employee_id = sanitizeInput($_POST['employee_id'] ?? '');
        $subject_specialization = sanitizeInput($_POST['subject_specialization'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $working_hours = sanitizeInput($_POST['working_hours'] ?? '');
        $employment_date = sanitizeInput($_POST['employment_date'] ?? '');

        if (empty($full_name) || empty($email) || $role_id <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }

        // Update associated user
        $userIdRow = fetchOne('SELECT user_id FROM teachers WHERE id = ?', [$id]);
        if (!$userIdRow) sendErrorResponse('Teacher record not found', 404);
        $userId = $userIdRow['user_id'];

        // Check unique email
        $existing = fetchOne('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $userId]);
        if ($existing) sendErrorResponse('Email already in use', 400);

        $userUpdate = executeQuery('UPDATE users SET full_name = ?, email = ?, role_id = ? WHERE id = ?', [$full_name, $email, $role_id, $userId]);
        $teacherUpdate = executeQuery('UPDATE teachers SET class_id = ?, employee_id = ?, subject_specialization = ?, phone = ?, working_hours = ?, employment_date = ? WHERE id = ?', [$class_id ?: null, $employee_id ?: null, $subject_specialization ?: null, $phone ?: null, $working_hours ?: null, $employment_date ?: null, $id]);

        if ($userUpdate && $teacherUpdate) {
            logAuditAction('UPDATE', 'teachers', $id, null, ['full_name' => $full_name]);
            sendSuccessResponse([], 'Teacher updated successfully');
        }
        sendErrorResponse('Failed to update teacher', 500);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
