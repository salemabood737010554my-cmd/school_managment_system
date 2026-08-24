<?php
/**
 * School Management System - Library Books Management Page
 */

$page_title = 'إدارة كتب المكتبة';
require_once __DIR__ . '/../includes/header.php';

// Get all library books
$books = fetchAll(
    "SELECT * FROM library_books ORDER BY book_title"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-book"></i> إدارة كتب المكتبة</h1>
        <button class="btn btn-primary" onclick="showModal('addBookModal')">
            <i class="fas fa-plus"></i> إضافة كتاب جديد
        </button>
    </div>

    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الكتب</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo count($books); ?>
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
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">كتب برصيد منخفض</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #dc3545;">
                            <?php 
                                $lowStock = count(array_filter($books, function($b) {
                                    return ($b['available_copies'] ?? 0) <= ($b['reorder_level'] ?? 5);
                                }));
                                echo $lowStock;
                            ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">⚠️</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الكتاب...">
        </div>
    </div>

    <!-- Books Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($books)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>عنوان الكتاب</th>
                                <th>المؤلف</th>
                                <th>ISBN</th>
                                <th>الرصيد الحالي</th>
                                <th>حد إعادة الطلب</th>
                                <th>السعر</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['book_title'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($book['author'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($book['book_isbn'] ?? '-'); ?></td>
                                    <td>
                                        <span style="color: <?php echo ($book['available_copies'] ?? 0) <= ($book['reorder_level'] ?? 5) ? '#dc3545' : '#28a745'; ?>; font-weight: bold;">
                                            <?php echo $book['available_copies'] ?? 0; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $book['reorder_level'] ?? 5; ?></td>
                                    <td><?php echo formatCurrency($book['replacement_cost'] ?? 0); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo ($book['available_copies'] ?? 0) <= ($book['reorder_level'] ?? 5) ? 'danger' : 'success'; ?>">
                                            <?php echo ($book['available_copies'] ?? 0) <= ($book['reorder_level'] ?? 5) ? 'برصيد منخفض' : 'متاح'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="viewBook(<?php echo $book['id']; ?>)" title="عرض"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-info" onclick="editBook(<?php echo $book['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteBook(<?php echo $book['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد كتب</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Book Modal -->
<div id="viewBookModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الكتاب</h5>
            <button class="modal-close" onclick="hideModal('viewBookModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="bookDetails"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewBookModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Book Modal -->
<div id="addBookModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إضافة كتاب جديد</h5>
            <button class="modal-close" onclick="hideModal('addBookModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="bookForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">عنوان الكتاب *</label>
                    <input type="text" name="book_title" class="form-control" required placeholder="مثال: الرياضيات">
                </div>

                <div class="form-group">
                    <label class="form-label">المؤلف</label>
                    <input type="text" name="author" class="form-control" placeholder="اسم المؤلف">
                </div>

                <div class="form-group">
                    <label class="form-label">ISBN</label>
                    <input type="text" name="book_isbn" class="form-control" placeholder="رقم ISBN">
                </div>

                <div class="form-group">
                    <label class="form-label">الناشر</label>
                    <input type="text" name="publisher" class="form-control" placeholder="اسم الناشر">
                </div>

                <div class="form-group">
                    <label class="form-label">سنة النشر</label>
                    <input type="number" name="publication_year" class="form-control" min="1900" max="2099" placeholder="مثال: 2024">
                </div>

                <div class="form-group">
                    <label class="form-label">الفئة</label>
                    <input type="text" name="category" class="form-control" placeholder="مثال: الرياضيات، العلوم">
                </div>

                <div class="form-group">
                    <label class="form-label">إجمالي النسخ *</label>
                    <input type="number" name="total_copies" class="form-control" required min="0" value="1">
                </div>

                <div class="form-group">
                    <label class="form-label">النسخ المتاحة *</label>
                    <input type="number" name="available_copies" class="form-control" required min="0" value="1">
                </div>

                <div class="form-group">
                    <label class="form-label">حد إعادة الطلب</label>
                    <input type="number" name="reorder_level" class="form-control" min="0" value="5">
                </div>

                <div class="form-group">
                    <label class="form-label">سعر الاستبدال</label>
                    <input type="number" name="replacement_cost" class="form-control" min="0" step="0.01" value="0">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addBookModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveBook()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveBook() {
    const formData = getFormData('bookForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/library-books/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث الكتاب بنجاح', 'success');
                hideModal('addBookModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/library-books/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة الكتاب بنجاح', 'success');
                hideModal('addBookModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewBook(id) {
    apiRequest('/library-books/get', 'GET', { id: id })
        .then(resp => {
            const b = resp.data || resp;
            if (!b) {
                showNotification('لم يتم العثور على الكتاب', 'danger');
                return;
            }

            const detailsHtml = `
                <div class="book-details">
                    <div class="detail-row">
                        <strong>عنوان الكتاب:</strong> ${b.book_title || 'غير محدد'}
                    </div>
                    <div class="detail-row">
                        <strong>المؤلف:</strong> ${b.author || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>ISBN:</strong> ${b.book_isbn || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الناشر:</strong> ${b.publisher || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>سنة النشر:</strong> ${b.publication_year || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>الفئة:</strong> ${b.category || '-'}
                    </div>
                    <div class="detail-row">
                        <strong>إجمالي النسخ:</strong> ${b.total_copies || 0}
                    </div>
                    <div class="detail-row">
                        <strong>النسخ المتاحة:</strong> ${b.available_copies || 0}
                    </div>
                    <div class="detail-row">
                        <strong>حد إعادة الطلب:</strong> ${b.reorder_level || 5}
                    </div>
                    <div class="detail-row">
                        <strong>سعر الاستبدال:</strong> ${b.replacement_cost || 0}
                    </div>
                </div>
            `;
            document.getElementById('bookDetails').innerHTML = detailsHtml;
            showModal('viewBookModal');
        })
        .catch(err => console.error('Error fetching book:', err));
}

function editBook(id) {
    apiRequest('/library-books/get', 'GET', { id: id })
        .then(resp => {
            const b = resp.data || resp;
            if (!b) {
                showNotification('لم يتم العثور على الكتاب', 'danger');
                return;
            }

            populateForm('bookForm', {
                id: b.id,
                book_title: b.book_title || '',
                author: b.author || '',
                book_isbn: b.book_isbn || '',
                publisher: b.publisher || '',
                publication_year: b.publication_year || '',
                category: b.category || '',
                total_copies: b.total_copies || 0,
                available_copies: b.available_copies || 0,
                reorder_level: b.reorder_level || 5,
                replacement_cost: b.replacement_cost || 0
            });

            showModal('addBookModal');
        })
        .catch(err => console.error('Error fetching book:', err));
}

function deleteBook(id) {
    if (!confirmAction('هل تريد حذف هذا الكتاب؟')) return;

    apiRequest('/library-books/delete', 'POST', { id: id })
        .then(response => {
            showNotification('تم حذف الكتاب بنجاح', 'success');
            setTimeout(() => location.reload(), 1500);
        })
        .catch(error => {
            console.error('Error deleting book:', error);
        });
}

// Detail row styling
const style = document.createElement('style');
style.textContent = `
    .book-details {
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
