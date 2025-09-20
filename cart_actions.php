<?php
session_start();
require 'db.php';

// إضافة منتج
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $id = $_POST['id'];
    $item = [
        "id"       => $id,
        "name"     => $_POST['name'],
        "price"    => floatval($_POST['price']),
        "image"    => $_POST['image'],
        "quantity" => max(1, intval($_POST['quantity']))
    ];

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += $item['quantity'];
    } else {
        $_SESSION['cart'][$id] = $item;
    }

    echo json_encode(['success'=>true, 'cart_count'=>array_sum(array_column($_SESSION['cart'],'quantity'))]);
    exit;
}

// تحديث الكمية
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = $_POST['id'];
    $qty = max(1, intval($_POST['quantity']));
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] = $qty;
    }

    echo json_encode(['success'=>true, 'cart_count'=>array_sum(array_column($_SESSION['cart'],'quantity'))]);
    exit;
}

// حذف منتج
if (isset($_POST['action']) && $_POST['action'] === 'remove') {
    $id = $_POST['id'];
    unset($_SESSION['cart'][$id]);
    echo json_encode(['success'=>true, 'cart_count'=>array_sum(array_column($_SESSION['cart'],'quantity'))]);
    exit;
}

// مسح السلة
if (isset($_POST['action']) && $_POST['action'] === 'clear') {
    unset($_SESSION['cart']);
    echo json_encode(['success'=>true, 'cart_count'=>0]);
    exit;
}
?>
