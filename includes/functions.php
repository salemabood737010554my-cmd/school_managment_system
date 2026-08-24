<?php
/**
 * School Management System - Helper Functions
 * Security, validation, and utility functions
 */

// Ensure PHP errors are not printed to output (which would break JSON responses)
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Start output buffering to capture any accidental HTML/notices
if (function_exists('ob_start') && !ob_get_level()) {
    ob_start();
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once __DIR__ . '/../config/database.php';

/**
 * Hash password securely
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Sanitize input to prevent XSS
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic validation)
 */
function validatePhone($phone) {
    return preg_match('/^[0-9\s\-\+\(\)]+$/', $phone) && strlen(preg_replace('/[^0-9]/', '', $phone)) >= 7;
}

/**
 * Generate unique student ID
 */
function generateStudentId() {
    $prefix = 'STU';
    $timestamp = time();
    $random = rand(1000, 9999);
    return $prefix . $timestamp . $random;
}

/**
 * Generate unique invoice number
 */
function generateInvoiceNumber() {
    $prefix = 'INV';
    $date = date('Ymd');
    $random = rand(10000, 99999);
    return $prefix . $date . $random;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $query = "SELECT u.*, r.name as role_name FROM users u 
              LEFT JOIN roles r ON u.role_id = r.id 
              WHERE u.id = ?";
    return fetchOne($query, [getCurrentUserId()]);
}

/**
 * Check user permission
 */
function hasPermission($requiredRole) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = getCurrentUserRole();
    $allowedRoles = is_array($requiredRole) ? $requiredRole : [$requiredRole];
    
    return in_array($userRole, $allowedRoles);
}

/**
 * Redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /school_management_system/pages/login.php');
        exit;
    }
}

/**
 * Redirect if not authorized
 */
function requireRole($roles) {
    requireLogin();
    
    if (!hasPermission($roles)) {
        http_response_code(403);
        die('Access Denied: You do not have permission to access this page.');
    }
}

/**
 * Log user action for audit trail
 */
function logAuditAction($action, $tableName, $recordId, $oldValues = null, $newValues = null) {
    $userId = getCurrentUserId();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $query = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        $userId,
        $action,
        $tableName,
        $recordId,
        $oldValues ? json_encode($oldValues) : null,
        $newValues ? json_encode($newValues) : null,
        $ipAddress,
        $userAgent
    ];
    
    executeQuery($query, $params);
}

/**
 * Format date to display format
 */
function formatDate($date, $format = 'Y-m-d') {
    if (empty($date)) {
        return '';
    }
    try {
        $dateObj = new DateTime($date);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return '';
    }
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return number_format($amount, 2, '.', ',');
}

/**
 * Get age from date of birth
 */
