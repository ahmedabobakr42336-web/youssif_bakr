<?php
session_start();
$cart = $_SESSION['cart'] ?? [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>سلة المشتريات</title>
  <style>
    body { font-family: 'Cairo', sans-serif; background:#f9f9f9; padding:20px; }
    h1 { text-align:center; color:#2e7d32; }
    table { width:80%; margin:20px auto; border-collapse:collapse; background:#fff; }
    th, td { border:1px solid #ddd; padding:10px; text-align:center; }
    th { background:#2e7d32; color:#fff; }
    img { width:60px; }
    .total { font-weight:bold; font-size:18px; margin:20px auto; text-align:center; }
    a.button { display:inline-block; padding:10px 20px; background:#2e7d32; color:#fff; text-decoration:none; border-radius:8px; }
  </style>
</head>
<body>
  <h1>🛒 سلة المشتريات</h1>

  <?php if (empty($cart)): ?>
    <p style="text-align:center;">السلة فارغة.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>الصورة</th>
        <th>المنتج</th>
        <th>السعر</th>
        <th>الكمية</th>
        <th>الإجمالي</th>
      </tr>
      <?php 
      $grandTotal = 0;
      foreach ($cart as $item): 
        $total = $item['price'] * $item['quantity'];
        $grandTotal += $total;
      ?>
      <tr>
        <td><img src="<?= htmlspecialchars($item['image']) ?>" alt=""></td>
        <td><?= htmlspecialchars($item['name']) ?></td>
        <td><?= $item['price'] ?> ج</td>
        <td><?= $item['quantity'] ?></td>
        <td><?= $total ?> ج</td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div class="total">المجموع الكلي: <?= $grandTotal ?> ج</div>
    <div style="text-align:center;">
      <a href="checkout.php" class="button">إتمام الشراء ✅</a>
    </div>
  <?php endif; ?>
</body>
</html>
