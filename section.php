<?php
require 'db.php';

$section_id = $_GET['id'] ?? 0;

// جلب بيانات القسم
$sectionStmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$sectionStmt->execute([$section_id]);
$section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

if (!$section) {
    die("<h2 style='color:red; text-align:center;'>⚠️ القسم غير موجود</h2>");
}

// جلب المنتجات الخاصة بالقسم
$productsStmt = $pdo->prepare("SELECT * FROM products WHERE category = ?");
$productsStmt->execute([$section['key_name']]);
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($section['display_name']) ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    body { font-family: Tahoma, Arial; background:#f9f9f9; margin:0; }
    header { background:#2e7d32; color:#fff; padding:15px; display:flex; justify-content:space-between; align-items:center; }
    #cart-count { background:red; padding:2px 8px; border-radius:50%; font-weight:bold; }
    .products { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:15px; padding:20px; }
    .product { background:#fff; border-radius:8px; padding:15px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; }
    .product img { width:100%; height:160px; object-fit:cover; border-radius:8px; }
    .quantity-controls { display:flex; justify-content:center; align-items:center; gap:10px; margin:10px 0; }
    .quantity-controls button { width:35px; height:35px; border:none; border-radius:50%; background:#ddd; cursor:pointer; font-size:18px; }
    .quantity { min-width:20px; font-weight:bold; font-size:16px; }
    .add-to-cart-btn { background:#2e7d32; color:#fff; padding:8px 12px; border:none; border-radius:6px; cursor:pointer; }
  </style>
</head>
<body>
  <header>
    <h2><?= htmlspecialchars($section['display_name']) ?></h2>
    <div>🛒 سلة: <span id="cart-count">0</span></div>
  </header>

  <section class="products">
    <?php foreach ($products as $p): 
      $final = $p['discount'] > 0 
        ? $p['price'] - ($p['price'] * $p['discount'] / 100) 
        : $p['price'];
    ?>
      <div class="product" 
           data-id="<?= (int)$p['id'] ?>"
           data-name="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
           data-price="<?= $final ?>">
        <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
        <strong><?= htmlspecialchars($p['name']) ?></strong>
        <p>
          <?php if ($p['discount'] > 0): ?>
            <span style="text-decoration:line-through;color:red;"><?= $p['price'] ?> ج</span>
            <span style="color:green;font-weight:bold;"><?= $final ?> ج</span>
          <?php else: ?>
            <?= $p['price'] ?> ج
          <?php endif; ?>
        </p>

        <div class="quantity-controls">
          <button onclick="decreaseQty(this)">−</button>
          <span class="quantity">1</span>
          <button onclick="increaseQty(this)">+</button>
        </div>

        <button class="add-to-cart-btn" onclick="addToCart(this)">أضف إلى السلة</button>
      </div>
    <?php endforeach; ?>
  </section>

  <script src="script.js"></script>
</body>
</html>
