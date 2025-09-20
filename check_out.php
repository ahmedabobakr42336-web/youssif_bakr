
<?php
session_start();

// رسالة النجاح بعد حفظ الطلب
$successMsg = "";
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $order_id = $_GET['order_id'];
    $successMsg = "✅ تم استلام طلبك بنجاح! رقم الطلب: $order_id. سنتواصل معك قريبًا.";
}

// حساب الإجمالي فقط إذا السلة موجودة
$subtotal = 0;
if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
}


?>
<?php if($successMsg !== ""): ?>
    
    <!-- زر العودة للصفحة الرئيسية -->
    <div style="text-align:center; margin-top:20px;">
        <a href="index.php">
            <button style="background-color:#1976d2; color:white; padding:10px 20px; border:none; border-radius:8px; cursor:pointer; font-size:16px;">
                🏠 العودة للصفحة الرئيسية
            </button>
        </a>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>

<meta charset="UTF-8">
<title>إتمام الشراء</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
<style>
body {font-family: 'Cairo', sans-serif;background-color: #f0fff0;padding: 40px 20px;color: #333;text-align: right;}
h1 {color: #2e7d32;margin-bottom: 20px;text-align: center;font-size: 32px;font-weight: 900;}
ul {list-style: none;padding: 0;max-width: 600px;margin: 0 auto 20px;}
li {background-color: #fff;margin-bottom: 10px;padding: 12px;border-radius: 8px;border: 1px solid #ddd;font-size: 15px;}
.box {max-width: 600px;margin: 20px auto;padding: 15px;border-radius: 8px;background: #fff;border: 1px solid #ddd;}
label {display: block;margin-bottom: 6px;font-weight: 600;}
input, textarea, select {width: 100%;padding: 10px;margin-bottom: 15px;border-radius: 6px;border: 1px solid #ccc;font-size: 15px;}
.total, .delivery {font-size: 18px;font-weight: bold;margin: 15px 0;padding: 10px 15px;border-radius: 6px;display: flex;justify-content: space-between;}
.delivery {background: #f9e6e6;color: #b71c1c;}
.total {background: #d9f0d9;color: #1b5e20;}
button {background-color: #2e7d32;color: white;padding: 12px 25px;border: none;border-radius: 8px;cursor: pointer;font-size: 17px;display: block;margin: 20px auto 0;}
.success {text-align:center;color:green;font-size:18px;margin-bottom:20px;}
.error {text-align:center;color:red;font-size:18px;margin-bottom:20px;}
</style>
</head>
<body>

<h1>🛒 إتمام الشراء</h1>


<?php if($successMsg !== ""): ?>
    <p class="success"><?php echo $successMsg; ?></p>
<?php endif; ?>

<?php if(!isset($_SESSION['cart']) || count($_SESSION['cart']) === 0): ?>
    <?php if($successMsg === ""): ?>
        <p class="error">⚠️ السلة فارغة</p>
    <?php endif; ?>
<?php else: ?>

<!-- عرض محتويات السلة -->
<ul>
<?php foreach ($_SESSION['cart'] as $item): ?>
    <li>
        <?php echo htmlspecialchars($item['name']); ?> - 
        <?php echo $item['quantity']; ?> × <?php echo $item['price']; ?> = 
        LE <?php echo $item['quantity'] * $item['price']; ?>
    </li>
<?php endforeach; ?>
</ul>

<!-- اختيار منطقة التوصيل -->
<div class="delivery">
    <span>خدمة التوصيل:</span>
    <span>
        <select id="delivery-area" onchange="updateTotal()" required>
            <option value="" disabled selected>اختر المنطقة</option>
            <option value="15">الوليدية (15 LE)</option>
            <option value="20">أسيوط المدينة (20 LE)</option>
            <option value="25">المعلمين (25 LE)</option>
            <option value="25">الأربعين (25 LE)</option>
            <option value="25">مصنع سيد (25 LE)</option>
        </select>
    </span>
</div>


<!-- الإجمالي -->
<div class="total" id="total-price">المجموع النهائي: LE <?php echo $subtotal; ?></div>

<form id="orderForm" method="post" action="save_order.php">
    <label>الاسم الكامل</label>
    <input type="text" name="name" required>

    <label>رقم الهاتف</label>
    <input type="tel" name="phone" required>

    <label>العنوان</label>
    <textarea name="address" required></textarea>

    <!-- hidden subtotal و التوصيل -->
    <input type="hidden" id="subtotal" name="subtotal" value="<?php echo $subtotal; ?>">
    <input type="hidden" id="deliveryFee" name="delivery">
    <input type="hidden" id="finalTotal" name="total">

    <button type="submit">✅ تأكيد الطلب</button>
</form>

<script>
function updateTotal() {
    const subtotal = parseFloat(document.getElementById("subtotal").value) || 0;
    const deliverySelect = document.getElementById("delivery-area");
    const deliveryFee = parseFloat(deliverySelect.value) || 0;
    const finalTotal = subtotal + deliveryFee;
    document.getElementById("total-price").textContent = `المجموع النهائي: LE ${finalTotal}`;
    document.getElementById("deliveryFee").value = deliveryFee;
    document.getElementById("finalTotal").value = finalTotal;
}

// تحقق قبل إرسال النموذج
document.getElementById("orderForm").addEventListener("submit", function(e){
    const deliverySelect = document.getElementById("delivery-area");
    if(deliverySelect.value === ""){
        alert("⚠️ يرجى اختيار منطقة التوصيل أولاً");
        deliverySelect.focus();
        e.preventDefault(); // منع الإرسال
        return false;
    }
});

window.onload = updateTotal;
</script>


<?php endif; ?>

</body>
</html>
