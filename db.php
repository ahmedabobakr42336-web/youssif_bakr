<?php
// مثال للاتصال بقاعدة البيانات باستخدام PDO
$servername = "localhost";
$username = "root";
$password = ""; // خليه فاضي في XAMPP الافتراضي
$dbname   = "attarah";
$charset = 'utf8mb4';
$host = 'localhost';
$dbname = 'attarah';
$user = 'root';
$pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// تعيين ترميز الاتصال (اختياري لكنه مهم للغة العربية)
$conn->set_charset("utf8mb4");
?>
