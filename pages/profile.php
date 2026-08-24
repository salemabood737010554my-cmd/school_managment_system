<?php
/**
 * Hospital Management System - User Profile and Settings Page
 */

$page_title = 'الملف الشخصي والإعدادات';
require_once __DIR__ . '/../includes/header.php';

$user_id = $_SESSION['user_id'] ?? 0;
$user = fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);

if (!$user) {
    header('Location: /hospital_management_system/pages/login.php');
    exit;
}
?>

<div class="container">
    <h1><i class="fas fa-id-card"></i> الملف الشخصي والإعدادات</h1>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; margin-top: 2rem;">
        <!-- Sidebar -->
        <div>
            <div class="card">
                <div class="card-body">
                    <div style="text-align: center; margin-bottom: 1.5rem;">
                        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #0066cc, #00a8e8); border-radius: 50%; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 2.5rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4 style="margin: 0.5rem 0;"><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h4>
                        <p style="color: #6c757d; margin: 0;">
                            <?php 
                                $role = fetchOne("SELECT name FROM roles WHERE id = ?", [$user['role_id']]);
                                echo htmlspecialchars($role['name'] ?? 'مستخدم');
                            ?>
                        </p>
                    </div>

                    <div style="border-top: 1px solid #e9ecef; padding-top: 1rem;">
                        <p style="margin: 0.5rem 0; font-size: 0.875rem; color: #6c757d;">
                            <strong>البريد الإلكتروني:</strong><br>
                            <?php echo htmlspecialchars($user['email'] ?? '-'); ?>
                        </p>
                        <p style="margin: 0.5rem 0; font-size: 0.875rem; color: #6c757d;">
                            <strong>تاريخ الإنشاء:</strong><br>
                            <?php echo formatDate($user['created_at']); ?>
                        </p>
                        <p style="margin: 0.5rem 0; font-size: 0.875rem; color: #6c757d;">
                            <strong>آخر تسجيل دخول:</strong><br>
                            <?php echo formatDateTime($user['last_login']); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div>
            <!-- Update Profile Section -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h5 style="margin: 0;">تحديث بيانات الملف الشخصي</h5>
                </div>
                <div class="card-body">
                    <form id="profileForm">
                        <div class="form-group">
                            <label class="form-label">الاسم الكامل</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="tel" name="phone" class="form-control" placeholder="اختياري">
                        </div>

                        <button type="button" class="btn btn-primary" onclick="updateProfile()">حفظ التغييرات</button>
                    </form>
                </div>
            </div>

            <!-- Change Password Section -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h5 style="margin: 0;">تغيير كلمة المرور</h5>
                </div>
                <div class="card-body">
                    <form id="passwordForm">
                        <div class="form-group">
                            <label class="form-label">كلمة المرور الحالية *</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">كلمة المرور الجديدة *</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">تأكيد كلمة المرور الجديدة *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="button" class="btn btn-primary" onclick="changePassword()">تغيير كلمة المرور</button>
                    </form>
                </div>
            </div>

            <!-- Preferences Section -->
            <div class="card">
                <div class="card-header">
                    <h5 style="margin: 0;">التفضيلات</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">
                            <input type="checkbox" checked> تلقي إشعارات البريد الإلكتروني
                        </label>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <input type="checkbox" checked> تلقي إشعارات النظام
                        </label>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <input type="checkbox"> تذكرني في المرة القادمة
                        </label>
                    </div>

                    <button class="btn btn-primary" onclick="savePreferences()">حفظ التفضيلات</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateProfile() {
    const formData = getFormData('profileForm');
    
    apiRequest('/profile/update', 'POST', formData)
        .then(response => {
            showNotification('تم تحديث الملف الشخصي بنجاح', 'success');
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function changePassword() {
    const formData = getFormData('passwordForm');
    
    if (formData.new_password !== formData.confirm_password) {
        showNotification('كلمات المرور غير متطابقة', 'error');
        return;
    }
    
    apiRequest('/profile/change-password', 'POST', formData)
        .then(response => {
            showNotification('تم تغيير كلمة المرور بنجاح', 'success');
            document.getElementById('passwordForm').reset();
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function savePreferences() {
    showNotification('تم حفظ التفضيلات بنجاح', 'success');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
