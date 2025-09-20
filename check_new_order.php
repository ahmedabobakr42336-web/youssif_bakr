<?php
session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "فشل الاتصال بقاعدة البيانات"]));
}

// جلب آخر أوردر
$result = $conn->query("SELECT id FROM orders ORDER BY id DESC LIMIT 1");
$row = $result->fetch_assoc();
$lastOrderId = $row['id'] ?? 0;

// قارنه مع آخر ID شافه السيشن
$lastSeenOrder = $_SESSION['last_seen_order'] ?? 0;
$newOrder = false;

if ($lastOrderId > $lastSeenOrder) {
    $newOrder = true;
    $_SESSION['last_seen_order'] = $lastOrderId;
}

echo json_encode(["newOrder" => $newOrder]);
$conn->close();
