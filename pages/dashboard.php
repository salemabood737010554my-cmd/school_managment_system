<?php
/**
 * School Management System - Dashboard Page
 */

$page_title = 'لوحة التحكم';
require_once __DIR__ . '/../includes/header.php';

// Get statistics
$studentsCount = fetchOne("SELECT COUNT(*) as count FROM students")['count'] ?? 0;
$attendanceCount = fetchOne("SELECT COUNT(*) as count FROM attendance WHERE attendance_date = CURDATE()")['count'] ?? 0;
$teacherCount = fetchOne("SELECT COUNT(*) as count FROM teachers")['count'] ?? 0;
$classCount = fetchOne("SELECT COUNT(*) as count FROM classes")['count'] ?? 0;
$enrolledStudents = fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'مسجل'")['count'] ?? 0;
$pendingExams = fetchOne("SELECT COUNT(*) as count FROM exams_grades WHERE status = 'مجدول'")['count'] ?? 0;
$lowStockBooks = fetchOne("SELECT COUNT(*) as count FROM library_books WHERE available_copies <= reorder_level")['count'] ?? 0;
$totalRevenue = fetchOne("SELECT SUM(total_amount) as total FROM invoices WHERE status = 'مدفوعة'")['total'] ?? 0;

// Get recent attendance records
$recentAttendances = fetchAll(
    "SELECT a.*, s.full_name as student_name, c.name as class_name 
     FROM attendance a
     JOIN students s ON a.student_id = s.id
     JOIN classes c ON a.class_id = c.id
     WHERE a.attendance_date >= CURDATE()
     ORDER BY a.attendance_date DESC
     LIMIT 5"
);

// Get recent students
$recentStudents = fetchAll(
    "SELECT * FROM students ORDER BY created_at DESC LIMIT 5"
);
?>

<div class="container">
    <div style="margin-bottom: 2rem;">
        <h1>لوحة التحكم</h1>
        <p style="color: #6c757d;">مرحباً بك في نظام إدارة المدرسة</p>
    </div>

    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        
        <!-- Total Students -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الطلاب</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #1a6b5e;">
                            <?php echo number_format($studentsCount); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-graduation-cap"></i></div>
                </div>
            </div>
        </div>

        <!-- Today's Attendance -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الحضور اليوم</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #1a6b5e;">
                            <?php echo number_format($attendanceCount); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-calendar-check"></i></div>
                </div>
            </div>
        </div>

        <!-- Teachers Count -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عدد المعلمين</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #1a6b5e;">
                            <?php echo number_format($teacherCount); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-chalkboard-user"></i></div>
                </div>
            </div>
        </div>

        <!-- Classes Count -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عدد الفصول</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #1a6b5e;">
                            <?php echo number_format($classCount); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-door-open"></i></div>
                </div>
            </div>
        </div>

        <!-- Enrolled Students -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الطلاب المسجلين</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #dc3545;">
                            <?php echo number_format($enrolledStudents); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-user-check"></i></div>
                </div>
            </div>
        </div>

        <!-- Pending Exams -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الاختبارات المجدولة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #17a2b8;">
                            <?php echo number_format($pendingExams); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-pencil"></i></div>
                </div>
            </div>
        </div>

        <!-- Low Stock Books -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الكتب برصيد منخفض</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #fd7e14;">
                            <?php echo number_format($lowStockBooks); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-book"></i></div>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الإيرادات</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 1.5rem; color: #28a745;">
                            <?php echo formatCurrency($totalRevenue); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Attendances -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h4 style="margin: 0;">سجلات الحضور الأخيرة</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($recentAttendances)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>الطالب</th>
                            <th>الفصل</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttendances as $att): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($att['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($att['class_name']); ?></td>
                                <td><?php echo formatDate($att['attendance_date']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $att['status'] === 'حاضر' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars($att['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #6c757d; text-align: center;">لا توجد سجلات حضور</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Students -->
    <div class="card">
        <div class="card-header">
            <h4 style="margin: 0;">أحدث الطلاب المسجلين</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($recentStudents)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>رقم الطالب</th>
                            <th>الاسم</th>
                            <th>الجنس</th>
                            <th>رقم الهاتف</th>
                            <th>البريد الإلكتروني</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentStudents as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td>
                                    <a href="/school_management_system1/pages/student-details.php?id=<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['full_name']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($student['email'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #6c757d; text-align: center;">لا توجد بيانات طلاب</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
