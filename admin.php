<?php
session_start();
require 'db.php';

// حماية الصفحة
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
$stmt = $pdo->query("SELECT * FROM products   ORDER BY id DESC");
$products = $stmt->fetchAll();

// جلب الأقسام كاملة
$categoriesRows = $pdo->query("SELECT * FROM categories ORDER BY key_name DESC")->fetchAll(PDO::FETCH_ASSOC);

// جلب الأقسام كـ key => value للمنتجات
$categories = [];
foreach ($categoriesRows as $row) {
    $categories[$row['key_name']] = $row['display_name'];
}


// ونعمل نسخة mapping للاستخدام في المنتجات
$categoriesMap = [];
foreach ($categoriesRows as $row) {
    $categoriesMap[$row['key_name']] = $row['display_name'];
}



// صلاحية المستخدم
$role = $_SESSION['admin_role'] ?? 'manager';

// إدارة المنتجات
if (isset($_POST['add'])) {
    $stmt = $pdo->prepare("INSERT INTO products (name, price, weight, image, category, discount)
                           VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'],
        $_POST['price'],
        $_POST['weight'],
        $_POST['image'],
        $_POST['category'], // 🔥 خزن الـ id
        $_POST['discount'] ?? 0
    ]);
}


   if (isset($_POST['edit'])) {
    $stmt = $pdo->prepare("UPDATE products 
                           SET name=?, price=?, weight=?, image=?, category=?, discount=?
                           WHERE id=?");
    $stmt->execute([
        $_POST['name'],
        $_POST['price'],
        $_POST['weight'],
        $_POST['image'],
        $_POST['category'], // 🔥 خزن الـ id
        $_POST['discount'] ?? 0,
        $_POST['id']
    ]);
    header("Location: admin.php");
    exit;
}



   if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    header("Location: admin.php");
    exit;
}


// فلترة المنتجات
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%']);
    $products = $stmt->fetchAll();
}


// إدارة المستخدمين (admin فقط)
$allUsers = [];
$stmt = $pdo->query("SELECT * FROM users");
while ($row = $stmt->fetch()) {
    $allUsers[$row['username']] = [
        'password' => $row['password'],
        'role' => $row['role']
    ];
}


  if (isset($_POST['add_user'])) {
    $uname = $_POST['username'];
$pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $urole = $_POST['role'];

    if (!empty($uname) && !empty($pass) && !empty($urole)) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute([$uname, $pass, $urole]);
        header("Location: admin.php");
        exit;
    }
}


   if (isset($_POST['edit_user'])) {
    $uname = $_POST['username'];
$pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $urole = $_POST['role'];

    $stmt = $pdo->prepare("UPDATE users SET password=?, role=? WHERE username=?");
    $stmt->execute([$pass, $urole, $uname]);
    header("Location: admin.php");
    exit;
}


  if (isset($_GET['delete_user'])) {
    $uname = $_GET['delete_user'];
    if ($uname !== $_SESSION['admin_name']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE username=?");
        $stmt->execute([$uname]);
        header("Location: admin.php");
        exit;
    }
}

