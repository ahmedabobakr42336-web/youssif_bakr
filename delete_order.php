<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // نحذف الأول المنتجات المرتبطة
    $conn->query("DELETE FROM order_items WHERE order_id=$id");

    // بعد كده نحذف الأوردر نفسه
    $conn->query("DELETE FROM orders WHERE id=$id");
}

$conn->close();
header("Location: orders.php");
exit;
?>