function calculateAge($dateOfBirth) {
    try {
        $birthDate = new DateTime($dateOfBirth);
        $today = new DateTime();
        $age = $today->diff($birthDate);
        return $age->y;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Get attendance status badge class
 */
function getStatusBadgeClass($status) {
    $classes = [
        'scheduled' => 'badge-info',
        'completed' => 'badge-success',
        'cancelled' => 'badge-danger',
        'no-show' => 'badge-warning',
        'pending' => 'badge-warning',
        'in_progress' => 'badge-info',
        'paid' => 'badge-success',
        'partially_paid' => 'badge-warning',
        'draft' => 'badge-secondary',
        'issued' => 'badge-info',
        'admitted' => 'badge-info',
        'discharged' => 'badge-success',
        'transferred' => 'badge-warning',
        // School invoice statuses (Arabic)
        'مسودة' => 'badge-secondary',
        'صادرة' => 'badge-info',
        'مدفوعة' => 'badge-success',
        'مدفوعة_جزئياً' => 'badge-warning',
        'ملغاة' => 'badge-danger',
        'مؤجلة' => 'badge-warning'
    ];
    
    return $classes[$status] ?? 'badge-secondary';
}

/**
 * Get attendance status label in Arabic
 */
function getStatusLabel($status) {
    $labels = [
        'scheduled' => 'مجدول',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغى',
        'no-show' => 'لم يحضر',
        'pending' => 'قيد الانتظار',
        'in_progress' => 'قيد المعالجة',
        'paid' => 'مدفوع',
        'partially_paid' => 'مدفوع جزئياً',
        'draft' => 'مسودة',
        'issued' => 'صادر',
        'admitted' => 'مقبول',
        'discharged' => 'مخرج',
        'transferred' => 'محول',
        'active' => 'نشط',
        'inactive' => 'غير نشط',
        // School invoice statuses (Arabic)
        'مسودة' => 'مسودة',
        'صادرة' => 'صادرة',
        'مدفوعة' => 'مدفوعة',
        'مدفوعة_جزئياً' => 'مدفوعة جزئياً',
        'ملغاة' => 'ملغاة'
    ];
    
    return $labels[$status] ?? $status;
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token = null) {
    // Accept token explicitly provided, or look in POST/GET params or headers
    if (is_null($token) || $token === '') {
        // Prefer POST
        $token = $_POST['csrf_token'] ?? $token;
        // Then GET
        if (empty($token)) $token = $_GET['csrf_token'] ?? $token;
        // Then HTTP header X-CSRF-Token
        if (empty($token)) {
            $hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_SERVER['HTTP_X_REQUESTED_TOKEN'] ?? $_SERVER['HTTP_X_CSRF'] ?? null;
            if (!empty($hdr)) $token = $hdr;
        }
    }

    if (empty($_SESSION['csrf_token']) || empty($token)) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get class schedule availability
 */
function getClassScheduleAvailability($classId, $date) {
    $query = "SELECT * FROM attendance 
              WHERE class_id = ? AND attendance_date = ? 
              ORDER BY attendance_date";
    
    return fetchAll($query, [$classId, $date]);
}

/**
 * Get library book stock status
 */
function getLibraryBookStockStatus($bookId) {
    $query = "SELECT available_copies, reorder_level FROM library_books WHERE id = ?";
    $book = fetchOne($query, [$bookId]);
    
    if (!$book) {
        return 'unknown';
    }
    
    if ($book['available_copies'] <= 0) {
        return 'out_of_stock';
    } elseif ($book['available_copies'] <= $book['reorder_level']) {
        return 'low_stock';
    } else {
        return 'in_stock';
    }
}

/**
 * Calculate invoice total
 */
function calculateInvoiceTotal($invoiceId) {
    $query = "SELECT SUM(total_price) as subtotal FROM invoice_items WHERE invoice_id = ?";
    $result = fetchOne($query, [$invoiceId]);
    
    $subtotal = $result['subtotal'] ?? 0;
    $tax = $subtotal * 0.15; // 15% tax
    $total = $subtotal + $tax;
    
    return [
        'subtotal' => $subtotal,
        'tax' => $tax,
        'total' => $total
    ];
}

/**
 * Get student's enrollment information
 */
function getStudentEnrollments($studentId) {
    $query = "SELECT e.*, c.name as class_name 
              FROM enrollments e
              LEFT JOIN classes c ON e.class_id = c.id
              WHERE e.student_id = ? AND e.status = 'مسجل'
              ORDER BY e.enrollment_date DESC";
    
    return fetchAll($query, [$studentId]);
}

/**
 * Get student's academic records
 */
function getStudentAcademicRecords($studentId, $limit = 50) {
    $query = "SELECT * FROM academic_records 
              WHERE student_id = ? 
              ORDER BY created_at DESC 
              LIMIT ?";
    
    return fetchAll($query, [$studentId, $limit]);
}

/**
 * Get class statistics
 */
function getClassStats($classId) {
    $stats = [];
    
    // Total teachers
    $query = "SELECT COUNT(*) as count FROM teachers WHERE class_id = ?";
    $stats['total_teachers'] = fetchOne($query, [$classId])['count'] ?? 0;
    
    // Total classrooms
    $query = "SELECT COUNT(*) as count FROM classrooms WHERE class_id = ?";
    $stats['total_classrooms'] = fetchOne($query, [$classId])['count'] ?? 0;
    
    // Available classrooms
    $query = "SELECT COUNT(*) as count FROM classrooms WHERE class_id = ? AND is_available = 1";
    $stats['available_classrooms'] = fetchOne($query, [$classId])['count'] ?? 0;
    
    // Enrolled students
    $query = "SELECT COUNT(*) as count FROM enrollments 
              WHERE class_id = ? AND status = 'مسجل'";
    $stats['enrolled_students'] = fetchOne($query, [$classId])['count'] ?? 0;
    
    return $stats;
}