// إضافة قسم
if (isset($_POST['add_category'])) {
    $key  = trim($_POST['key_name']);
    $name = trim($_POST['display_name']);
    $image = $_FILES['image']['name'] ?? '';

    if (!empty($key) && !empty($name) && !empty($image)) {
        // رفع الصورة
        $targetDir = __DIR__ . "/uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $targetFile = "uploads/" . basename($image);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . basename($image))) {
            // حفظ القسم في DB
            $stmt = $pdo->prepare("INSERT INTO categories (key_name, display_name, image) VALUES (?, ?, ?)");
            $stmt->execute([$key, $name, $targetFile]);

            // إنشاء ملف القسم
           // إنشاء ملف القسم
$filename = __DIR__ . '/' . $key . '.php';

// أسماء ملفات الهيدر والفوتر الخاصة بالقسم
$headerFile = "header_" . $key . ".php";
$footerFile = "footer_" . $key . ".php";

// محتوى ملف القسم
$content  = "<?php\n";
$content .= "// ملف تلقائي للقسم: $name\n";
$content .= "\$categoryKey = '" . addslashes($key) . "';\n";
$content .= "require '$headerFile';\n";
$content .= "echo \"<h1>قسم: " . addslashes($name) . "</h1>\";\n";
$content .= "// هنا ممكن تضيف كود لعرض المنتجات الخاصة بالقسم\n";
$content .= "require '$footerFile';\n";
$content .= "?>";

file_put_contents($filename, $content);

// ----------------- إنشاء الهيدر الخاص بالقسم -----------------
if (!file_exists(__DIR__ . "/$headerFile")) {
    $headerContent  = "<?php\n";
    $headerContent .= "// هيدر خاص للقسم: $name\n";
    $headerContent .= "\$sectionTitle = '$name';\n";
    $headerContent .= "require __DIR__ . '/header_base.php';\n";
    $headerContent .= "?>";
    file_put_contents(__DIR__ . "/$headerFile", $headerContent);
}

// ----------------- إنشاء الفوتر الخاص بالقسم -----------------
if (!file_exists(__DIR__ . "/$footerFile")) {
    $footerContent  = "<?php\n";
    $footerContent .= "// فوتر خاص للقسم: $name\n";
    $footerContent .= "\$sectionTitle = '$name';\n";
    $footerContent .= "require __DIR__ . '/footer_base.php';\n";
    $footerContent .= "?>";
    file_put_contents(__DIR__ . "/$footerFile", $footerContent);
}

header("Location: admin.php?msg=added");
exit;

        } else {
            echo "<p style='color:red;'>فشل رفع الصورة.</p>";
        }
    } else {
        echo "<p style='color:red;'>يجب إدخال جميع البيانات.</p>";
    }
}

// التحقق من وضع التعديل
$editCategory = null;
if (isset($_GET['edit_category'])) {
    $key = $_GET['edit_category'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE key_name = ?");
    $stmt->execute([$key]);
    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
}


    if (!empty($newKey) && !empty($newDisplayName)) {
        // تحقق من المفتاح الجديد
        if ($oldKey !== $newKey) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE key_name = ?");
            $checkStmt->execute([$newKey]);
            if ($checkStmt->fetchColumn()) {
                echo "<p style='color:red;'>هذا المفتاح موجود مسبقاً.</p>";
                exit;
            }
        }

        // لو رفع صورة جديدة
        if (!empty($newImage)) {
            $targetDir = __DIR__ . "/uploads/";
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            $targetFile = "uploads/" . basename($newImage);
            move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . basename($newImage));

            $stmt = $pdo->prepare("UPDATE categories SET key_name=?, display_name=?, image=? WHERE key_name=?");
            $stmt->execute([$newKey, $newDisplayName, $targetFile, $oldKey]);
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET key_name=?, display_name=? WHERE key_name=?");
            $stmt->execute([$newKey, $newDisplayName, $oldKey]);
        }

        header("Location: admin.php?msg=updated");
        exit;
    }


