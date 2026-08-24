<?php
/**
 * School Management System - Reports and Analytics Page
 */

$page_title = 'التقارير والإحصائيات';
require_once __DIR__ . '/../includes/header.php';

// Get various statistics
$totalStudents = fetchOne("SELECT COUNT(*) as count FROM students")['count'] ?? 0;
$totalTeachers = fetchOne("SELECT COUNT(*) as count FROM teachers")['count'] ?? 0;
$totalClasses = fetchOne("SELECT COUNT(*) as count FROM classes")['count'] ?? 0;
$totalAttendances = fetchOne("SELECT COUNT(*) as count FROM attendance")['count'] ?? 0;
$presentAttendances = fetchOne("SELECT COUNT(*) as count FROM attendance WHERE status = 'حاضر'")['count'] ?? 0;
$totalBooks = fetchOne("SELECT COUNT(*) as count FROM library_books")['count'] ?? 0;
$availableBooks = fetchOne("SELECT SUM(available_copies) as total FROM library_books")['total'] ?? 0;
$totalRevenue = fetchOne("SELECT SUM(total_amount) as total FROM invoices WHERE status = 'مدفوعة'")['total'] ?? 0;
$totalLoans = fetchOne("SELECT COUNT(*) as count FROM book_loans")['count'] ?? 0;

// Get students by class
$studentsByClass = fetchAll(
    "SELECT c.name, COUNT(e.student_id) as count
     FROM classes c
     LEFT JOIN enrollments e ON c.id = e.class_id AND e.status = 'مسجل'
     GROUP BY c.id, c.name
     ORDER BY count DESC
     LIMIT 10"
);

// Get attendance by month
$attendanceByMonth = fetchAll(
    "SELECT DATE_FORMAT(attendance_date, '%Y-%m') as month, COUNT(*) as count
     FROM attendance
     WHERE attendance_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')
     ORDER BY month DESC"
);

// Get top borrowed books
$topBooks = fetchAll(
    "SELECT b.title, COUNT(l.id) as count
     FROM library_books b
     LEFT JOIN book_loans l ON b.id = l.book_id
     GROUP BY b.id, b.title
     ORDER BY count DESC
     LIMIT 10"
);
?>

<div class="container">
    <h1><i class="fas fa-chart-bar"></i> التقارير والإحصائيات</h1>

    <!-- Main Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الطلاب</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo number_format($totalStudents); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">�‍🎓</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي المعلمين</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #28a745;">
                            <?php echo number_format($totalTeachers); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">👨‍🏫</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الفصول</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #00a8e8;">
                            <?php echo number_format($totalClasses); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">�</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الحضور اليوم</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 1.5rem; color: #ffc107;">
                            <?php echo number_format($presentAttendances); ?> / <?php echo number_format($totalAttendances); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">✅</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الإيرادات</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 1.5rem; color: #28a745;">
                            <?php echo formatCurrency($totalRevenue); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">💰</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الإعارات</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo number_format($totalLoans); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">�</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Reports -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
        <!-- Top Borrowed Books Report -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin: 0;">أكثر الكتب استعارة</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($topBooks)): ?>
                    <table class="table" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>اسم الكتاب</th>
                                <th>عدد الإعارات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topBooks as $book): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><strong><?php echo $book['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #6c757d; text-align: center;">لا توجد بيانات</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Students by Class -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin: 0;">الطلاب حسب الفصل</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($studentsByClass)): ?>
                    <table class="table" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>اسم الفصل</th>
                                <th>عدد الطلاب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($studentsByClass as $class): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($class['name']); ?></td>
                                    <td><strong><?php echo $class['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #6c757d; text-align: center;">لا توجد بيانات</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Attendance by Month -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin: 0;">الحضور حسب الشهر</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($attendanceByMonth)): ?>
                    <table class="table" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>الشهر</th>
                                <th>عدد الحضور</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceByMonth as $month): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($month['month']); ?></td>
                                    <td><strong><?php echo $month['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #6c757d; text-align: center;">لا توجد بيانات</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Export Options -->
    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <h4 style="margin: 0;">خيارات التصدير</h4>
        </div>
        <div class="card-body">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <button class="btn btn-info" onclick="exportToCSV()">📥 تصدير إلى CSV</button>
                <button class="btn btn-warning" onclick="exportToPDF()">📄 تصدير إلى PDF</button>
                <button class="btn btn-secondary" onclick="printReport()">🖨️ طباعة</button>
            </div>
        </div>
    </div>
</div>

<script>
function exportToCSV() {
    // Export first table on the page (if any) to CSV
    const table = document.querySelector('table');
    if (!table) { showNotification('لا توجد جداول للتصدير', 'danger'); return; }
    if (!table.id) table.id = 'report_table_export';
    exportTableToCSV(table.id, 'report_export.csv');
}

function exportToPDF() {
    // Fallback: open print dialog which can be used to save as PDF
    window.print();
}

function printReport() {
    window.print();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
