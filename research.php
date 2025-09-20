<?php
session_start();
require 'db.php'; // يجب أن يحتوي على $pdo = new PDO(...);

// ========= إضافة منتج للسلة =========
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_to_cart'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $image = trim($_POST['image']);
    $qty = max(1, intval($_POST['quantity']));

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += $qty;
    } else {
        $_SESSION['cart'][$id] = [
            "id" => $id,
            "name" => $name,
            "price" => $price,
            "image" => $image,
            "quantity" => $qty
        ];
    }

    $_SESSION['success'] = "✅ تم إضافة المنتج ($name) × $qty إلى السلة.";
    header("Location: " . $_SERVER['PHP_SELF'] . "?q=" . urlencode($_GET['q'] ?? ""));
    exit;
}

// ========= البحث عن المنتجات =========
$query = "";
$products = [];

if (!empty($_GET['q'])) {
    $query = trim($_GET['q']);
    $like = "%{$query}%";
    $stmt = $pdo->prepare("SELECT id, name, price, weight, image FROM products WHERE name LIKE ? OR weight LIKE ? OR price LIKE ?");
    $stmt->execute([$like, $like, $like]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ========= حساب عداد السلة =========
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>🌿 عطارة يوسف بكر</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Cairo',sans-serif;background:#f9f9f9;min-height:100vh}
header{background:#fff;padding:15px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 12px rgba(0,0,0,0.1);position:sticky;top:0}
header h2{color:#2e7d32;font-size:24px}
.search-box input{padding:10px 14px;border:2px solid #c8e6c9;border-radius:12px;width:240px;font-size:15px}
.search-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px;padding:20px}
.product-card{background:#fff;border-radius:14px;box-shadow:0 6px 16px rgba(0,0,0,0.1);padding:18px;text-align:center}
.product-card img{width:100%;height:170px;object-fit:cover;border-radius:10px;margin-bottom:12px}
.product-card h3{font-size:18px;margin:8px 0;color:#2e7d32}
.product-card p{margin:4px 0;font-size:14px;color:#555}
.qty-box{display:flex;justify-content:center;align-items:center;margin:10px 0}
.qty-box button{padding:5px 10px;border:none;background:#2e7d32;color:#fff;font-size:18px;border-radius:6px;cursor:pointer}
.qty-box input{width:40px;text-align:center;margin:0 5px;font-size:16}
.add-btn{background:#ff9800;color:#fff;padding:10px 16px;border:none;border-radius:10px;cursor:pointer;font-size:15px;margin-top:8px}
.add-btn:hover{background:#e68900}
@media(max-width:600px){header{flex-direction:column;gap:10px}.search-box input{width:100%}}
</style>
</head>
<body>

<header>
    <h2>🌿 عطارة يوسف بكر</h2>
    <div class="search-box">
        <form method="get" action="">
            <input type="text" name="q" placeholder="🔍 ابحث عن منتج..." value="<?php echo htmlspecialchars($query); ?>">
            <button type="submit" style="padding:8px 12px;margin-left:5px;border:none;border-radius:8px;background:#2e7d32;color:#fff;cursor:pointer;">بحث</button>
        </form>
    </div>
    <div style="display:flex;align-items:center;gap:10px">
        <a href="index.php" style="padding:8px 12px;border-radius:8px;background:#555;color:#fff;text-decoration:none;">🏠 الرئيسية</a>
        <a href="cart.php" style="color:#2e7d32;font-weight:bold">
            🛒 السلة (<?php echo $cart_count; ?>)
        </a>
    </div>
</header>


<section class="search-results">
<?php if ($query === ""): ?>
    <p style="grid-column:1/-1;text-align:center;color:#777;">اكتب كلمة للبحث 👆</p>
<?php elseif (empty($products)): ?>
    <p style="grid-column:1/-1;text-align:center;color:#777;">❌ لا توجد نتائج</p>
<?php else: ?>
    <?php foreach ($products as $p): ?>
    <div class="product-card">
        <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
        <p>💰 <?php echo htmlspecialchars($p['price']); ?> ج</p>
        <p>⚖️ <?php echo htmlspecialchars($p['weight']); ?></p>

        <form method="post" action="">
            <div class="qty-box">
                <button type="button" onclick="changeQty(this,-1)">-</button>
                <input type="text" name="quantity" value="1" readonly>
                <button type="button" onclick="changeQty(this,1)">+</button>
            </div>
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($p['name']); ?>">
            <input type="hidden" name="price" value="<?php echo $p['price']; ?>">
            <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
            <button type="submit" name="add_to_cart" class="add-btn">🛒 أضف إلى السلة</button>
        </form>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</section>

<script>
function changeQty(btn,delta){
    let input = btn.parentElement.querySelector("input[name='quantity']");
    let val = parseInt(input.value) || 1;
    val += delta;
    if(val < 1) val = 1;
    input.value = val;
}
</script>

<?php if (isset($_SESSION['success'])): ?>
<script>
alert("<?php echo $_SESSION['success']; ?>");
</script>
<?php unset($_SESSION['success']); endif; ?>

</body>
</html>
