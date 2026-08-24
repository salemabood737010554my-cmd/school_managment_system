<?php
/**
 * School Management System - Exams and Grades Management Page
 */

$page_title = 'الاختبارات والدرجات';
require_once __DIR__ . '/../includes/header.php';

// Get all exams with grades
$exams = fetchAll(
    "SELECT eg.*, s.full_name as student_name, s.student_id, COALESCE(u.full_name, '') as teacher_name
     FROM exams_grades eg
     JOIN students s ON eg.student_id = s.id
     LEFT JOIN teachers t ON eg.teacher_id = t.id
     LEFT JOIN users u ON t.user_id = u.id
     ORDER BY eg.exam_date DESC"
);

// Get students for dropdown
$students = fetchAll(
    "SELECT id, full_name, student_id FROM students ORDER BY full_name"
);

// Get teachers for dropdown
$teachers = fetchAll(
    "SELECT t.id, u.full_name FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY u.full_name"
);

// Debug: Log the exams count
error_log('Exams count: ' . count($exams));
if (!empty($exams)) {
    error_log('First exam: ' . json_encode($exams[0]));
}
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-pencil"></i> الاختبارات والدرجات</h1>
        <button class="btn btn-primary" onclick="showModal('addTestModal')">
            <i class="fas fa-plus"></i> إضافة اختبار جديد
        </button>
    </div>

    <!-- Filter Section -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الطالب أو الاختبار...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <select class="form-control" id="filterStatus">
                        <option value="">جميع الحالات</option>
                        <option value="مجدول">مجدول</option>
                        <option value="قيد_التصحيح">قيد التصحيح</option>
                        <option value="تم_الرصد">تم الرصد</option>
                        <option value="ملغى">ملغى</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Exams Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($exams)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>اسم الاختبار</th>
                                <th>المعلم</th>
                                <th>تاريخ الاختبار</th>
                                <th>الدرجة</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exams as $exam): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($exam['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($exam['exam_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($exam['teacher_name'] ?? '-'); ?></td>
                                    <td><?php echo formatDate($exam['exam_date']); ?></td>
                                    <td>
                                        <span style="font-weight: bold; color: <?php echo ($exam['grade'] ?? 0) >= 50 ? '#28a745' : '#dc3545'; ?>">
                                            <?php echo htmlspecialchars($exam['grade'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo getStatusBadgeClass($exam['status']); ?>">
                                            <?php echo getStatusLabel($exam['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="viewExam(<?php echo $exam['id']; ?>)" title="عرض"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-info" onclick="editExam(<?php echo $exam['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteExam(<?php echo $exam['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد اختبارات</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Exam Modal -->
<div id="viewExamModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الاختبار</h5>
            <button class="modal-close" onclick="hideModal('viewExamModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="examDetails"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewExamModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Exam Modal -->
<div id="addTestModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إضافة اختبار جديد</h5>
            <button class="modal-close" onclick="hideModal('addTestModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="testForm">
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
                    <label class="form-label">اسم الاختبار *</label>
                    <input type="text" name="exam_name" class="form-control" required placeholder="مثال: الاختبار النهائي">
                </div>

                <div class="form-group">
                    <label class="form-label">المعلم</label>
                    <select name="teacher_id" class="form-control">
                        <option value="">اختر المعلم (اختياري)</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>">
                                <?php echo htmlspecialchars($teacher['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">تاريخ الاختبار</label>
                    <input type="date" name="exam_date" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">الدرجة</label>
                    <input type="number" name="grade" class="form-control" min="0" max="100" placeholder="0-100">
                </div>

                <div class="form-group">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-control">
                        <option value="مجدول">مجدول</option>
                        <option value="قيد_التصحيح">قيد التصحيح</option>
                        <option value="تم_الرصد">تم الرصد</option>
                        <option value="ملغى">ملغى</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">الملاحظات</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addTestModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveTest()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveTest() {
    const formData = getFormData('testForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/exams-grades/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث الاختبار بنجاح', 'success');
                hideModal('addTestModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/exams-grades/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الاختبار بنجاح', 'success');
                hideModal('addTestModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewExam(id) {
    apiRequest('/exams-grades/get', 'GET', { id: id })
        .then(resp => {
            const e = resp.data || resp;
            if (!e) { showNotification('لم يتم العثور على الاختبار', 'danger'); return; }

            const detailsHtml = `
                <div class="exam-details">
                    <div class="detail-row">
                        <strong>الطالب:</strong> ${e.student_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>اسم الاختبار:</strong> ${e.exam_name || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>المعلم:</strong> ${e.teacher_name || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>تاريخ الاختبار:</strong> ${e.exam_date || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الدرجة:</strong> <span style="font-weight: bold; color: ${(e.grade || 0) >= 50 ? '#28a745' : '#dc3545'};">${e.grade || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <strong>الحالة:</strong> <span class="badge badge-${getStatusBadgeClass(e.status)}">${getStatusLabel(e.status)}</span>
                    </div>
                    <div class="detail-row">
                        <strong>الملاحظات:</strong> ${e.notes || '-'}
                    </div>
                </div>
            `;
            document.getElementById('examDetails').innerHTML = detailsHtml;
            showModal('viewExamModal');
        })
        .catch(err => console.error('Error fetching exam:', err));
}

function editExam(id) {
    apiRequest('/exams-grades/get', 'GET', { id: id })
        .then(resp => {
            const e = resp.data || resp;
            if (!e) { showNotification('لم يتم العثور على الاختبار', 'danger'); return; }

            populateForm('testForm', {
                id: e.id,
                student_id: e.student_id,
                exam_name: e.exam_name || '',
                teacher_id: e.teacher_id || '',
                exam_date: e.exam_date || '',
                grade: e.grade || '',
                status: e.status || '',
                notes: e.notes || ''
            });

            showModal('addTestModal');
        })
        .catch(err => console.error('Error fetching exam:', err));
}

function deleteExam(id) {
    if (!confirmAction('هل تريد حذف هذا الاختبار؟')) return;

    apiRequest('/exams-grades/delete', 'POST', { id: id })
        .then(response => {
            showNotification('تم حذف الاختبار بنجاح', 'success');
            setTimeout(() => location.reload(), 1000);
        })
        .catch(error => {
            console.error('Error deleting exam:', error);
        });
}

// Detail row styling
const style = document.createElement('style');
style.textContent = `
    .exam-details {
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

// Status filter
if (document.getElementById('filterStatus')) {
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
}

// Helper functions for status display
function getStatusBadgeClass(status) {
    const statusClasses = {
        'مجدول': 'primary',
        'قيد_التصحيح': 'warning',
        'تم_الرصد': 'success',
        'ملغى': 'danger',
        null: 'secondary'
    };
    return statusClasses[status] || 'secondary';
}

function getStatusLabel(status) {
    const statusLabels = {
        'مجدول': 'مجدول',
        'قيد_التصحيح': 'قيد التصحيح',
        'تم_الرصد': 'تم الرصد',
        'ملغى': 'ملغى',
        null: 'غير محدد'
    };
    return statusLabels[status] || 'غير محدد';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
