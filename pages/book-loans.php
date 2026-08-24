<?php
/**
 * School Management System - Book Loans Page
 */

$page_title = 'إعارة الكتب';
require_once __DIR__ . '/../includes/header.php';

// Get active book loans
$activeLoans = fetchAll(
    "SELECT bl.*, s.full_name as student_name, s.student_id, lb.book_title, lb.book_isbn, u.full_name as teacher_name
     FROM book_loans bl
     JOIN students s ON bl.student_id = s.id
     JOIN library_books lb ON bl.book_id = lb.id
     LEFT JOIN teachers t ON bl.teacher_id = t.id
     LEFT JOIN users u ON t.user_id = u.id
     WHERE bl.status IN ('معار', 'متأخر')
     ORDER BY bl.loan_date DESC"
);

// Get loan history
$loanHistory = fetchAll(
    "SELECT bl.*, s.full_name as student_name, s.student_id, lb.book_title, lb.book_isbn, u.full_name as teacher_name
     FROM book_loans bl
     JOIN students s ON bl.student_id = s.id
     JOIN library_books lb ON bl.book_id = lb.id
     LEFT JOIN teachers t ON bl.teacher_id = t.id
     LEFT JOIN users u ON t.user_id = u.id
     ORDER BY bl.loan_date DESC
     LIMIT 50"
);

// Get books for dropdown
$books = fetchAll(
    "SELECT id, book_title, book_isbn, available_copies FROM library_books WHERE available_copies > 0 ORDER BY book_title"
);

// Get students for dropdown
$students = fetchAll(
    "SELECT id, full_name, student_id FROM students ORDER BY full_name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-book"></i> إعارة الكتب</h1>
        <button class="btn btn-primary" onclick="showModal('loanModal')">
            <i class="fas fa-plus"></i> إعارة كتاب جديد
        </button>
    </div>

    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الكتب المعارة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo count(array_filter($activeLoans, function($l) { return $l['status'] === 'معار'; })); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">📚</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الكتب المتأخرة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #dc3545;">
                            <?php echo count(array_filter($activeLoans, function($l) { return $l['status'] === 'متأخر'; })); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">⏰</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Loans -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h4 style="margin: 0;">الإعارات النشطة</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($activeLoans)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>الكتاب</th>
                                <th>ISBN</th>
                                <th>تاريخ الإعارة</th>
                                <th>تاريخ الاستحقاق</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeLoans as $loan): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($loan['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($loan['book_title']); ?></td>
                                    <td><?php echo htmlspecialchars($loan['book_isbn'] ?? '-'); ?></td>
                                    <td><?php echo formatDate($loan['loan_date']); ?></td>
                                    <td><?php echo formatDate($loan['due_date']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $loan['status'] === 'متأخر' ? 'danger' : 'info'; ?>">
                                            <?php echo $loan['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="returnBook(<?php echo $loan['id']; ?>)" title="إرجاع"><i class="fas fa-check"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteLoan(<?php echo $loan['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد إعارات نشطة</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Loan History -->
    <div class="card">
        <div class="card-header">
            <h4 style="margin: 0;">سجل الإعارات</h4>
        </div>
        <div class="card-body">
            <?php if (!empty($loanHistory)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>الكتاب</th>
                                <th>تاريخ الإعارة</th>
                                <th>تاريخ الاستحقاق</th>
                                <th>تاريخ الإرجاع</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loanHistory as $loan): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($loan['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($loan['book_title']); ?></td>
                                    <td><?php echo formatDate($loan['loan_date']); ?></td>
                                    <td><?php echo formatDate($loan['due_date']); ?></td>
                                    <td><?php echo $loan['return_date'] ? formatDate($loan['return_date']) : '-'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $loan['status'] === 'تم_الإرجاع' ? 'success' : ($loan['status'] === 'مفقود' ? 'danger' : 'info'); ?>">
                                            <?php echo $loan['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا يوجد سجل إعارات</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Loan Book Modal -->
<div id="loanModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إعارة كتاب</h5>
            <button class="modal-close" onclick="hideModal('loanModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="loanForm">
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
                    <label class="form-label">الكتاب *</label>
                    <select name="book_id" class="form-control" required id="bookSelect">
                        <option value="">اختر الكتاب</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?php echo $book['id']; ?>" data-available="<?php echo $book['available_copies']; ?>">
                                <?php echo htmlspecialchars($book['book_title']); ?> (المتاح: <?php echo $book['available_copies']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">تاريخ الاستحقاق *</label>
                    <input type="date" name="due_date" class="form-control" required>
                    <small style="color: #6c757d;" id="availableWarning"></small>
                </div>

                <div class="form-group">
                    <label class="form-label">الملاحظات</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="أي ملاحظات إضافية"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('loanModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveLoan()">إعارة</button>
        </div>
    </div>
</div>

<script>
    // Update available warning when book is selected
    document.getElementById('bookSelect').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        const available = selected.getAttribute('data-available');
        const warning = document.getElementById('availableWarning');
        
        if (available) {
            warning.textContent = `النسخ المتاحة: ${available}`;
        }
    });

    function saveLoan() {
        const formData = getFormData('loanForm');
        const id = parseInt(formData.id || 0, 10);

        if (id > 0) {
            apiRequest('/book-loans/update', 'POST', formData)
                .then(resp => {
                    showNotification('تم تحديث الإعارة بنجاح', 'success');
                    hideModal('loanModal');
                    setTimeout(() => location.reload(), 1200);
                })
                .catch(err => console.error('Error:', err));
        } else {
            apiRequest('/book-loans/add', 'POST', formData)
                .then(response => {
                    showNotification('تم إعارة الكتاب بنجاح', 'success');
                    hideModal('loanModal');
                    setTimeout(() => location.reload(), 1500);
                })
                .catch(error => console.error('Error:', error));
        }
    }

    function returnBook(id) {
        if (!confirmAction('هل تريد تسجيل إرجاع هذا الكتاب؟')) return;

        apiRequest('/book-loans/return', 'POST', { id: id })
            .then(response => {
                showNotification('تم تسجيل إرجاع الكتاب بنجاح', 'success');
                setTimeout(() => location.reload(), 1000);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }

    function deleteLoan(id) {
        if (!confirmAction('هل تريد حذف هذه الإعارة؟')) return;

        apiRequest('/book-loans/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف الإعارة بنجاح', 'success');
                setTimeout(() => location.reload(), 1000);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
