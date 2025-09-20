<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id     = intval($_GET['id']);
    $status = $_GET['status'];

    $sql = "UPDATE orders SET status=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
}

$conn->close();
header("Location: orders.php"); // يرجعك للصفحة الرئيسية
exit;
?>
