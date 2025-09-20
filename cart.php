<?php
session_start();
require 'db.php';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>🛒 سلة المشتريات</title>
<style>
body {font-family:'Cairo',sans-serif;background:#f9f9f9;padding:20px}
h1 {text-align:center;color:#2e7d32;margin-bottom:20px}
table {width:100%;border-collapse:collapse;background:#fff;box-shadow:0 4px 10px rgba(0,0,0,0.1)}
th,td {padding:12px;text-align:center;border-bottom:1px solid #ddd}
th {background:#2e7d32;color:#fff}
img {width:60px;height:60px;object-fit:cover;border-radius:8px}
.qty-input {width:50px;text-align:center}
.btn {padding:6px 12px;border:none;border-radius:6px;cursor:pointer}
.remove {background:#e53935;color:#fff}
.update {background:#ff9800;color:#fff}
.clear {background:#b71c1c;color:#fff;margin-top:20px}
.checkout {background:#2e7d32;color:#fff;margin-top:20px}
.total {margin:20px 0;font-size:20px;font-weight:bold;text-align:center}
a {text-decoration:none;color:#fff}
.old-price {text-decoration:line-through;color:red;font-size:14px;margin-left:5px}
.new-price {color:green;font-weight:bold}
</style>
</head>
<body>

<h1>🛒 سلة المشتريات</h1>

<?php if(empty($_SESSION['cart'])): ?>
  <p style="text-align:center;color:#777;">السلة فارغة.</p>
  <p style="text-align:center;"><a href="index.php" class="btn checkout">⬅️ عودة للمنتجات</a></p>
<?php else: ?>
<table>
  <thead>
    <tr>
      <th>الصورة</th>
      <th>المنتج</th>
      <th>السعر</th>
      <th>الكمية</th>
      <th>الإجمالي</th>
      <th>إجراءات</th>
    </tr>
  </thead>
  <tbody id="cart-body">
  <?php 
    $total = 0;
    foreach($_SESSION['cart'] as $item):
      $subtotal = $item['price'] * $item['quantity'];
      $total += $subtotal;

      $stmt = $pdo->prepare("SELECT price, discount FROM products WHERE id=?");
      $stmt->execute([$item['id']]);
      $productData = $stmt->fetch(PDO::FETCH_ASSOC);
      $originalPrice = $productData ? $productData['price'] : $item['price'];
      $discount = $productData ? $productData['discount'] : 0;
  ?>
    <tr id="cart-row-<?= $item['id']; ?>">
      <td><img src="<?= htmlspecialchars($item['image']); ?>"></td>
      <td><?= htmlspecialchars($item['name']); ?></td>
      <td>
        <?php if($discount>0): ?>
          <span class="old-price"><?= number_format($originalPrice,2) ?> ج</span>
          <span class="new-price"><?= number_format($item['price'],2) ?> ج</span>
        <?php else: ?>
          <?= number_format($item['price'],2) ?> ج
        <?php endif; ?>
      </td>
      <td>
        <input type="number" min="1" value="<?= $item['quantity']; ?>" class="qty-input" onchange="updateQty(<?= $item['id']; ?>, this.value)">
      </td>
      <td id="subtotal-<?= $item['id']; ?>"><?= number_format($subtotal,2); ?> ج</td>
      <td>
        <button class="btn remove" onclick="removeItem(<?= $item['id']; ?>)">حذف</button>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<div class="total" id="cart-total">المجموع: <?= number_format($total,2); ?> ج</div>

<div style="text-align:center;">
  <button class="btn clear" onclick="clearCart()">🗑️ مسح السلة</button>
  <a href="check_out.php" class="btn checkout">✅ تأكيد الطلب</a>
  <a href="index.php" class="btn update">⬅️ متابعة التسوق</a>
</div>
<?php endif; ?>

<script>
// تحديث الكمية
function updateQty(id, qty) {
  fetch('cart_actions.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=update&id=${id}&quantity=${qty}`
  })
  .then(res=>res.json())
  .then(data=>{
    if(data.success){
      // تحديث subtotal
      const row = document.getElementById('cart-row-'+id);
      const price = parseFloat(row.querySelector('td:nth-child(3) .new-price')?.textContent || row.querySelector('td:nth-child(3)').textContent);
      document.getElementById('subtotal-'+id).textContent = (price*qty).toFixed(2) + " ج";
      updateTotal();
      updateCartCount(data.cart_count);
    }
  });
}

// حذف عنصر
function removeItem(id){
  fetch('cart_actions.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`action=remove&id=${id}`
  })
  .then(res=>res.json())
  .then(data=>{
    if(data.success){
      document.getElementById('cart-row-'+id).remove();
      updateTotal();
      updateCartCount(data.cart_count);
    }
  });
}

// مسح السلة
function clearCart(){
  fetch('cart_actions.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'action=clear'
  })
  .then(res=>res.json())
  .then(data=>{
    if(data.success){
      document.getElementById('cart-body').innerHTML = '<tr><td colspan="6">السلة فارغة.</td></tr>';
      updateTotal();
      updateCartCount(0);
    }
  });
}

// تحديث الإجمالي
function updateTotal(){
  let total = 0;
  document.querySelectorAll('tbody tr').forEach(row=>{
    const sub = row.querySelector('td:nth-child(5)');
    if(sub){
      total += parseFloat(sub.textContent);
    }
  });
  document.getElementById('cart-total').textContent = "المجموع: "+total.toFixed(2)+" ج";
}

// تحديث عداد السلة
function updateCartCount(count){
  let el = document.getElementById('cart-count');
  if(el){
    if(count>0){ el.textContent=count; el.style.display='inline-block'; }
    else { el.textContent=''; el.style.display='none'; }
  }
}

// عند تحميل الصفحة، تحديث العداد
document.addEventListener('DOMContentLoaded', ()=>{
  fetch('cart_actions.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'action=count'
  })
  .then(res=>res.json())
  .then(data=>{
    if(data.cart_count!==undefined) updateCartCount(data.cart_count);
  });
});
</script>
</body>
</html>
