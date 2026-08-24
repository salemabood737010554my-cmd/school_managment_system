<?php
/**
 * School Management System - Invoices Management Page
 */

$page_title = 'إدارة الفواتير والرسوم';
require_once __DIR__ . '/../includes/header.php';

// Get all invoices
$invoices = fetchAll(
    "SELECT i.*, s.full_name as student_name, s.student_id
     FROM invoices i
     JOIN students s ON i.student_id = s.id
     ORDER BY i.created_at DESC"
);

// Get statistics
$totalRevenue = fetchOne("SELECT SUM(total_amount) as total FROM invoices WHERE status = 'مدفوعة'")['total'] ?? 0;
$pendingAmount = fetchOne("SELECT SUM(total_amount) as total FROM invoices WHERE status = 'مسودة'")['total'] ?? 0;
$paidInvoices = fetchOne("SELECT COUNT(*) as count FROM invoices WHERE status = 'مدفوعة'")['count'] ?? 0;

// Get students for dropdown
$students = fetchAll(
    "SELECT id, full_name, student_id FROM students ORDER BY full_name"
);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-receipt"></i> إدارة الفواتير والرسوم</h1>
        <button class="btn btn-primary" onclick="showModal('addInvoiceModal')">
            <i class="fas fa-plus"></i> إنشاء فاتورة جديدة
        </button>
    </div>

    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">إجمالي الإيرادات</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 1.75rem; color: #28a745;">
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
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">المبالغ المعلقة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 1.75rem; color: #ffc107;">
                            <?php echo formatCurrency($pendingAmount); ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">⏳</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: #6c757d; margin: 0; font-size: 0.875rem;">الفواتير المدفوعة</p>
                        <h3 style="margin: 0.5rem 0 0 0; font-size: 2rem; color: #0066cc;">
                            <?php echo $paidInvoices; ?>
                        </h3>
                    </div>
                    <div style="font-size: 2.5rem; opacity: 0.3;">✅</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن الطالب أو رقم الفاتورة...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <select class="form-control" id="filterStatus">
                        <option value="">جميع الحالات</option>
                        <option value="مسودة" selected>مسودة</option>
                        <option value="مدفوعة">مدفوعة</option>
                        <option value="مدفوعة_جزئياً">مدفوعة جزئياً</option>
                        <option value="ملغاة">ملغاة</option>
                        <option value="مؤجلة">مؤجلة</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($invoices)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>رقم الفاتورة</th>
                                <th>الطالب</th>
                                <th>المبلغ</th>
                                <th>التاريخ</th>
                                <th>نوع الرسوم</th>
                                <th>الحالة</th>
                                <th>الملاحظات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($inv['invoice_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($inv['student_name']); ?></td>
                                    <td><?php echo formatCurrency($inv['total_amount']); ?></td>
                                    <td><?php echo formatDate($inv['created_at']); ?></td>
                                    <td>
                                        <span style="display: inline-block; padding: 0.5rem 0.85rem; font-size: 0.8rem; font-weight: 700; border-radius: 20px; background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%); color: white;">
                                            <?php echo htmlspecialchars($inv['service_type'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo getStatusBadgeClass($inv['status']); ?>">
                                            <?php echo htmlspecialchars($inv['status'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($inv['notes'] ?? '', 0, 30)); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="viewInvoice(<?php echo $inv['id']; ?>)" title="عرض التفاصيل"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-sm btn-warning" onclick="editInvoice(<?php echo $inv['id']; ?>)" title="تعديل"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteInvoice(<?php echo $inv['id']; ?>)" title="حذف"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا توجد فواتير</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Invoice Modal -->
<div id="viewInvoiceModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">تفاصيل الفاتورة</h5>
            <button class="modal-close" onclick="hideModal('viewInvoiceModal')">×</button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <div>
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>رقم الفاتورة</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem;" id="viewInvoiceNumber">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>نوع الرسوم</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem; font-weight: bold; color: #0066cc;" id="viewServiceType">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>الطالب</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem;" id="viewStudentName">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>التاريخ</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem;" id="viewCreatedAt">-</p>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>الحالة</strong></p>
                    <p style="margin: 0.5rem 0 0 0;" id="viewStatus" class="badge badge-secondary">-</p>
                </div>
            </div>
            <hr style="margin: 1.5rem 0;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div style="background: #f0f7ff; padding: 1rem; border-radius: 4px; text-align: center;">
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>المبلغ الأساسي</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.2rem; color: #0066cc; font-weight: bold;" id="viewSubtotal">0</p>
                </div>
                <div style="background: #fff3cd; padding: 1rem; border-radius: 4px; text-align: center;">
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>الضريبة</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.2rem; color: #ffc107; font-weight: bold;" id="viewTaxAmount">0</p>
                </div>
                <div style="background: #d4edda; padding: 1rem; border-radius: 4px; text-align: center;">
                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>الإجمالي</strong></p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 1.2rem; color: #28a745; font-weight: bold;" id="viewTotalAmount">0</p>
                </div>
            </div>
            <div>
                <p style="margin: 0; color: #6c757d; font-size: 0.875rem;"><strong>الملاحظات</strong></p>
                <p style="margin: 0.5rem 0 0 0; padding: 0.75rem; background: #f8f9fa; border-radius: 4px;" id="viewNotes">-</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewInvoiceModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add Invoice Modal -->
<div id="addInvoiceModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إنشاء فاتورة جديدة</h5>
            <button class="modal-close" onclick="hideModal('addInvoiceModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="invoiceForm">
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
                    <label class="form-label">نوع الرسوم *</label>
                    <select name="service_type" class="form-control" required>
                        <option value="">اختر نوع الرسوم</option>
                        <option value="رسوم دراسية">رسوم دراسية</option>
                        <option value="رسوم نشاط">رسوم نشاط</option>
                        <option value="رسوم نقل">رسوم نقل</option>
                        <option value="رسوم كتب">رسوم كتب</option>
                        <option value="رسوم زيارات">رسوم زيارات</option>
                        <option value="أخرى">أخرى</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">المبلغ *</label>
                    <input type="number" name="total_amount" class="form-control" required min="0" step="0.01">
                </div>

                <div class="form-group">
                    <label class="form-label">حالة الفاتورة *</label>
                    <select name="status" class="form-control" required>
                        <option value="">اختر الحالة</option>
                        <option value="مسودة">مسودة</option>
                        <option value="صادرة">صادرة</option>
                        <option value="مدفوعة">مدفوعة</option>
                        <option value="مدفوعة_جزئياً">مدفوعة جزئياً</option>
                        <option value="ملغاة">ملغاة</option>
                        <option value="مؤجلة">مؤجلة</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">الملاحظات</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addInvoiceModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveInvoice()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveInvoice() {
    const formData = getFormData('invoiceForm');
    const id = parseInt(formData.id || 0, 10);

    if (id > 0) {
        apiRequest('/invoices/update', 'POST', formData)
            .then(resp => {
                showNotification('تم تحديث الفاتورة بنجاح', 'success');
                hideModal('addInvoiceModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(err => console.error('Error:', err));
    } else {
        apiRequest('/invoices/add', 'POST', formData)
            .then(response => {
                showNotification('تم إنشاء الفاتورة بنجاح', 'success');
                hideModal('addInvoiceModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewInvoice(id) {
    apiRequest('/invoices/get', 'GET', { id: id })
        .then(resp => {
            const inv = resp.data || resp;
            if (!inv) { showNotification('لم يتم العثور على الفاتورة', 'danger'); return; }

            // Populate view modal with invoice details
            document.getElementById('viewInvoiceNumber').textContent = inv.invoice_number || '-';
            document.getElementById('viewStudentName').textContent = inv.student_name || '-';
            document.getElementById('viewServiceType').textContent = inv.service_type || '-';
            document.getElementById('viewStatus').textContent = inv.status || '-';
            document.getElementById('viewStatus').className = 'badge badge-' + getStatusBadgeClass(inv.status);
            document.getElementById('viewCreatedAt').textContent = inv.created_at || '-';
            document.getElementById('viewSubtotal').textContent = inv.subtotal || '0';
            document.getElementById('viewTaxAmount').textContent = inv.tax_amount || '0';
            document.getElementById('viewTotalAmount').textContent = inv.total_amount || '0';
            document.getElementById('viewNotes').textContent = inv.notes || 'لا توجد ملاحظات';

            showModal('viewInvoiceModal');
        })
        .catch(err => {
            console.error('Error fetching invoice:', err);
            showNotification('فشل تحميل بيانات الفاتورة', 'danger');
        });
}

function editInvoice(id) {
    apiRequest('/invoices/get', 'GET', { id: id })
        .then(resp => {
            const inv = resp.data || resp;
            if (!inv) { showNotification('لم يتم العثور على الفاتورة', 'danger'); return; }

            // Set form values
            document.getElementById('invoiceForm').elements['id'].value = inv.id;
            document.getElementById('invoiceForm').elements['student_id'].value = inv.student_id || '';
            document.getElementById('invoiceForm').elements['total_amount'].value = inv.total_amount || 0;
            document.getElementById('invoiceForm').elements['notes'].value = inv.notes || '';
            // Set status field value
            const statusSelect = document.querySelector('select[name="status"]');
            if (statusSelect) statusSelect.value = inv.status || '';
            
            // Set service_type select value
            const serviceTypeSelect = document.querySelector('select[name="service_type"]');
            if (serviceTypeSelect) {
                serviceTypeSelect.value = inv.service_type || '';
            }

            showModal('addInvoiceModal');
        })
        .catch(err => {
            console.error('Error fetching invoice:', err);
            showNotification('فشل تحميل بيانات الفاتورة', 'danger');
        });
}

function deleteInvoice(id) {
    if (!confirmAction('هل تريد حذف هذه الفاتورة؟')) return;

    apiRequest('/invoices/delete', 'POST', { id: id })
        .then(response => {
            showNotification('تم حذف الفاتورة بنجاح', 'success');
            setTimeout(() => location.reload(), 1000);
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('فشل حذف الفاتورة', 'danger');
        });
}

function getStatusBadgeClass(status) {
        const classes = {
        'مسودة': 'secondary',
        'صادرة': 'info',
        'مدفوعة': 'success',
        'مدفوعة_جزئياً': 'warning',
            'ملغاة': 'danger',
            'مؤجلة': 'warning'
    };
    return classes[status] || 'secondary';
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
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