// حذف قسم
if (isset($_GET['delete_category'])) {
    $keyToDelete = $_GET['delete_category'];

    $stmt = $pdo->prepare("DELETE FROM categories WHERE key_name=?");
    $stmt->execute([$keyToDelete]);

    header("Location: admin.php?msg=deleted");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة التحكم - العطارة</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
  font-family: 'Cairo', sans-serif;
  background: linear-gradient(135deg, #f1e8d9, #d6c1a3);
  margin:0;
  padding:20px;
  animation: fadeIn 1s ease;
}
@keyframes fadeIn { from{opacity:0;} to{opacity:1;} }

h1 {
  text-align:center;
  color:#5f4b32;
  margin-bottom:20px;
  text-shadow: 0 2px 5px rgba(0,0,0,0.15);
  animation: swing 2.5s infinite ease-in-out;
}
@keyframes swing {
  0%,100% { transform: rotate(0deg);}
  50% { transform: rotate(2deg);}
}

.card {
  background:#fff;
  padding:20px;
  border-radius:15px;
  box-shadow:0 10px 25px rgba(0,0,0,0.15);
  margin-bottom:30px;
  animation: slideUp 0.7s ease;
  border:2px solid #c2a97f;
}
@keyframes slideUp { from{transform:translateY(40px); opacity:0;} to{transform:translateY(0); opacity:1;} }

input, select {
  display:block;
  width:100%;
  padding:10px;
  margin:10px 0;
  border:1px solid #c2a97f;
  border-radius:8px;
  transition:0.3s;
  background:#fffefc;
}
input:focus, select:focus {
  border-color:#6b8e23;
  box-shadow:0 0 10px rgba(107,142,35,0.3);
  outline:none;
}

button {
  padding:10px 20px;
  border:none;
  border-radius:8px;
  background:linear-gradient(135deg, #6b8e23, #a3c76e);
  color:#fff;
  font-weight:bold;
  cursor:pointer;
  transition: all 0.3s ease;
}
button:hover {
  background:linear-gradient(135deg, #56751c, #89ad52);
  transform:translateY(-3px) scale(1.02);
  box-shadow:0 8px 20px rgba(0,0,0,0.25);
}

table {
  width:100%;
  border-collapse:collapse;
  margin-top:20px;
  background:#fff;
  border-radius:12px;
  overflow:hidden;
  animation: fadeIn 1s ease;
}
th, td {
  border:1px solid #e0d4c3;
  padding:12px;
  text-align:center;
  transition:0.3s;
}
th {
  background:#6b8e23;
  color:#fff;
  font-weight:bold;
}
tr:hover td { background:#f9f5ef; }

a {
  text-decoration:none;
  color:#b33c2f;
  font-weight:bold;
  transition:0.3s;
}
a:hover { color:#7a2219; }

.search-box {
  margin:20px 0;
  text-align:center;
}
.search-box input {
  width:60%;
  display:inline-block;
}

.logout {
  float:left;
  color:#fff;
  background:#b33c2f;
  padding:6px 12px;
  border-radius:6px;
  transition:0.3s;
}
.logout:hover { background:#7a2219; }

hr { margin:40px 0; border:0; border-top:2px dashed #c2a97f; }

</style>
</head>
<body>

<h1>✨ لوحة تحكم - عطاره يوسف بكر ✨</h1>
<p style="text-align:center; color:#fff; font-weight:bold;">
    مرحباً <?= htmlspecialchars($_SESSION['admin_name']) ?> 👋 |
    <a class="logout" href="logout.php">تسجيل الخروج</a>
</p>

<?php if($role === 'admin'): ?>
<div class="card">
<form method="POST">
    <h2>➕ إضافة منتج جديد</h2>
    <input type="text" name="name" placeholder="اسم المنتج" required>
    <input type="number" name="price" placeholder="السعر" required>
    <input type="text" name="weight" placeholder="الوزن / السعة">
    <input type="file" name="image" accept="image/*" required>

   <select name="category" required>
    <option value="">اختر القسم</option>
    <?php foreach($categoriesRows as $cat): ?>
        <option value="<?= $cat['key_name'] ?>"><?= htmlspecialchars($cat['display_name']) ?></option>
    <?php endforeach; ?>
</select>


    <input type="number" name="discount" placeholder="الخصم %" min="0" max="100">
    <button type="submit" name="add">إضافة المنتج</button>
</form>
</div>
<?php endif; ?>

<div class="card search-box">
    <form method="GET">
        <input type="text" name="search" placeholder="🔍 ابحث عن منتج بالاسم..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">بحث</button>
        <a href="admin.php" style="margin-right:10px; color:#2196f3;">عرض الكل</a>
    </form>
<div class="card">
    <h2>📦 كل المنتجات</h2>

    <!-- زر الإظهار/الإخفاء -->
    <button id="toggleProducts" style="margin-bottom:20px;">عرض المنتجات</button>

    <!-- جدول المنتجات داخل div مخفي -->
    <div id="productsTable" style="display:none;">
    <table>
        <tr>
            <th>الاسم</th>
            <th>السعر</th>
            <th>الوزن / السعة</th>
            <th>الخصم</th>
            <th>الصورة</th>
            <th>القسم</th>
            <?php if($role === 'admin'): ?><th>الإجراءات</th><?php endif; ?>
        </tr>
       <?php foreach($products as $p): ?>
       <?php
            $discount = $p['discount'] ?? 0;
            $finalPrice = $p['price'];
            if ($discount > 0) {
                $finalPrice = $p['price'] - ($p['price'] * $discount / 100);
            }
        ?>
        <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td>
                <?php if($discount > 0): ?>
                    <span style="text-decoration:line-through; color:red;"><?= $p['price'] ?> ج</span>
                    <br>
                    <span style="color:green; font-weight:bold;"><?= $finalPrice ?> ج</span>
                <?php else: ?>
                    <?= $p['price'] ?> ج
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($p['weight'] ?? '-') ?></td>
            <td><?= $discount ?>%</td>
            <td><img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" width="60"></td>
            <td><?= htmlspecialchars($categories[$p['category']] ?? $p['category']) ?></td>
            <?php if($role === 'admin'): ?>
            <td>
        <!-- فورم التعديل -->
        <form method="POST" style="display:inline-block; width:250px;">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <input type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>" required>
            <input type="number" name="price" value="<?= $p['price'] ?>" required>
            <input type="text" name="weight" value="<?= htmlspecialchars($p['weight'] ?? '') ?>">
            <input type="text" name="image" value="<?= htmlspecialchars($p['image']) ?>" required>
            <select name="category" required>
                <?php foreach($categories as $key => $title): ?>
                    <option value="<?= $key ?>" <?= ($p['category'] == $key ? 'selected' : '') ?>><?= $title ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="discount" value="<?= $discount ?>" min="0" max="100">
            <button type="submit" name="edit">تعديل</button>
        </form>
        <!-- رابط الحذف -->
        <a href="?delete=<?= $p['id'] ?>" onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑 حذف</a>
    </td>
    <?php endif; ?>
</tr>
<?php endforeach; ?>
</table>
</div>

<div class="card">
    <h2><?= $editCategory ? "تعديل القسم" : "إضافة قسم جديد" ?></h2>

  <!-- نموذج إضافة / تعديل -->
  <form action="categories_actions.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="<?= $editCategory ? 'old_key_name' : '' ?>" value="<?= $editCategory['key_name'] ?? '' ?>">

      <label>المفتاح (key_name):</label><br>
      <input type="text" name="key_name" value="<?= $editCategory['key_name'] ?? '' ?>" required><br><br>

      <label>اسم العرض (display_name):</label><br>
      <input type="text" name="display_name" value="<?= $editCategory['display_name'] ?? '' ?>" required><br><br>

      <label>صورة القسم:</label><br>
      <input type="file" name="image" <?= $editCategory ? '' : 'required' ?>><br>
      <?php if ($editCategory && $editCategory['image']): ?>
          <img src="<?= $editCategory['image'] ?>" alt="صورة القسم">
      <?php endif; ?>
      <br><br>

      <?php if ($editCategory): ?>
          <button type="submit" name="edit_category">تحديث</button>
          <a href="admin.php" class="btn delete">إلغاء</a>
      <?php else: ?>
          <button type="submit" name="add_category">إضافة</button>
      <?php endif; ?>
  </form>

  <h2>جميع الأقسام</h2>
<table>
  <tr>
    <th>المفتاح</th>
    <th>الاسم</th>
    <th>الصورة</th>
    <th>الإجراءات</th>
  </tr>
  <?php foreach ($categoriesRows as $cat): ?>
  <tr>
    <td><?= htmlspecialchars($cat['key_name']) ?></td>
    <td><?= htmlspecialchars($cat['display_name']) ?></td>
    <td><img src="<?= htmlspecialchars($cat['image']) ?>" alt="" width="80"></td>
    <td>
      <a href="admin.php?edit_category=<?= urlencode($cat['key_name']) ?>" class="btn edit">✏ تعديل</a>
      <a href="categories_actions.php?delete_category=<?= urlencode($cat['key_name']) ?>" class="btn delete" onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑 حذف</a>
    </td>
  </tr>
  <?php endforeach; ?>
</table>


<?php if($role === 'admin'): ?>
<div class="card">
<h2>👥 إدارة المستخدمين</h2>
<form method="POST">
    <h3>➕ إضافة مستخدم جديد</h3>
    <input type="text" name="username" placeholder="اسم المستخدم" required>
    <input type="password" name="password" placeholder="كلمة المرور" required>
    <select name="role" required>
        <option value="">اختر الصلاحية</option>
        <option value="admin">Admin</option>
        <option value="manager">Manager</option>
    </select>
    <button type="submit" name="add_user">إضافة مستخدم</button>
</form>

<table>
    <tr>
        <th>اسم المستخدم</th>
        <th>الصلاحية</th>
        <th>الإجراءات</th>
    </tr>
    <?php foreach ($allUsers as $uname => $info): ?>
    <tr>
        <td><?= htmlspecialchars($uname) ?></td>
        <td><?= htmlspecialchars($info['role']) ?></td>
        <td>
            <form method="POST" style="display:inline-block;">
                <input type="hidden" name="username" value="<?= htmlspecialchars($uname) ?>">
                <input type="text" name="password" placeholder="كلمة المرور الجديدة" required>
                <select name="role" required>
                    <option value="admin" <?= $info['role']==='admin'?'selected':'' ?>>Admin</option>
                    <option value="manager" <?= $info['role']==='manager'?'selected':'' ?>>Manager</option>
                </select>
                <button type="submit" name="edit_user">تعديل</button>
            </form>
            <?php if ($uname !== $_SESSION['admin_name']): ?>
<a href="admin.php?delete_user=<?= urlencode($uname) ?>" class="btn delete" onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑 حذف</a>

            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8");
if ($conn->connect_error) die("فشل الاتصال: " . $conn->connect_error);

// حفظ التغيير
if(isset($_POST['banner_text'])){
    $text = $conn->real_escape_string($_POST['banner_text']);
    $conn->query("UPDATE settings SET value_text='$text' WHERE key_name='top_banner_text'");
    $msg = "✅ تم تحديث نص البانر بنجاح";
}

// جلب النص الحالي
$bannerText = "";
$res = $conn->query("SELECT value_text FROM settings WHERE key_name='top_banner_text' LIMIT 1");
if($res && $res->num_rows > 0){
    $row = $res->fetch_assoc();
    $bannerText = $row['value_text'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تعديل بانر أعلى الصفحة</title>
</head>
<body>
<h2>تعديل نص البانر</h2>
<?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>
<form method="post">
    <textarea name="banner_text" rows="4" style="width:100%;"><?php echo htmlspecialchars($bannerText); ?></textarea>
    <br><br>
    <button type="submit">حفظ التغييرات</button>
</form>
</body>
</html>
<script>
const toggleBtn = document.getElementById('toggleProducts');
const productsDiv = document.getElementById('productsTable');

toggleBtn.addEventListener('click', () => {
    if(productsDiv.style.display === 'none'){
        productsDiv.style.display = 'block';
        toggleBtn.textContent = 'إخفاء المنتجات';
    } else {
        productsDiv.style.display = 'none';
        toggleBtn.textContent = 'عرض المنتجات';
    }
});
</script>

</body>
</html>
