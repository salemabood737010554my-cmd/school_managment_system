<?php
/**
 * School Management System - Students Management Page
 */

$page_title = 'إدارة الطلاب';
require_once __DIR__ . '/../includes/header.php';

// Get all students
$students = fetchAll(
    "SELECT * FROM students ORDER BY created_at DESC"
);

// Get all classes for enrollment
$classes = fetchAll(
    "SELECT id, name FROM classes ORDER BY name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-user-graduate"></i> إدارة الطلاب</h1>
        <button class="btn btn-primary" onclick="clearForm('studentForm'); showModal('addStudentModal')">
            <i class="fas fa-plus"></i> إضافة طالب جديد
        </button>
    </div>

    <!-- Search and Filter -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الطالب...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <select class="form-control" id="filterStatus">
                        <option value="">جميع الحالات</option>
                        <option value="مسجل">مسجل</option>
                        <option value="منسحب">منسحب</option>
                        <option value="متخرج">متخرج</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($students)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>رقم الطالب</th>
                                <th>الاسم</th>
                                <th>الجنس</th>
                                <th>تاريخ الميلاد</th>
                                <th>رقم الهاتف</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                    <td><?php echo formatDate($student['date_of_birth']); ?></td>
                                    <td><?php echo htmlspecialchars($student['phone'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $student['enrollment_status'] === 'مسجل' ? 'success' : ($student['enrollment_status'] === 'متخرج' ? 'secondary' : 'danger'); ?>">
                                            <?php echo htmlspecialchars($student['enrollment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="/school_management_system1/pages/student-details.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info" title="عرض التفاصيل"><i class="fas fa-eye"></i></a>
                                        <button class="btn btn-sm btn-warning" onclick="editStudent(<?php echo $student['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد بيانات طلاب</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div id="addStudentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">إضافة طالب جديد</h5>
            <button class="modal-close" onclick="hideModal('addStudentModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="studentForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">الاسم الكامل *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">الجنس *</label>
                    <select name="gender" class="form-control" required>
                        <option value="">اختر الجنس</option>
                        <option value="ذكر">ذكر</option>
                        <option value="أنثى">أنثى</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">تاريخ الميلاد *</label>
                    <input type="date" name="date_of_birth" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="tel" name="phone" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <textarea name="address" class="form-control"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">المدينة</label>
                    <input type="text" name="city_name" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">الفصل الدراسي</label>
                    <select name="class_id" class="form-control">
                        <option value="">اختر الفصل (اختياري)</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">حالة التسجيل *</label>
                    <select name="enrollment_status" class="form-control" required>
                        <option value="">اختر الحالة</option>
                        <option value="مسجل">مسجل</option>
                        <option value="منسحب">منسحب</option>
                        <option value="متخرج">متخرج</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">اسم ولي الأمر</label>
                    <input type="text" name="parent_name" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">رقم هاتف ولي الأمر</label>
                    <input type="tel" name="parent_phone" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">اسم جهة الاتصال في الطوارئ</label>
                    <input type="text" name="emergency_contact_name" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">رقم هاتف جهة الاتصال</label>
                    <input type="tel" name="emergency_contact_phone" class="form-control">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addStudentModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveStudent()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveStudent() {
    const formData = getFormData('studentForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/students/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث بيانات الطالب بنجاح', 'success');
                hideModal('addStudentModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => {
                console.error('Error:', err);
                showNotification('خطأ: ' + (err.message || 'فشل تحديث بيانات الطالب'), 'danger');
            });
    } else {
        apiRequest('/students/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الطالب بنجاح', 'success');
                hideModal('addStudentModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('خطأ: ' + (error.message || 'فشل إضافة الطالب'), 'danger');
            });
    }
}

function editStudent(id) {
    apiRequest('/students/get', 'GET', { id: id })
        .then(resp => {
            const p = resp.data || resp;
            if (!p) { showNotification('لم يتم العثور على الطالب', 'danger'); return; }

            // Populate basic student fields
            populateForm('studentForm', {
                id: p.id,
                full_name: p.full_name || '',
                gender: p.gender || '',
                date_of_birth: p.date_of_birth || '',
                phone: p.phone || '',
                email: p.email || '',
                address: p.address || '',
                city: p.city || '',
                enrollment_status: p.enrollment_status || '',
                parent_name: p.parent_guardian_name || '',
                parent_phone: p.parent_guardian_phone || '',
                emergency_contact_name: p.emergency_contact_name || '',
                emergency_contact_phone: p.emergency_contact_phone || ''
            });

            // Fetch the latest enrollment for this student to populate class selection
            apiRequest('/students/getEnrollment', 'GET', { id: id })
                .then(enr => {
                    const e = enr.data || enr;
                    if (e && e.class_id) {
                        // set class_id on form
                        const classSelect = document.querySelector('#studentForm select[name="class_id"]');
                        if (classSelect) {
                            classSelect.value = e.class_id;
                        }
                    }
                })
                .catch(err => { /* ignore if no enrollment */ });

            showModal('addStudentModal');
        })
        .catch(err => {
            console.error('Error fetching student:', err);
            showNotification('خطأ: ' + (err.message || 'فشل تحميل بيانات الطالب'), 'danger');
        });
}

function deleteStudent(id) {
    if (confirmAction('هل تريد حذف هذا الطالب؟')) {
        apiRequest('/students/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف الطالب بنجاح', 'success');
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

// Filter functionality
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

// If page opened with hash like #edit-123, auto-open edit modal
document.addEventListener('DOMContentLoaded', function() {
    try {
        const h = window.location.hash || '';
        if (h.startsWith('#edit-')) {
            const id = parseInt(h.replace('#edit-', ''), 10);
            if (id > 0) {
                // remove hash to avoid repeated triggers
                history.replaceState(null, '', window.location.pathname + window.location.search);
                editStudent(id);
            }
        }
    } catch (e) {
        console.error('Hash edit handler error', e);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
