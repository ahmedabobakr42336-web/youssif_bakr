<?php
session_start();
require 'db.php';

 $successMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $image = $_POST['image'];
    $qty = max(1,intval($_POST['quantity']));
    if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if(isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += $qty;
    } else {
        $_SESSION['cart'][$id] = ['id'=>$id,'name'=>$name,'price'=>$price,'image'=>$image,'quantity'=>$qty];
    }
    $successMessage = "✅ تم إضافة المنتج ($name) × $qty إلى السلة.";
}

$categoryKey = 'grains';
?>
<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1.0'>
  <title>الحبوب و البقوليات</title>
  <link rel='stylesheet' href='style.css'>
  <script src='script.js'></script>
  <style>
.product { position: relative; border:1px solid #ddd; border-radius:12px; padding:10px; margin:10px; width:200px; text-align:center; background:#fff; box-shadow:0 5px 15px rgba(0,0,0,0.1); }
.discount-badge { position:absolute; top:0; left:0; background:red; color:#fff; padding:5px 10px; border-radius:0 0 8px 0; font-size:14px; font-weight:bold; }
.quantity-controls button { margin:0 5px; }
.add-btn { margin-top:10px; background:#2e7d32;color:#fff;padding:8px 12px;border:none;border-radius:6px; cursor:pointer; }
.add-btn:hover { background:#1b5e20; }
#toast { position:fixed; top:20px; right:20px; background:#2e7d32; color:#fff; padding:15px 20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.2); display:none; z-index:1000; }
#toast button { background:transparent; border:none; color:#fff; font-size:16px; margin-left:10px; cursor:pointer; }
</style>
</head>
<body>
<?php require 'header.php'; ?>
<div id='toast'><span id='toast-msg'></span><button onclick='closeToast()'>✖</button></div>
<h1 style='text-align:center;margin:20px 0;'>قسم: الحبوب و البقوليات</h1>
<div class='products' style='display:flex;flex-wrap:wrap;justify-content:center;'>
<?php
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ?");
    $stmt->execute([$categoryKey]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($products as $p): ?>
<div class='product'>
    <?php if($p['discount']>0): ?><div class='discount-badge'><?= $p['discount'] ?>% خصم</div><?php endif; ?>
    <img src='<?= htmlspecialchars($p['image']) ?>' alt='<?= htmlspecialchars($p['name']) ?>' style='width:100%;height:150px;object-fit:cover;border-radius:8px;margin-bottom:10px;'>
    <h3><?= htmlspecialchars($p['name']) ?></h3>
    <p>
        <?php if($p['discount']>0):
            $newPrice = $p['price'] - ($p['price']*$p['discount']/100); ?>
            <span style='text-decoration:line-through;color:red;'><?= number_format($p['price'],2) ?> ج</span>
            <span style='color:green;font-weight:bold;'><?= number_format($newPrice,2) ?> ج</span>
        <?php else: ?>
            <?= number_format($p['price'],2) ?> ج
        <?php endif; ?>
    </p>

    <form method='post' action=''>
        <div class='quantity-controls'>
            <button type='button' onclick='changeQty(this,-1)'>−</button>
            <input type='text' name='quantity' value='1' readonly style='width:30px;text-align:center;'>
            <button type='button' onclick='changeQty(this,1)'>+</button>
        </div>
        <input type='hidden' name='id' value='<?= $p['id'] ?>'>
        <input type='hidden' name='name' value='<?= htmlspecialchars($p['name']) ?>'>
        <input type='hidden' name='price' value='<?= $p['price'] ?>'>
        <input type='hidden' name='image' value='<?= htmlspecialchars($p['image']) ?>'>
        <button type='submit' name='add_to_cart' class='add-btn'>🛒 أضف إلى السلة</button>
    </form>
</div>
<?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
<script>
function changeQty(btn,delta){
    var input = btn.parentElement.querySelector('input[name="quantity"]');
    var val = parseInt(input.value)||1;
    val += delta;
    if(val<1) val=1;
    input.value = val;
}
function showToast(msg){
    var toast = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    toast.style.display='block';
    setTimeout(()=>{ toast.style.display='none'; },3000);
}
function closeToast(){ document.getElementById('toast').style.display='none'; }
<?php if($successMessage != ''): ?>
showToast('<?= addslashes($successMessage); ?>');
<?php endif; ?>
</script>
</body>
</html>