<?php
/**
 * School Management System - Classes Management Page
 */

$page_title = 'إدارة الفصول الدراسية';
require_once __DIR__ . '/../includes/header.php';

// Get all classes with student and teacher count
$classes = fetchAll(
    "SELECT c.*, 
            (SELECT COUNT(*) FROM teachers WHERE class_id = c.id) as teacher_count,
            (SELECT COUNT(*) FROM enrollments WHERE class_id = c.id AND status = 'مسجل') as student_count,
            (SELECT COUNT(*) FROM classrooms WHERE class_id = c.id) as classroom_count
     FROM classes c
     ORDER BY c.name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-school"></i> إدارة الفصول الدراسية</h1>
        <button class="btn btn-primary" onclick="showModal('addClassModal')">
            <i class="fas fa-plus"></i> إضافة فصل جديد
        </button>
    </div>

    <!-- Classes Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
        <?php foreach ($classes as $class): ?>
            <div class="card">
                <div class="card-header">
                    <h5 style="margin: 0; color: var(--primary-color);">
                        <i class="fas fa-chalkboard"></i> <?php echo htmlspecialchars($class['name']); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <p style="color: #6c757d; margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($class['description'] ?? 'لا توجد وصفة'); ?>
                    </p>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div style="background: #f0f7ff; padding: 1rem; border-radius: 4px; text-align: center;">
                            <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary-color);">
                                <?php echo $class['student_count']; ?>
                            </div>
                            <div style="font-size: 0.875rem; color: #6c757d;">الطلاب</div>
                        </div>
                        <div style="background: #d4edda; padding: 1rem; border-radius: 4px; text-align: center;">
                            <div style="font-size: 1.5rem; font-weight: bold; color: #28a745;">
                                <?php echo $class['teacher_count']; ?>
                            </div>
                            <div style="font-size: 0.875rem; color: #6c757d;">المعلمون</div>
                        </div>
                    </div>

                    <?php if (!empty($class['grade_level'])): ?>
                        <p style="margin: 0.5rem 0; font-size: 0.875rem;">
                            <strong>مستوى الصف:</strong> <?php echo htmlspecialchars($class['grade_level']); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($class['location'])): ?>
                        <p style="margin: 0.5rem 0; font-size: 0.875rem;">
                            <strong>الموقع:</strong> <?php echo htmlspecialchars($class['location']); ?>
                        </p>
                    <?php endif; ?>

                    <p style="margin: 0.5rem 0; font-size: 0.875rem;">
                        <strong>عدد الفصول:</strong> <?php echo $class['classroom_count']; ?>
                    </p>
                </div>
                <div class="card-footer">
                    <button class="btn btn-sm btn-info" onclick="editClass(<?php echo $class['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-danger" onclick="deleteClass(<?php echo $class['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Class Modal -->
<div id="addClassModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">إضافة فصل جديد</h5>
            <button class="modal-close" onclick="hideModal('addClassModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="classForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">اسم الفصل *</label>
                    <input type="text" name="name" class="form-control" required placeholder="مثال: الصف الأول ا">
                </div>

                <div class="form-group">
                    <label class="form-label">مستوى الصف</label>
                    <input type="text" name="grade_level" class="form-control" placeholder="مثال: الأول ابتدائي">
                </div>

                <div class="form-group">
                    <label class="form-label">الوصفة</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="وصف الفصل"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">الموقع</label>
                    <input type="text" name="location" class="form-control" placeholder="مثال: الدور الأول - الفصل 101">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addClassModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveClass()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveClass() {
    const formData = getFormData('classForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/classes/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث الفصل بنجاح', 'success');
                hideModal('addClassModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/classes/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الفصل بنجاح', 'success');
                hideModal('addClassModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function editClass(id) {
    apiRequest('/classes/get', 'GET', { id: id })
        .then(resp => {
            const d = resp.data || resp;
            if (!d) { showNotification('لم يتم العثور على الفصل', 'danger'); return; }

            populateForm('classForm', {
                id: d.id,
                name: d.name || '',
                grade_level: d.grade_level || '',
                description: d.description || '',
                location: d.location || ''
            });

            showModal('addClassModal');
        })
        .catch(err => console.error('Error fetching class:', err));
}

function deleteClass(id) {
    if (confirmAction('هل تريد حذف هذا الفصل؟')) {
        apiRequest('/classes/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف الفصل بنجاح', 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
