<?php
// ========= إعدادات الاتصال وقاعدة البيانات =========
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = new PDO("mysql:host=localhost;dbname=attarah;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ خطأ في الاتصال: " . $e->getMessage());
}


// ... الكود السابق كما هو حتى createCategoryPage

function createCategoryPage($key, $name) {
    $filename = __DIR__ . '/' . $key . '.php';
    $content  = "<?php\n";
    $content .= "session_start();\n";
    $content .= "require 'db.php';\n\n";

    // === إضافة المنتج للسلة مع رسالة نجاح ===
    $content .= " \$successMessage = '';\n";
    $content .= "if (\$_SERVER['REQUEST_METHOD'] === 'POST' && isset(\$_POST['add_to_cart'])) {\n";
    $content .= "    \$id = \$_POST['id'];\n";
    $content .= "    \$name = \$_POST['name'];\n";
    $content .= "    \$price = \$_POST['price'];\n";
    $content .= "    \$image = \$_POST['image'];\n";
    $content .= "    \$qty = max(1,intval(\$_POST['quantity']));\n";
    $content .= "    if(!isset(\$_SESSION['cart'])) \$_SESSION['cart'] = [];\n";
    $content .= "    if(isset(\$_SESSION['cart'][\$id])) {\n";
    $content .= "        \$_SESSION['cart'][\$id]['quantity'] += \$qty;\n";
    $content .= "    } else {\n";
    $content .= "        \$_SESSION['cart'][\$id] = ['id'=>\$id,'name'=>\$name,'price'=>\$price,'image'=>\$image,'quantity'=>\$qty];\n";
    $content .= "    }\n";
    $content .= "    \$successMessage = \"✅ تم إضافة المنتج (\$name) × \$qty إلى السلة.\";\n";
    $content .= "}\n\n";

    $content .= "\$categoryKey = '" . addslashes($key) . "';\n";
    $content .= "?>\n";

    $content .= "<!DOCTYPE html>\n<html lang='ar' dir='rtl'>\n<head>\n";
    $content .= "  <meta charset='UTF-8'>\n";
    $content .= "  <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
    $content .= "  <title>" . addslashes($name) . "</title>\n";
    $content .= "  <link rel='stylesheet' href='style.css'>\n";
     $content .= "  <script src='script.js'></script>\n";


    $content .= "  <style>
.product { position: relative; border:1px solid #ddd; border-radius:12px; padding:10px; margin:10px; width:200px; text-align:center; background:#fff; box-shadow:0 5px 15px rgba(0,0,0,0.1); }
.discount-badge { position:absolute; top:0; left:0; background:red; color:#fff; padding:5px 10px; border-radius:0 0 8px 0; font-size:14px; font-weight:bold; }
.quantity-controls button { margin:0 5px; }
.add-btn { margin-top:10px; background:#2e7d32;color:#fff;padding:8px 12px;border:none;border-radius:6px; cursor:pointer; }
.add-btn:hover { background:#1b5e20; }
#toast { position:fixed; top:20px; right:20px; background:#2e7d32; color:#fff; padding:15px 20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.2); display:none; z-index:1000; }
#toast button { background:transparent; border:none; color:#fff; font-size:16px; margin-left:10px; cursor:pointer; }
</style>\n";
    $content .= "</head>\n<body>\n";
    $content .= "<?php require 'header.php'; ?>\n";

    // إشعار التوست
    $content .= "<div id='toast'><span id='toast-msg'></span><button onclick='closeToast()'>✖</button></div>\n";

    $content .= "<h1 style='text-align:center;margin:20px 0;'>قسم: " . addslashes($name) . "</h1>\n";
    $content .= "<div class='products' style='display:flex;flex-wrap:wrap;justify-content:center;'>\n";
    $content .= "<?php
    \$stmt = \$pdo->prepare(\"SELECT * FROM products WHERE category = ?\");
    \$stmt->execute([\$categoryKey]);
    \$products = \$stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach(\$products as \$p): ?>\n";

    $content .= "<div class='product'>
    <?php if(\$p['discount']>0): ?><div class='discount-badge'><?= \$p['discount'] ?>% خصم</div><?php endif; ?>
    <img src='<?= htmlspecialchars(\$p['image']) ?>' alt='<?= htmlspecialchars(\$p['name']) ?>' style='width:100%;height:150px;object-fit:cover;border-radius:8px;margin-bottom:10px;'>
    <h3><?= htmlspecialchars(\$p['name']) ?></h3>
    <p>
        <?php if(\$p['discount']>0):
            \$newPrice = \$p['price'] - (\$p['price']*\$p['discount']/100); ?>
            <span style='text-decoration:line-through;color:red;'><?= number_format(\$p['price'],2) ?> ج</span>
            <span style='color:green;font-weight:bold;'><?= number_format(\$newPrice,2) ?> ج</span>
        <?php else: ?>
            <?= number_format(\$p['price'],2) ?> ج
        <?php endif; ?>
    </p>

    <form method='post' action=''>
        <div class='quantity-controls'>
            <button type='button' onclick='changeQty(this,-1)'>−</button>
            <input type='text' name='quantity' value='1' readonly style='width:30px;text-align:center;'>
            <button type='button' onclick='changeQty(this,1)'>+</button>
        </div>
        <input type='hidden' name='id' value='<?= \$p['id'] ?>'>
        <input type='hidden' name='name' value='<?= htmlspecialchars(\$p['name']) ?>'>
        <input type='hidden' name='price' value='<?= \$p['price'] ?>'>
        <input type='hidden' name='image' value='<?= htmlspecialchars(\$p['image']) ?>'>
        <button type='submit' name='add_to_cart' class='add-btn'>🛒 أضف إلى السلة</button>
    </form>
</div>\n";

    $content .= "<?php endforeach; ?>\n</div>\n<?php require 'footer.php'; ?>\n";

    $content .= "<script>
function changeQty(btn,delta){
    var input = btn.parentElement.querySelector('input[name=\"quantity\"]');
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
<?php if(\$successMessage != ''): ?>
showToast('<?= addslashes(\$successMessage); ?>');
<?php endif; ?>
</script>\n";
   

    $content .= "</body>\n</html>";

    file_put_contents($filename, $content);
}
// -------------------- إضافة قسم --------------------
if(isset($_POST['add_category'])){
    $key = trim($_POST['key_name']);
    $name = trim($_POST['display_name']);

    if(!empty($key) && !empty($name) && !empty($_FILES['image']['name'])){
        $imageName = time() . "_" . basename($_FILES['image']['name']);
        $targetDir = "uploads/";
        if(!is_dir($targetDir)) mkdir($targetDir,0777,true);
        $targetPath = $targetDir.$imageName;

        if(move_uploaded_file($_FILES['image']['tmp_name'],$targetPath)){
            $stmt = $pdo->prepare("INSERT INTO categories (key_name, display_name, image) VALUES (?,?,?)");
            $stmt->execute([$key,$name,$targetPath]);

            createCategoryPage($key,$name);

            header("Location: admin.php?msg=added"); exit;
        } else { echo "❌ فشل رفع الصورة."; }
    } else { echo "❌ البيانات غير مكتملة."; }
}

// -------------------- تعديل قسم --------------------
if(isset($_POST['edit_category'])){
    $oldKey = $_POST['old_key_name'];
    $newKey = trim($_POST['key_name']);
    $newName = trim($_POST['display_name']);
    $newImage = $_FILES['image']['name'] ?? '';

    if(!empty($newKey) && !empty($newName)){
        if(!empty($newImage)){
            $targetDir = "uploads/";
            if(!is_dir($targetDir)) mkdir($targetDir,0777,true);
            $targetPath = $targetDir.time()."_".basename($newImage);
            move_uploaded_file($_FILES['image']['tmp_name'],$targetPath);

            $stmt = $pdo->prepare("UPDATE categories SET key_name=?, display_name=?, image=? WHERE key_name=?");
            $stmt->execute([$newKey,$newName,$targetPath,$oldKey]);
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET key_name=?, display_name=? WHERE key_name=?");
            $stmt->execute([$newKey,$newName,$oldKey]);
        }

        createCategoryPage($newKey,$newName);
        header("Location: admin.php?msg=updated"); exit;
    } else { echo "❌ يجب إدخال البيانات كاملة."; }
}

// -------------------- حذف قسم --------------------
if(isset($_GET['delete_category'])){
    $key = $_GET['delete_category'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE key_name=?");
    $stmt->execute([$key]);

    $pageFile = __DIR__.'/'.$key.'.php';
    if(file_exists($pageFile)) unlink($pageFile);

    header("Location: admin.php?msg=deleted"); exit;
}
?>
