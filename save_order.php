<?php
session_start();
if (!isset($_SESSION['cart']) || count($_SESSION['cart']) === 0) {
    die("⚠️ السلة فارغة");
}

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8");
if ($conn->connect_error) die("فشل الاتصال: " . $conn->connect_error);

// بيانات العميل
$name    = $conn->real_escape_string($_POST['name']);
$phone   = $conn->real_escape_string($_POST['phone']);
$address = $conn->real_escape_string($_POST['address']);
$subtotal = floatval($_POST['subtotal']);
$delivery = floatval($_POST['delivery']);
$total    = floatval($_POST['total']);

// إدخال العميل أولًا
$conn->query("INSERT INTO customers (name, phone, address) VALUES ('$name','$phone','$address')");
$customerId = $conn->insert_id;

// إدخال الطلب
$conn->query("INSERT INTO orders (customer_id, total, delivery, status, created_at) VALUES ($customerId, $total, $delivery, 'new', NOW())");
$orderId = $conn->insert_id;

// إدخال عناصر السلة
foreach($_SESSION['cart'] as $item){
    $product = $conn->real_escape_string($item['name']);
    $price   = floatval($item['price']);
    $qty     = intval($item['quantity']);
    $conn->query("INSERT INTO order_items (order_id, product_name, quantity, price) VALUES ($orderId,'$product',$qty,$price)");
}

// مسح السلة بعد الحفظ
unset($_SESSION['cart']);

// إعادة توجيه مع رسالة نجاح
header("Location: check_out.php?success=1&order_id=$orderId");
exit;
?>
