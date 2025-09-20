<?php


// حساب عدد المنتجات في السلة
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($sectionTitle ?? "العطارة") ?></title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="script.js" defer></script>
</head>
<body>

<header>
  <h1><a href="index.php"><img src="logo.png" class="logo" alt="Logo"></a></h1>
  <nav>
    <a href="index.php"><i class="fa-solid fa-house"></i> الرئيسية</a>
    <a href="cart.php"><i class="fa-solid fa-cart-shopping"></i> سلة 
        <span id="cart-count" data-count="<?= $cartCount ?>" 
              style="<?= $cartCount>0?'display:inline-block;':'display:none;' ?>">
              <?= $cartCount>0 ? $cartCount : '' ?>
        </span>
    </a>
    <a href="#"><i class="fa-solid fa-user"></i> حساب</a>
  </nav>
  <h2>مرحبا بكم في عطاره يوسف بكر <?= htmlspecialchars($sectionTitle ?? " ") ?> 🌿</h2>
</header>
