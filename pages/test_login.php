<?php
// test_login.php — احفظه مؤقتاً ثم افتحه عبر المتصفح: http://localhost/school_management_system1/test_login.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// إعدادات DB — تأكد أنها تطابق config/database.php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'hospital_management';
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "<p>DB connected OK</p>";
} catch (Exception $e) {
    die("<p>DB connection failed: " . htmlspecialchars($e->getMessage()) . "</p>");
}

$username = 'admin'; // غيّر هنا لاختبار مستخدم آخر
$stmt = $pdo->prepare("SELECT id, username, password_hash, is_active FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    echo "<p>User not found for username: " . htmlspecialchars($username) . "</p>";
    exit;
}

echo "<pre>" . print_r($user, true) . "</pre>";

$plain = 'admin123'; // كلمة المرور التي تحاول تسجيل الدخول بها
$hash = $user['password_hash'];

echo "<p>Given password: " . htmlspecialchars($plain) . "</p>";
echo "<p>Stored hash: " . htmlspecialchars($hash) . "</p>";
echo "<p>password_verify result: " . (password_verify($plain, $hash) ? 'TRUE' : 'FALSE') . "</p>";