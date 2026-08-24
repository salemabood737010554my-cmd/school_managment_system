<?php
/**
 * School Management System - Student Details Page
 */

$page_title = 'تفاصيل الطالب';
require_once __DIR__ . '/../includes/header.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo '<div class="container"><p>معرف الطالب غير صالح.</p></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$student = fetchOne('SELECT * FROM students WHERE id = ?', [$id]);
if (!$student) {
    echo '<div class="container"><p>الطالب غير موجود.</p></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <h1>تفاصيل الطالب: <?php echo htmlspecialchars($student['full_name']); ?></h1>
        <div>
            <a class="btn btn-primary" href="/school_management_system1/pages/students.php">عودة إلى القائمة</a>
            <button class="btn btn-info" onclick="editStudent(<?php echo $student['id']; ?>)">تعديل</button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <p><strong>رقم الطالب:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
            <p><strong>الاسم الكامل:</strong> <?php echo htmlspecialchars($student['full_name']); ?></p>
            <p><strong>الجنس:</strong> <?php echo htmlspecialchars($student['gender']); ?></p>
            <p><strong>تاريخ الميلاد:</strong> <?php echo formatDate($student['date_of_birth']); ?></p>
            <p><strong>الهاتف:</strong> <?php echo htmlspecialchars($student['phone'] ?? '-'); ?></p>
            <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($student['email'] ?? '-'); ?></p>
            <p><strong>العنوان:</strong> <?php echo nl2br(htmlspecialchars($student['address'] ?? '-')); ?></p>
            <p><strong>المدينة:</strong> <?php echo htmlspecialchars($student['city'] ?? '-'); ?></p>
            <p><strong>حالة التسجيل:</strong> <?php echo htmlspecialchars($student['enrollment_status'] ?? '-'); ?></p>
            <p><strong>اسم ولي الأمر:</strong> <?php echo htmlspecialchars($student['parent_guardian_name'] ?? '-'); ?></p>
            <p><strong>هاتف ولي الأمر:</strong> <?php echo htmlspecialchars($student['parent_guardian_phone'] ?? '-'); ?></p>
            <p><strong>جهة الاتصال في الطوارئ:</strong> <?php echo htmlspecialchars($student['emergency_contact_name'] ?? '-'); ?> — <?php echo htmlspecialchars($student['emergency_contact_phone'] ?? '-'); ?></p>
        </div>
    </div>
</div>

<script>
function editStudent(id) {
    // Reuse existing students page edit modal by navigating and opening modal via URL param
    // Simpler: open students page and then call editStudent there — we can redirect with fragment
    window.location.href = '/school_management_system1/pages/students.php#edit-' + id;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>