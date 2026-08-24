<?php
/**
 * School Management System - Attendance Management Page
 */

$page_title = 'إدارة الحضور والغياب';
require_once __DIR__ . '/../includes/header.php';

// Get all attendances with student and class details
$attendances = fetchAll(
    "SELECT a.*, s.full_name as student_name, s.student_id, c.name as class_name
     FROM attendance a
     JOIN students s ON a.student_id = s.id
     JOIN classes c ON a.class_id = c.id
     ORDER BY a.attendance_date DESC"
);

// Get classes for dropdown
$classes = fetchAll(
    "SELECT id, name FROM classes ORDER BY name"
);

// Get students for dropdown
$students = fetchAll(
    "SELECT id, full_name, student_id FROM students ORDER BY full_name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-clipboard-list"></i> إدارة الحضور والغياب</h1>
        <button class="btn btn-primary" onclick="showModal('addAttendanceModal')">
            <i class="fas fa-plus"></i> تسجيل حضور جديد
        </button>
    </div>

    <!-- Filter Section -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الطالب أو الفصل...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="date" class="form-control" id="filterDate">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <select class="form-control" id="filterStatus">
                        <option value="">جميع الحالات</option>
                        <option value="حاضر">حاضر</option>
                        <option value="غائب">غائب</option>
                        <option value="متأخر">متأخر</option>
                        <option value="بإذن">بإذن</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendances Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($attendances)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>الفصل</th>
                                <th>التاريخ</th>
                                <th>الحالة</th>
                                <th>الملاحظات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendances as $att): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($att['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($att['class_name']); ?></td>
                                    <td><?php echo formatDate($att['attendance_date']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo getStatusBadgeClass($att['status']); ?>">
                                            <?php echo getStatusLabel($att['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($att['notes'] ?? '', 0, 30)); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="viewAttendance(<?php echo $att['id']; ?>)" title="عرض"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-info" onclick="editAttendance(<?php echo $att['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteAttendance(<?php echo $att['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد سجلات حضور</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Attendance Modal -->
<div id="viewAttendanceModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الحضور</h5>
            <button class="modal-close" onclick="hideModal('viewAttendanceModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="attendanceDetails"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewAttendanceModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Attendance Modal -->
<div id="addAttendanceModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تسجيل حضور جديد</h5>
            <button class="modal-close" onclick="hideModal('addAttendanceModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="attendanceForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">الطالب *</label>
                    <select name="student_id" class="form-control" required>
                        <option value="">اختر الطالب</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">الفصل *</label>
                    <select name="class_id" class="form-control" required>
                        <option value="">اختر الفصل</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">تاريخ الحضور *</label>
                    <input type="date" name="attendance_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">الحالة *</label>
                    <select name="status" class="form-control" required>
                        <option value="">اختر الحالة</option>
                        <option value="حاضر">حاضر</option>
                        <option value="غائب">غائب</option>
                        <option value="متأخر">متأخر</option>
                        <option value="بإذن">بإذن</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">الملاحظات</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addAttendanceModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveAttendance()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveAttendance() {
    const formData = getFormData('attendanceForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/attendance/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث السجل بنجاح', 'success');
                hideModal('addAttendanceModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/attendance/add', 'POST', formData)
            .then(response => {
                showNotification('تم تسجيل الحضور بنجاح', 'success');
                hideModal('addAttendanceModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewAttendance(id) {
    apiRequest('/attendance/get', 'GET', { id: id })
        .then(resp => {
            const a = resp.data || resp;
            if (!a) { showNotification('لم يتم العثور على سجل الحضور', 'danger'); return; }

            const detailsHtml = `
                <div class="attendance-details">
                    <div class="detail-row">
                        <strong>رقم السجل:</strong> ${a.id}
                    </div>
                    <div class="detail-row">
                        <strong>الطالب:</strong> ${a.student_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>الفصل:</strong> ${a.class_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>التاريخ:</strong> ${formatDate(a.attendance_date, 'DD/MM/YYYY')}
                    </div>
                    <div class="detail-row">
                        <strong>الحالة:</strong> <span class="badge badge-${getStatusBadgeClass(a.status)}">${getStatusLabel(a.status)}</span>
                    </div>
                    <div class="detail-row">
                        <strong>الملاحظات:</strong> ${a.notes || 'لا توجد ملاحظات'}
                    </div>
                    <div class="detail-row">
                        <strong>تاريخ الإنشاء:</strong> ${formatDate(a.created_at, 'DD/MM/YYYY HH:mm')}
                    </div>
                    <div class="detail-row">
                        <strong>آخر تحديث:</strong> ${formatDate(a.updated_at, 'DD/MM/YYYY HH:mm')}
                    </div>
                </div>
            `;
            document.getElementById('attendanceDetails').innerHTML = detailsHtml;
            showModal('viewAttendanceModal');
        })
        .catch(err => console.error('Error:', err));
}

function editAttendance(id) {
    apiRequest('/attendance/get', 'GET', { id: id })
        .then(resp => {
            const a = resp.data || resp;
            if (!a) { showNotification('لم يتم العثور على سجل الحضور', 'danger'); return; }

            populateForm('attendanceForm', {
                id: a.id,
                student_id: a.student_id,
                class_id: a.class_id,
                attendance_date: a.attendance_date || '',
                status: a.status || '',
                notes: a.notes || ''
            });

            showModal('addAttendanceModal');
        })
        .catch(err => console.error('Error fetching attendance:', err));
}

function deleteAttendance(id) {
    if (confirmAction('هل تريد حذف هذا السجل؟')) {
        apiRequest('/attendance/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف السجل بنجاح', 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
}

// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Date filter
document.getElementById('filterDate').addEventListener('change', function() {
    const filterDate = this.value;
    const rows = document.querySelectorAll('table tbody tr');
    
    rows.forEach(row => {
        if (!filterDate) {
            row.style.display = '';
        } else {
            const dateCell = row.querySelector('td:nth-child(3)');
            const date = dateCell.textContent;
            row.style.display = date.includes(filterDate) ? '' : 'none';
        }
    });
});

// Status filter
document.getElementById('filterStatus').addEventListener('change', function() {
    const filterValue = this.value;
    const rows = document.querySelectorAll('table tbody tr');
    
    rows.forEach(row => {
        if (!filterValue) {
            row.style.display = '';
        } else {
            const statusCell = row.querySelector('td:nth-child(6)');
            const status = statusCell.textContent.toLowerCase();
            row.style.display = status.includes(filterValue) ? '' : 'none';
        }
    });
});

// Helper functions for status display
function getStatusBadgeClass(status) {
    const statusClasses = {
        'حاضر': 'success',
        'غائب': 'danger',
        'متأخر': 'warning',
        'بإذن': 'info',
        null: 'secondary'
    };
    return statusClasses[status] || 'secondary';
}

function getStatusLabel(status) {
    const statusLabels = {
        'حاضر': 'حاضر',
        'غائب': 'غائب',
        'متأخر': 'متأخر',
        'بإذن': 'بإذن',
        null: 'غير محدد'
    };
    return statusLabels[status] || 'غير محدد';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
