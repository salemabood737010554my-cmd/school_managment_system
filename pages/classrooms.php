<?php
/**
 * School Management System - Classrooms Management Page
 */

$page_title = 'إدارة الفصول (الموقع)';
require_once __DIR__ . '/../includes/header.php';

// Get all classrooms with class information
$classrooms = fetchAll(
    "SELECT cr.*, c.name as class_name,
            (SELECT COUNT(*) FROM enrollments WHERE class_id = c.id AND status = 'مسجل') as student_count
     FROM classrooms cr
     JOIN classes c ON cr.class_id = c.id
     ORDER BY c.name, cr.room_number"
);

// Get classes for dropdown
$classes = fetchAll(
    "SELECT id, name FROM classes ORDER BY name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-door-open"></i> إدارة الفصول (الموقع)</h1>
        <button class="btn btn-primary" onclick="showModal('addClassroomModal')">
            <i class="fas fa-plus"></i> إضافة فصل جديد
        </button>
    </div>

    <!-- Classrooms Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($classrooms)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الفصل</th>
                                <th>رقم الفصل</th>
                                <th>نوع الفصل</th>
                                <th>السعة</th>
                                <th>عدد الطلاب</th>
                                <th>الحالة</th>
                                <th>الملاحظات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classrooms as $classroom): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($classroom['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($classroom['room_number']); ?></td>
                                    <td><?php echo htmlspecialchars($classroom['room_type']); ?></td>
                                    <td><?php echo $classroom['capacity']; ?></td>
                                    <td><?php echo $classroom['student_count'] ?? 0; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo ($classroom['is_available'] ?? 1) ? 'success' : 'warning'; ?>">
                                            <?php echo ($classroom['is_available'] ?? 1) ? 'متاحة' : 'غير متاحة'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($classroom['notes'] ?? '', 0, 30)); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="viewClassroom(<?php echo $classroom['id']; ?>)" title="عرض"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-info" onclick="editClassroom(<?php echo $classroom['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteClassroom(<?php echo $classroom['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد فصول</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Classroom Modal -->
<div id="viewClassroomModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الفصل</h5>
            <button class="modal-close" onclick="hideModal('viewClassroomModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="classroomDetails"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewClassroomModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Classroom Modal -->
<div id="addClassroomModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">إضافة فصل جديد</h5>
            <button class="modal-close" onclick="hideModal('addClassroomModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="classroomForm">
                <input type="hidden" name="id" value="">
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
                    <label class="form-label">رقم الفصل *</label>
                    <input type="text" name="room_number" class="form-control" required placeholder="مثال: 101">
                </div>

                <div class="form-group">
                    <label class="form-label">نوع الفصل *</label>
                    <select name="room_type" class="form-control" required>
                        <option value="">اختر نوع الفصل</option>
                        <option value="صف">صف</option>
                        <option value="مختبر">مختبر</option>
                        <option value="قاعة">قاعة</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">السعة *</label>
                    <input type="number" name="capacity" class="form-control" required min="1" max="100" value="30" placeholder="30">
                </div>

                <div class="form-group">
                    <label class="form-label">الملاحظات</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addClassroomModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveClassroom()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveClassroom() {
    const formData = getFormData('classroomForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/classrooms/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث الفصل بنجاح', 'success');
                hideModal('addClassroomModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/classrooms/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الفصل بنجاح', 'success');
                hideModal('addClassroomModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewClassroom(id) {
    apiRequest('/classrooms/get', 'GET', { id: id })
        .then(resp => {
            const r = resp.data || resp;
            if (!r) { showNotification('لم يتم العثور على الفصل', 'danger'); return; }

            const detailsHtml = `
                <div class="classroom-details">
                    <div class="detail-row">
                        <strong>الفصل:</strong> ${r.class_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>رقم الفصل:</strong> ${r.room_number || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>نوع الفصل:</strong> ${r.room_type || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>السعة:</strong> ${r.capacity || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الحالة:</strong> <span class="badge badge-${r.is_available ? 'success' : 'warning'}">${r.is_available ? 'متاحة' : 'غير متاحة'}</span>
                    </div>
                    <div class="detail-row">
                        <strong>الملاحظات:</strong> ${r.notes || '-'}
                    </div>
                </div>
            `;
            document.getElementById('classroomDetails').innerHTML = detailsHtml;
            showModal('viewClassroomModal');
        })
        .catch(err => console.error('Error fetching classroom:', err));
}

function editClassroom(id) {
    apiRequest('/classrooms/get', 'GET', { id: id })
        .then(resp => {
            const r = resp.data || resp;
            if (!r) { showNotification('لم يتم العثور على الفصل', 'danger'); return; }

            populateForm('classroomForm', {
                id: r.id,
                class_id: r.class_id,
                room_number: r.room_number,
                room_type: r.room_type,
                capacity: r.capacity || 30,
                notes: r.notes || ''
            });

            showModal('addClassroomModal');
        })
        .catch(err => console.error('Error fetching classroom:', err));
}

function deleteClassroom(id) {
    if (confirmAction('هل تريد حذف هذا الفصل؟')) {
        apiRequest('/classrooms/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف الفصل بنجاح', 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
}

// Detail row styling
const style = document.createElement('style');
style.textContent = `
    .classroom-details {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem;
        background-color: #f8f9fa;
        border-radius: 4px;
        border-right: 3px solid #1a6b5e;
    }
    .detail-row strong {
        color: #333;
        min-width: 150px;
    }
`;
document.head.appendChild(style);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
