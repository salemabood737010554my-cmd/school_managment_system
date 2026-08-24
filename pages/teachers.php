<?php
/**
 * School Management System - Teacher Management Page
 */

$page_title = 'إدارة المعلمين والموظفين';
require_once __DIR__ . '/../includes/header.php';

// Get all teachers with user and class information
$teachers = fetchAll(
    "SELECT t.*, u.id as user_id, u.full_name, u.email, u.role_id, u.is_active AS user_is_active, r.name as role_name, c.name as class_name
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     LEFT JOIN roles r ON u.role_id = r.id
     LEFT JOIN classes c ON t.class_id = c.id
     ORDER BY u.full_name"
);

// Get classes for dropdown
$classes = fetchAll(
    "SELECT id, name FROM classes ORDER BY name"
);

// Get roles for dropdown
$roles = fetchAll(
    "SELECT id, name FROM roles WHERE name IN ('معلم', 'مدير') ORDER BY name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-chalkboard-user"></i> إدارة المعلمين والموظفين</h1>
        <button class="btn btn-primary" onclick="showModal('addTeacherModal')">
            <i class="fas fa-plus"></i> إضافة موظف جديد
        </button>
    </div>

    <!-- Search -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الموظف...">
        </div>
    </div>

    <!-- Teacher Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($teachers)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الوظيفة</th>
                                <th>الفصل</th>
                                <th>رقم الموظف</th>
                                <th>التخصص</th>
                                <th>الهاتف</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $t): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['email'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($t['role_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['class_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($t['employee_id'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($t['subject_specialization'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($t['phone'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo ($t['user_is_active'] ?? 0) ? 'success' : 'danger'; ?>">
                                            <?php echo ($t['user_is_active'] ?? 0) ? 'نشط' : 'غير نشط'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="viewTeacher(<?php echo $t['id']; ?>)" title="عرض"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-info" onclick="editTeacher(<?php echo $t['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteTeacher(<?php echo $t['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا يوجد معلمون أو موظفون</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Teacher Modal -->
<div id="viewTeacherModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الموظف</h5>
            <button class="modal-close" onclick="hideModal('viewTeacherModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="teacherDetails"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewTeacherModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Teacher Modal -->
<div id="addTeacherModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إضافة موظف جديد</h5>
            <button class="modal-close" onclick="hideModal('addTeacherModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="teacherForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">الاسم الكامل *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">الوظيفة *</label>
                    <select name="role_id" class="form-control" required>
                        <option value="">اختر الوظيفة</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['id']; ?>">
                                <?php echo htmlspecialchars($role['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">الفصل</label>
                    <select name="class_id" class="form-control">
                        <option value="">اختر الفصل (اختياري)</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo htmlspecialchars($class['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">رقم الموظف</label>
                    <input type="text" name="employee_id" class="form-control" placeholder="مثال: EMP001">
                </div>

                <div class="form-group">
                    <label class="form-label">تخصص المادة</label>
                    <input type="text" name="subject_specialization" class="form-control" placeholder="مثال: الرياضيات">
                </div>

                <div class="form-group">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="tel" name="phone" class="form-control" placeholder="مثال: 0501234567">
                </div>

                <div class="form-group">
                    <label class="form-label">ساعات العمل</label>
                    <input type="text" name="working_hours" class="form-control" placeholder="مثال: 8:00 AM - 3:00 PM">
                </div>

                <div class="form-group">
                    <label class="form-label">تاريخ التوظيف</label>
                    <input type="date" name="employment_date" class="form-control">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addTeacherModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveTeacher()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveTeacher() {
    const formData = getFormData('teacherForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/teachers/update', 'POST', formData)
            .then(response => {
                showNotification('تم تحديث الموظف بنجاح', 'success');
                hideModal('addTeacherModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/teachers/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الموظف بنجاح', 'success');
                hideModal('addTeacherModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewTeacher(id) {
    apiRequest('/teachers/get', 'GET', { id: id })
        .then(resp => {
            const t = resp.data || resp;
            if (!t) {
                showNotification('لم يتم العثور على الموظف', 'danger');
                return;
            }

            const detailsHtml = `
                <div class="teacher-details">
                    <div class="detail-row">
                        <strong>الاسم:</strong> ${t.full_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>البريد الإلكتروني:</strong> ${t.email || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>الوظيفة:</strong> ${t.role_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>الفصل:</strong> ${t.class_name || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>رقم الموظف:</strong> ${t.employee_id || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>تخصص المادة:</strong> ${t.subject_specialization || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الهاتف:</strong> ${t.phone || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>ساعات العمل:</strong> ${t.working_hours || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>تاريخ التوظيف:</strong> ${t.employment_date || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الحالة:</strong> <span class="badge badge-${t.user_is_active ? 'success' : 'danger'}">${t.user_is_active ? 'نشط' : 'غير نشط'}</span>
                    </div>
                </div>
            `;
            document.getElementById('teacherDetails').innerHTML = detailsHtml;
            showModal('viewTeacherModal');
        })
        .catch(err => console.error('Error fetching teacher:', err));
}

function editTeacher(id) {
    apiRequest('/teachers/get', 'GET', { id: id })
        .then(resp => {
            const s = resp.data || resp;
            if (!s) {
                showNotification('لم يتم العثور على الموظف', 'danger');
                return;
            }

            populateForm('teacherForm', {
                id: s.id,
                full_name: s.full_name,
                email: s.email,
                role_id: s.role_id,
                class_id: s.class_id,
                employee_id: s.employee_id || '',
                subject_specialization: s.subject_specialization || '',
                phone: s.phone || '',
                working_hours: s.working_hours || '',
                employment_date: s.employment_date || ''
            });

            showModal('addTeacherModal');
        })
        .catch(err => console.error('Error fetching teacher:', err));
}

function deleteTeacher(id) {
    if (confirmAction('هل تريد حذف هذا الموظف؟')) {
        apiRequest('/teachers/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف الموظف بنجاح', 'success');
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
    .teacher-details {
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

// Search functionality
if (document.getElementById('searchInput')) {
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('table tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
