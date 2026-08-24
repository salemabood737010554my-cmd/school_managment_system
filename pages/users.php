<?php
/**
 * School Management System - Users Management Page (Admin Only)
 */

$page_title = 'إدارة المستخدمين';
require_once __DIR__ . '/../includes/header.php';

// Check if user is admin
if (!isset($_SESSION['user_role']) || (strtolower($_SESSION['user_role']) !== 'admin' && $_SESSION['role_id'] != 1)) {
    header('Location: /school_management_system1/pages/dashboard.php');
    exit;
}

// Get all users
$users = fetchAll(
    "SELECT u.*, r.name as role_name
     FROM users u
     LEFT JOIN roles r ON u.role_id = r.id
     ORDER BY u.created_at DESC
     LIMIT 500"
);

// Get roles for dropdown
$roles = fetchAll(
    "SELECT id, name FROM roles ORDER BY name"
);

// Debug: Log the number of users
error_log('Users count: ' . count($users));
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <h1><i class="fas fa-users"></i> إدارة المستخدمين</h1>
        <button class="btn btn-primary" onclick="showModal('addUserModal')">
            <i class="fas fa-plus"></i> إضافة مستخدم جديد
        </button>
    </div>

    <!-- Search -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن المستخدم...">
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-body">
            <?php if (!empty($users)): ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الاسم الكامل</th>
                                <th>الدور</th>
                                <th>تاريخ الإنشاء</th>
                                <th>آخر تسجيل دخول</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['role_name'] ?? '-'); ?></td>
                                    <td><?php echo formatDate($user['created_at']); ?></td>
                                    <td><?php echo formatDate($user['last_login']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $user['is_active'] ? 'نشط' : 'معطل'; ?>
                                        </span>
                                    </td>
                                    <td style="display: flex; gap: 0.5rem; align-items: center;">
                                        <button class="btn btn-sm btn-info" onclick="viewUser(<?php echo $user['id']; ?>)" title="عرض" style="padding: 0.4rem 0.6rem;">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" onclick="editUser(<?php echo $user['id']; ?>)" title="تعديل" style="padding: 0.4rem 0.6rem;">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="resetPassword(<?php echo $user['id']; ?>)" title="إعادة تعيين كلمة المرور" style="padding: 0.4rem 0.6rem;">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)" title="حذف" style="padding: 0.4rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d;">لا يوجد مستخدمون</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View User Modal -->
<div id="viewUserModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">عرض تفاصيل المستخدم</h5>
            <button class="modal-close" onclick="hideModal('viewUserModal')">×</button>
        </div>
        <div class="modal-body">
            <div id="userDetailsContent"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('viewUserModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h5 class="modal-title">إضافة مستخدم جديد</h5>
            <button class="modal-close" onclick="hideModal('addUserModal')">×</button>
        </div>
        <div class="modal-body">
            <form id="userForm">
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">اسم المستخدم *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">الاسم الكامل *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control">
                    <small class="form-text text-muted">اترك الحقل فارغاً إذا لم ترغب بتغيير كلمة المرور عند التعديل.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">الدور *</label>
                    <select name="role_id" class="form-control" required>
                        <option value="">اختر الدور</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['id']; ?>">
                                <?php echo htmlspecialchars($role['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <input type="checkbox" name="is_active" checked> نشط
                    </label>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addUserModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveUser()">حفظ</button>
        </div>
    </div>
</div>

<script>
function saveUser() {
    const formData = getFormData('userForm');
    const id = parseInt(formData.id || 0, 10);

    // If id present -> update, otherwise create
    if (id > 0) {
        // Do not send empty password on update
        if (!formData.password) delete formData.password;

        apiRequest('/users/update', 'POST', formData)
            .then(response => {
                showNotification('تم تحديث المستخدم بنجاح', 'success');
                hideModal('addUserModal');
                setTimeout(() => location.reload(), 1200);
            })
            .catch(error => console.error('Error:', error));
    } else {
        // Creating new user requires password
        if (!formData.password) {
            showNotification('كلمة المرور مطلوبة عند إضافة مستخدم جديد', 'danger');
            return;
        }

        apiRequest('/users/add', 'POST', formData)
            .then(response => {
                showNotification('تم إضافة المستخدم بنجاح', 'success');
                hideModal('addUserModal');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => console.error('Error:', error));
    }
}

function viewUser(id) {
    apiRequest('/users/get', 'GET', { id: id })
        .then(resp => {
            const user = resp.data || resp;
            if (!user) {
                showNotification('لم يتم العثور على المستخدم', 'danger');
                return;
            }

            // Display user details in modal
            const detailsHTML = `
                <div style="display: grid; gap: 1rem;">
                    <div>
                        <label style="font-weight: bold; color: #495057;">اسم المستخدم:</label>
                        <p style="margin: 0.5rem 0 0 0; color: #212529;">${htmlEscape(user.username)}</p>
                    </div>
                    <div>
                        <label style="font-weight: bold; color: #495057;">البريد الإلكتروني:</label>
                        <p style="margin: 0.5rem 0 0 0; color: #212529;">${htmlEscape(user.email)}</p>
                    </div>
                    <div>
                        <label style="font-weight: bold; color: #495057;">الاسم الكامل:</label>
                        <p style="margin: 0.5rem 0 0 0; color: #212529;">${htmlEscape(user.full_name)}</p>
                    </div>
                    <div>
                        <label style="font-weight: bold; color: #495057;">معرّف الدور:</label>
                        <p style="margin: 0.5rem 0 0 0; color: #212529;">${user.role_id}</p>
                    </div>
                    <div>
                        <label style="font-weight: bold; color: #495057;">الحالة:</label>
                        <p style="margin: 0.5rem 0 0 0; color: #212529;">
                            <span class="badge badge-${user.is_active ? 'success' : 'danger'}">
                                ${user.is_active ? 'نشط' : 'معطل'}
                            </span>
                        </p>
                    </div>
                </div>
            `;
            document.getElementById('userDetailsContent').innerHTML = detailsHTML;
            showModal('viewUserModal');
        })
        .catch(err => {
            console.error('Error fetching user:', err);
            showNotification('حدث خطأ أثناء جلب بيانات المستخدم', 'danger');
        });
}

function htmlEscape(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function editUser(id) {
    apiRequest('/users/get', 'GET', { id: id })
        .then(resp => {
            const user = resp.data || resp;
            if (!user) {
                showNotification('لم يتم العثور على المستخدم', 'danger');
                return;
            }

            // Populate form and show modal
            populateForm('userForm', {
                id: user.id,
                username: user.username,
                email: user.email,
                full_name: user.full_name,
                role_id: user.role_id,
                is_active: user.is_active ? 'on' : ''
            });

            // Clear password field
            const pwd = document.querySelector('#userForm [name="password"]');
            if (pwd) pwd.value = '';

            showModal('addUserModal');
        })
        .catch(err => console.error('Error fetching user:', err));
}

function resetPassword(id) {
    if (confirmAction('هل تريد إعادة تعيين كلمة المرور؟')) {
        apiRequest('/users/reset-password', 'POST', { id: id })
            .then(response => {
                showNotification('تم إعادة تعيين كلمة المرور بنجاح', 'success');
                setTimeout(() => location.reload(), 1500);
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
}

function deleteUser(id) {
    if (confirmAction('هل تريد حذف هذا المستخدم؟')) {
        apiRequest('/users/delete', 'POST', { id: id })
            .then(response => {
                showNotification('تم حذف المستخدم بنجاح', 'success');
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
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
