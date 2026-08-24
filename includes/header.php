<?php
/**
 * School Management System - Header Template
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /school_management_system1/pages/login.php');
    exit;
}

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="نظام إدارة المدرسة - School Management System">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(generateCSRFToken()); ?>">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?>نظام إدارة المدرسة</title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="/school_management_system1/assets/css/style.css">
    <link rel="icon" type="image/x-icon" href="/school_management_system1/assets/images/favicon.ico">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- All styles are now in external stylesheet -->
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-brand" style="display: flex; align-items: center; gap: 12px; font-size: 1.3rem; font-weight: 700;">
            <i class="fas fa-school" style="font-size: 2rem;"></i>
            <span>نظام إدارة المدرسة</span>
        </div>
        
        <div class="navbar-menu">
            <!-- Dashboard Link -->
            <a href="/school_management_system1/pages/dashboard.php" class="nav-link" title="لوحة التحكم">
                <i class="fas fa-chart-line"></i>
            </a>
            
            <!-- Students & Academic Group -->
            <button class="nav-group-btn" data-group="academic" title="الطلاب والشؤون الأكاديمية">
                <i class="fas fa-graduation-cap"></i>
            </button>
            
            <!-- School Management Group -->
            <button class="nav-group-btn" data-group="school" title="إدارة المدرسة">
                <i class="fas fa-school"></i>
            </button>
            
            <!-- Library Group -->
            <button class="nav-group-btn" data-group="library" title="المكتبة">
                <i class="fas fa-book"></i>
            </button>
            
            <!-- Finance Group -->
            <button class="nav-group-btn" data-group="finance" title="المالية">
                <i class="fas fa-money-bill-wave"></i>
            </button>
            
            <!-- Admin Group -->
            <?php if (isset($_SESSION['user_role']) && (strtolower($_SESSION['user_role']) === 'admin' || $_SESSION['role_id'] == 1)): ?>
            <button class="nav-group-btn" data-group="admin" title="الإدارة">
                <i class="fas fa-cog"></i>
            </button>
            <?php endif; ?>
            
            <!-- User Menu -->
            <button type="button" class="nav-group-btn user-menu-toggle" id="userMenuBtn" style="margin-left: auto;" title="<?php echo htmlspecialchars($_SESSION['full_name'] ?? 'المستخدم'); ?>">
                <i class="fas fa-user-circle"></i>
            </button>
        </div>
    </nav>
    
    <!-- User Menu Dropdown -->
    <div id="user-menu" class="nav-group">
        <a href="/school_management_system1/pages/profile.php">
            <i class="fas fa-id-card"></i> الملف الشخصي
        </a>
        <a href="/school_management_system1/pages/logout.php" style="color: #ef4444;">
            <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
        </a>
    </div>

    <!-- Sidebar -->
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="/school_management_system1/pages/dashboard.php" class="sidebar-link"><i class="fas fa-chart-line"></i> لوحة التحكم</a></li>
            <li><a href="/school_management_system1/pages/students.php" class="sidebar-link"><i class="fas fa-user-graduate"></i> إدارة الطلاب</a></li>
            <li><a href="/school_management_system1/pages/attendance.php" class="sidebar-link"><i class="fas fa-calendar-check"></i> الحضور والغياب</a></li>
            <li><a href="/school_management_system1/pages/teachers.php" class="sidebar-link"><i class="fas fa-chalkboard-user"></i> المعلمون والموظفون</a></li>
            <li><a href="/school_management_system1/pages/classes.php" class="sidebar-link"><i class="fas fa-door-open"></i> الفصول الدراسية</a></li>
            <li><a href="/school_management_system1/pages/classrooms.php" class="sidebar-link"><i class="fas fa-chalkboard"></i> الفصول (الموقع)</a></li>
            <li><a href="/school_management_system1/pages/exams-grades.php" class="sidebar-link"><i class="fas fa-pencil"></i> الاختبارات والدرجات</a></li>
            <li><a href="/school_management_system1/pages/library-books.php" class="sidebar-link"><i class="fas fa-book-bookmark"></i> إدارة كتب المكتبة</a></li>
            <li><a href="/school_management_system1/pages/book-loans.php" class="sidebar-link"><i class="fas fa-book-open"></i> إعارة الكتب</a></li>
            <li><a href="/school_management_system1/pages/invoices.php" class="sidebar-link"><i class="fas fa-receipt"></i> الفواتير</a></li>
            <li><a href="/school_management_system1/pages/reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> التقارير</a></li>
            
            <?php if (isset($_SESSION['user_role']) && (strtolower($_SESSION['user_role']) === 'admin' || $_SESSION['role_id'] == 1)): ?>
            <li><a href="/school_management_system1/pages/audit-logs.php" class="sidebar-link"><i class="fas fa-history"></i> سجلات التدقيق</a></li>
            <li><a href="/school_management_system1/pages/users.php" class="sidebar-link"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
            <?php endif; ?>
        </ul>
    </aside>

    <!-- Navigation Groups (Hidden by default, shown on click) -->
    <div id="academic-group" class="nav-group">
        <a href="/school_management_system1/pages/students.php"><i class="fas fa-user-graduate"></i> إدارة الطلاب</a>
        <a href="/school_management_system1/pages/attendance.php"><i class="fas fa-calendar-check"></i> الحضور والغياب</a>
        <a href="/school_management_system1/pages/exams-grades.php"><i class="fas fa-pencil"></i> الاختبارات والدرجات</a>
    </div>
    
    <div id="school-group" class="nav-group">
        <a href="/school_management_system1/pages/teachers.php"><i class="fas fa-chalkboard-user"></i> المعلمون والموظفون</a>
        <a href="/school_management_system1/pages/classes.php"><i class="fas fa-door-open"></i> الفصول الدراسية</a>
        <a href="/school_management_system1/pages/classrooms.php"><i class="fas fa-chalkboard"></i> الفصول (الموقع)</a>
    </div>
    
    <div id="library-group" class="nav-group">
        <a href="/school_management_system1/pages/library-books.php"><i class="fas fa-book-bookmark"></i> إدارة كتب المكتبة</a>
        <a href="/school_management_system1/pages/book-loans.php"><i class="fas fa-book-open"></i> إعارة الكتب</a>
    </div>
    
    <div id="finance-group" class="nav-group">
        <a href="/school_management_system1/pages/invoices.php"><i class="fas fa-receipt"></i> الفواتير</a>
        <a href="/school_management_system1/pages/reports.php"><i class="fas fa-chart-bar"></i> التقارير</a>
    </div>
    
    <div id="admin-group" class="nav-group">
        <a href="/school_management_system1/pages/users.php"><i class="fas fa-users"></i> إدارة المستخدمين</a>
        <a href="/school_management_system1/pages/audit-logs.php"><i class="fas fa-history"></i> سجلات التدقيق</a>
    </div>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Notification Container -->
        <div id="notification-container"></div>

