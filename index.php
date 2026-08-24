<?php
/**
 * School Management System - Main Index
 * Redirect to login or dashboard
 */

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /school_management_system1/pages/dashboard.php');
} else {
    header('Location: /school_management_system1/pages/login.php');
}
exit;
?>
