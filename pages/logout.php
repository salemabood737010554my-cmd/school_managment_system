<?php
/**
 * Hospital Management System - Logout Page
 */

session_start();

// Log the logout action
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user_id'])) {
    $logQuery = "INSERT INTO audit_logs (user_id, action, table_name, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
    executeQuery($logQuery, [
        $_SESSION['user_id'],
        'LOGOUT',
        'users',
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: /school_management_system1/pages/login.php');
exit;
?>
