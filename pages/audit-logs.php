<?php
/**
 * School Management System - Audit Logs Page (Admin Only)
 */

$page_title = 'سجلات التدقيق';
require_once __DIR__ . '/../includes/header.php';

// Check if user is admin
if (!isset($_SESSION['user_role']) || (strtolower($_SESSION['user_role']) !== 'admin' && $_SESSION['role_id'] != 1)) {
    header('Location: /school_management_system1/pages/dashboard.php');
    exit;
}

// Get audit logs
$logs = fetchAll(
    "SELECT al.*, u.full_name as user_name
     FROM audit_logs al
     LEFT JOIN users u ON al.user_id = u.id
     ORDER BY al.created_at DESC
     LIMIT 500"
);

// Get statistics
$totalLogs = fetchOne("SELECT COUNT(*) as count FROM audit_logs")['count'] ?? 0;
$insertLogs = fetchOne("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'INSERT'")['count'] ?? 0;
$updateLogs = fetchOne("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'UPDATE'")['count'] ?? 0;
$deleteLogs = fetchOne("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'DELETE'")['count'] ?? 0;
$loginLogs = fetchOne("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'LOGIN'")['count'] ?? 0;

// Get logs by table
$logsByTable = fetchAll(
    "SELECT table_name, COUNT(*) as count
     FROM audit_logs
     WHERE table_name IS NOT NULL
     GROUP BY table_name
     ORDER BY count DESC
     LIMIT 10"
);

// Get top users by activity
$topUsers = fetchAll(
    "SELECT u.full_name, COUNT(al.id) as count
     FROM audit_logs al
     LEFT JOIN users u ON al.user_id = u.id
     WHERE al.user_id IS NOT NULL
     GROUP BY al.user_id, u.full_name
     ORDER BY count DESC
     LIMIT 10"
);

// Get logs by action type
$logsByAction = fetchAll(
    "SELECT action, COUNT(*) as count
     FROM audit_logs
     GROUP BY action
     ORDER BY count DESC"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-shield-alt"></i> لوحة سجلات التدقيق</h1>
    </div>

    <!-- Main Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي السجلات</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo number_format($totalLogs); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">📋</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عمليات الإضافة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #28a745;">
                            <?php echo number_format($insertLogs); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">➕</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عمليات التعديل</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #ffc107;">
                            <?php echo number_format($updateLogs); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">✏️</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عمليات الحذف</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #dc3545;">
                            <?php echo number_format($deleteLogs); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">🗑️</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">عمليات تسجيل الدخول</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #17a2b8;">
                            <?php echo number_format($loginLogs); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">🔐</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Reports Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
        <!-- Logs by Table -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin: 0;">السجلات حسب الجدول</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($logsByTable)): ?>
                    <table class="table" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>اسم الجدول</th>
                                <th>عدد السجلات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logsByTable as $log): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                                    <td><strong><?php echo $log['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #6c757d; text-align: center;">لا توجد بيانات</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Users by Activity -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin: 0;">أكثر المستخدمين نشاطاً</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($topUsers)): ?>
                    <table class="table" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>عدد العمليات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? 'نظام'); ?></td>
                                    <td><strong><?php echo $user['count']; ?></strong></td>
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

    <!-- Filter Section -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h4 style="margin: 0;">تصفية السجلات</h4>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الجدول أو المستخدم...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <select class="form-control" id="filterAction">
                        <option value="">جميع العمليات</option>
                        <option value="INSERT">إضافة</option>
                        <option value="UPDATE">تعديل</option>
                        <option value="DELETE">حذف</option>
                        <option value="LOGIN">تسجيل دخول</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="date" class="form-control" id="filterDate">
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Logs Table -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h4 style="margin: 0;">السجلات الأخيرة</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($logs)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>التاريخ والوقت</th>
                                <th>المستخدم</th>
                                <th>العملية</th>
                                <th>الجدول</th>
                                <th>معرّف السجل</th>
                                <th>عنوان IP</th>
                                <th>التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo formatDate($log['created_at'], 'Y-m-d H:i:s'); ?></td>
                                    <td><?php echo htmlspecialchars($log['user_name'] ?? 'نظام'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo getActionBadgeClass($log['action']); ?>">
                                            <?php echo getActionLabel($log['action']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['table_name'] ?? '-'); ?></td>
                                    <td><?php echo $log['record_id'] ?? '-'; ?></td>
                                    <td><small><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></small></td>
                                    <td>
                                        <?php if ($log['old_values'] || $log['new_values']): ?>
                                            <button class="btn btn-sm btn-info" onclick="showDetails('<?php echo htmlspecialchars(json_encode(['old' => $log['old_values'], 'new' => $log['new_values']])); ?>')">عرض</button>
                                        <?php else: ?>
                                            <span style="color: #6c757d;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد سجلات</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Export Options -->
    <div class="card">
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

<!-- Details Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل التغييرات</h5>
            <button class="modal-close" onclick="hideModal('detailsModal')">×</button>
        </div>
        <div class="modal-body">
            <pre id="detailsContent" style="background: #f5f5f5; padding: 1rem; border-radius: 4px; overflow-x: auto; max-height: 400px;"></pre>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('detailsModal')">إغلاق</button>
        </div>
    </div>
</div>

<script>
function showDetails(details) {
    try {
        const parsed = JSON.parse(details);
        document.getElementById('detailsContent').textContent = JSON.stringify(parsed, null, 2);
        showModal('detailsModal');
    } catch (e) {
        alert('خطأ في عرض التفاصيل');
    }
}

// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    filterTable();
});

// Action filter
document.getElementById('filterAction').addEventListener('change', function() {
    filterTable();
});

// Date filter
document.getElementById('filterDate').addEventListener('change', function() {
    filterTable();
});

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const filterAction = document.getElementById('filterAction').value;
    const filterDate = document.getElementById('filterDate').value;
    const rows = document.querySelectorAll('table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const dateCell = row.querySelector('td:first-child');
        const rowDate = dateCell ? dateCell.textContent.split(' ')[0] : '';
        const actionCell = row.querySelector('td:nth-child(3)');
        const action = actionCell ? actionCell.textContent.toLowerCase() : '';
        
        let show = true;
        
        if (searchTerm && !text.includes(searchTerm)) show = false;
        if (filterAction && !action.includes(filterAction.toLowerCase())) show = false;
        if (filterDate && rowDate !== filterDate) show = false;
        
        row.style.display = show ? '' : 'none';
    });
}

function exportToCSV() {
    const table = document.querySelector('table');
    if (!table) { showNotification('لا توجد جداول للتصدير', 'danger'); return; }
    if (!table.id) table.id = 'audit_logs_export';
    exportTableToCSV(table.id, 'audit_logs_export.csv');
}

function exportToPDF() {
    window.print();
}

function printReport() {
    window.print();
}

// Helper functions
function getActionBadgeClass(action) {
    switch(action) {
        case 'INSERT': return 'success';
        case 'UPDATE': return 'warning';
        case 'DELETE': return 'danger';
        case 'LOGIN': return 'info';
        default: return 'secondary';
    }
}

function getActionLabel(action) {
    switch(action) {
        case 'INSERT': return 'إضافة';
        case 'UPDATE': return 'تعديل';
        case 'DELETE': return 'حذف';
        case 'LOGIN': return 'تسجيل دخول';
        default: return action;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
