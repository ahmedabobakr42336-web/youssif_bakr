<?php
session_start();
$role = $_SESSION['role'] ?? 'manager';

if (!isset($_SESSION['admin'])) {
    header("Location: login1.php");
    exit;
}
$servername = "localhost";
$username   = "root"; 
$password   = ""; 
$dbname     = "attarah"; // اسم قاعدة البيانات

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// فلترة الطلبات
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';

$sql = "SELECT o.id, o.total, o.status, o.created_at,
               c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address
        FROM orders o
        JOIN customers c ON o.customer_id = c.id";

if ($statusFilter == "new") {
    $sql .= " WHERE o.status='new'";
} elseif ($statusFilter == "done") {
    $sql .= " WHERE o.status='done'";
}

$sql .= " ORDER BY o.created_at DESC";

$result = $conn->query($sql);
if (!$result) {
    die("❌ خطأ في الاستعلام: " . $conn->error);
}
// إدارة المستخدمين (admin فقط)
$allUsers = [];
$resultUsers = $conn->query("SELECT * FROM admins");
while ($row = $resultUsers->fetch_assoc()) {
    $allUsers[$row['username']] = [
        'password' => $row['password'],
        'role' => $row['role']
    ];
}

// إضافة مستخدم جديد
if (isset($_POST['add_user'])) {
    $uname = trim($_POST['username']);
    $rawPass = trim($_POST['password']);
    $urole = $_POST['role'];

    if (!empty($uname) && !empty($rawPass) && !empty($urole)) {
        $pass = password_hash($rawPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $uname, $pass, $urole);
        $stmt->execute();
        header("Location: orders.php");
        exit;
    }
}

// تعديل مستخدم
if (isset($_POST['edit_user'])) {
    $uname = $_POST['username'];
    $rawPass = trim($_POST['password']);
    $urole = $_POST['role'];

    if (!empty($rawPass)) {
        $pass = password_hash($rawPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET password=?, role=? WHERE username=?");
        $stmt->bind_param("sss", $pass, $urole, $uname);
        $stmt->execute();
    }
    header("Location: orders.php");
    exit;
}

// حذف مستخدم
if (isset($_GET['delete_user'])) {
    $uname = $_GET['delete_user'];
    if ($uname !== $_SESSION['admin_name']) { // مايمسحش نفسه
        $stmt = $conn->prepare("DELETE FROM admins WHERE username=?");
        $stmt->bind_param("s", $uname);
        $stmt->execute();
    }
    header("Location: orders.php");
    exit;
}

?>
<a href="logout1.php" class="logout-btn">🚪 تسجيل الخروج</a>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>إدارة الطلبات - Dark Neon</title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
  <style>
    /* Base Dark Theme */
    body {
      font-family: 'Cairo', sans-serif;
      background: #0d1117;
      color: #cfd8dc;
      padding: 30px;
      transition: all 0.3s ease;
    }
    h1 {
      text-align: center;
      color: #00ffea;
      margin-bottom: 30px;
      font-size: 2.5rem;
      letter-spacing: 1px;
      text-shadow: 0 0 10px #00ffea, 0 0 20px #00ffea;
      animation: neonGlow 1.5s ease-in-out infinite alternate;
    }

    /* Table Styles */
    table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 0 20px rgba(0,255,234,0.2);
      background: #1b1f27;
      animation: fadeIn 1s ease;
    }
    th, td {
      padding: 16px 20px;
      text-align: center;
      border-bottom: 1px solid #2c2f38;
      transition: all 0.3s ease;
    }
    th {
      background: #12151c;
      color: #00ffea;
      font-size: 1.1rem;
      letter-spacing: 0.5px;
      text-shadow: 0 0 5px #00ffea;
    }
    tr:nth-child(even) { background: #171b22; }
    tr:hover {
      background: #0fffe0;
      color: #000;
      transform: scale(1.02);
      box-shadow: 0 0 15px #00ffea;
    }

    /* Status Badges Neon */
    .status {
      font-weight: bold;
      padding: 6px 14px;
      border-radius: 12px;
      display: inline-block;
      text-shadow: 0 0 3px #fff;
      transition: all 0.3s ease;
    }
    .status.new {
      background: #ff3d00;
      color: #fff;
      box-shadow: 0 0 10px #ff3d00, 0 0 20px #ff6e40;
    }
    .status.done {
      background: #00ffea;
      color: #000;
      box-shadow: 0 0 10px #00ffea, 0 0 20px #00bcd4;
    }
    .status:hover {
      transform: scale(1.1) rotate(-2deg);
    }

    /* Neon Buttons */
    .btn {
      padding: 8px 16px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      font-size: 0.9rem;
      margin: 2px;
      text-shadow: 0 0 3px #fff;
      transition: all 0.3s ease;
    }
    .btn-done {
      background: #00ffea;
      color: #000;
      box-shadow: 0 0 5px #00ffea, 0 0 15px #00bcd4, 0 0 30px #00ffea;
    }
    .btn-done:hover {
      transform: translateY(-3px) scale(1.1);
      box-shadow: 0 0 10px #00ffea, 0 0 25px #00bcd4, 0 0 50px #00ffea;
    }
    .btn-delete {
      background: #ff3d00;
      color: #fff;
      box-shadow: 0 0 5px #ff3d00, 0 0 15px #ff6e40, 0 0 30px #ff3d00;
    }
    .btn-delete:hover {
      transform: translateY(-3px) scale(1.1);
      box-shadow: 0 0 10px #ff3d00, 0 0 25px #ff6e40, 0 0 50px #ff3d00;
    }
    .btn-print {
      background: #bb00ff;
      color: #fff;
      box-shadow: 0 0 5px #bb00ff, 0 0 15px #e040fb, 0 0 30px #bb00ff;
    }
    .btn-print:hover {
      transform: translateY(-3px) scale(1.1);
      box-shadow: 0 0 10px #bb00ff, 0 0 25px #e040fb, 0 0 50px #bb00ff;
    }

    /* Filter Box */
    .filter-box select {
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid #00ffea;
      background: #12151c;
      color: #00ffea;
      font-size: 1rem;
      transition: all 0.3s ease;
      cursor: pointer;
      text-align: center;
      text-shadow: 0 0 2px #00ffea;
    }
    .filter-box select:hover {
      box-shadow: 0 0 10px #00ffea;
    }

    /* Animations */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes neonGlow {
      0% { text-shadow: 0 0 5px #00ffea, 0 0 10px #00ffea; }
      50% { text-shadow: 0 0 20px #00ffea, 0 0 40px #00bcd4; }
      100% { text-shadow: 0 0 5px #00ffea, 0 0 10px #00ffea; }
    }
    .card {
  background: #1b1f27;
  padding: 25px;
  border-radius: 15px;
  box-shadow: 0 0 25px rgba(0,255,234,0.2);
  margin: 30px auto;
  max-width: 500px;
  animation: fadeIn 1s ease;
}

.card h2 {
  text-align: center;
  color: #00ffea;
  margin-bottom: 20px;
  font-size: 1.8rem;
  text-shadow: 0 0 8px #00ffea, 0 0 20px #00ffea;
  animation: neonPulse 2s infinite alternate;
}

.card h3 {
  color: #bb00ff;
  margin-bottom: 15px;
  text-align: center;
  font-size: 1.3rem;
  text-shadow: 0 0 8px #bb00ff;
}

.user-form .form-group {
  margin-bottom: 15px;
}

.user-form input,
.user-form select {
  width: 100%;
  padding: 12px;
  border: none;
  border-radius: 10px;
  background: #12151c;
  color: #00ffea;
  font-size: 1rem;
  outline: none;
  box-shadow: inset 0 0 8px rgba(0,255,234,0.4);
  transition: all 0.3s ease;
}

.user-form input:focus,
.user-form select:focus {
  box-shadow: 0 0 12px #00ffea, 0 0 25px #00ffea;
  transform: scale(1.02);
}

.neon-btn {
  width: 100%;
  padding: 12px;
  border: none;
  border-radius: 12px;
  background: linear-gradient(135deg, #00ffea, #bb00ff);
  color: #fff;
  font-size: 1.1rem;
  font-weight: bold;
  cursor: pointer;
  text-shadow: 0 0 5px #fff;
  box-shadow: 0 0 15px rgba(0,255,234,0.6),
              0 0 30px rgba(187,0,255,0.6);
  transition: all 0.3s ease;
}

.neon-btn:hover {
  transform: scale(1.05);
  box-shadow: 0 0 20px #00ffea, 0 0 40px #bb00ff;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-20px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes neonPulse {
  0% { text-shadow: 0 0 5px #00ffea, 0 0 15px #00ffea; }
  100% { text-shadow: 0 0 15px #bb00ff, 0 0 30px #bb00ff; }
}
/* جدول إدارة المستخدمين - Neon Style */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 25px;
  background: #1b1f27;
  border-radius: 15px;
  overflow: hidden;
  box-shadow: 0 0 25px rgba(0,255,234,0.15);
  animation: fadeIn 1s ease;
}

table th, table td {
  padding: 14px 18px;
  text-align: center;
  border-bottom: 1px solid #2c2f38;
  font-size: 1rem;
  transition: all 0.3s ease;
}

table th {
  background: #12151c;
  color: #00ffea;
  font-weight: bold;
  letter-spacing: 0.5px;
  text-shadow: 0 0 6px #00ffea;
}

table tr:nth-child(even) {
  background: #171b22;
}

table tr:hover {
  background: #00ffea;
  color: #000;
  transform: scale(1.01);
  box-shadow: 0 0 15px #00ffea;
}

/* فورم تعديل المستخدم */
table form input[type="text"],
table form select {
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  background: #12151c;
  color: #00ffea;
  font-size: 0.9rem;
  margin: 2px;
  outline: none;
  box-shadow: inset 0 0 6px rgba(0,255,234,0.4);
  transition: all 0.3s ease;
}

table form input[type="text"]:focus,
table form select:focus {
  box-shadow: 0 0 12px #00ffea, 0 0 20px #00ffea;
  transform: scale(1.05);
}

/* أزرار الإجراءات */
table form button,
table a.btn.delete {
  padding: 8px 14px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: bold;
  font-size: 0.85rem;
  margin: 3px;
  text-shadow: 0 0 3px #fff;
  transition: all 0.3s ease;
}

/* زر تعديل */
table form button[name="edit_user"] {
  background: #00ffea;
  color: #000;
  box-shadow: 0 0 8px #00ffea, 0 0 20px #00ffea;
}

table form button[name="edit_user"]:hover {
  transform: scale(1.05);
  box-shadow: 0 0 15px #00ffea, 0 0 35px #00ffea;
}

/* زر حذف */
table a.btn.delete {
  background: #ff3d00;
  color: #fff;
  box-shadow: 0 0 8px #ff3d00, 0 0 20px #ff3d00;
  text-decoration: none;
  display: inline-block;
}

table a.btn.delete:hover {
  transform: scale(1.05);
  box-shadow: 0 0 15px #ff3d00, 0 0 35px #ff3d00;
}
/* زر تسجيل الخروج - Neon Style */
.logout-btn {
  display: inline-block;
  padding: 10px 18px;
  border-radius: 10px;
  background: #ff3d00;
  color: #fff !important;
  font-weight: bold;
  font-size: 1rem;
  text-decoration: none;
  box-shadow: 0 0 8px #ff3d00, 0 0 20px #ff3d00;
  text-shadow: 0 0 3px #fff;
  transition: all 0.3s ease;
  margin-bottom: 20px;
}

.logout-btn:hover {
  background: #ff5722;
  box-shadow: 0 0 15px #ff3d00, 0 0 40px #ff5722;
  transform: scale(1.08);
}
/* Toast Notification */
.toast {
  visibility: hidden;
  min-width: 250px;
  margin-right: 20px;
  background: linear-gradient(135deg, #00ffea, #bb00ff);
  color: #fff;
  text-align: center;
  border-radius: 10px;
  padding: 15px;
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 1000;
  font-size: 1rem;
  font-weight: bold;
  box-shadow: 0 0 15px rgba(0,255,234,0.6), 0 0 30px rgba(187,0,255,0.6);
  opacity: 0;
  transition: opacity 0.5s, transform 0.5s;
}

.toast.show {
  visibility: visible;
  opacity: 1;
  transform: translateY(0);
}



  </style>
</head>
<<audio id="notifySound" src="sounds/رسالة-صافرة.mp3" preload="auto"></audio>
<div id="toast" class="toast">📢 تم استقبال أوردر جديد!</div>

<body>

<h1>📦 الطلبات المسجلة</h1>

<div class="filter-box" style="text-align:center; margin-bottom:20px;">
  <form method="get">
    <label>عرض: </label>
    <select name="status" onchange="this.form.submit()">
      <option value="all" <?= $statusFilter=='all'?'selected':'' ?>>كل الطلبات</option>
      <option value="new" <?= $statusFilter=='new'?'selected':'' ?>>الطلبات الجديدة</option>
      <option value="done" <?= $statusFilter=='done'?'selected':'' ?>>الطلبات المكتملة</option>
    </select>
  </form>
</div>

<table>
  <thead>
    <tr>
      <th>#</th>
      <th>العميل</th>
      <th>الهاتف</th>
      <th>العنوان</th>
      <th>المنتجات</th>
      <th>الإجمالي</th>
      <th>التاريخ</th>
      <th>الحالة</th>
      <th>إجراءات</th>
    </tr>
  </thead>
  <tbody>
    <?php 
    if ($result->num_rows > 0) {
        $i=1;
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>".$i++."</td>";
            echo "<td>".$row['customer_name']."</td>";
            echo "<td>".$row['customer_phone']."</td>";
            echo "<td>".$row['customer_address']."</td>";

            $orderId = $row['id'];
            $itemsResult = $conn->query("SELECT product_name, quantity FROM order_items WHERE order_id = $orderId");
            $itemsList = [];
            if ($itemsResult && $itemsResult->num_rows > 0) {
                while($item = $itemsResult->fetch_assoc()) {
                    $itemsList[] = $item['product_name'] . " (x" . $item['quantity'] . ")";
                }
            }
            echo "<td>".implode(", ", $itemsList)."</td>";

            echo "<td>".$row['total']." LE</td>";
            echo "<td>".$row['created_at']."</td>";
            echo "<td><span class='status ".$row['status']."'>".$row['status']."</span></td>";
            echo "<td>
                    <a href='update_order.php?id=".$row['id']."&status=done'><button class='btn btn-done'>✔ تم</button></a>
                    <a href='delete_order.php?id=".$row['id']."' onclick='return confirm(\"هل أنت متأكد؟\")'><button class='btn btn-delete'>🗑 حذف</button></a>
                    <a href='print_invoice.php?id=".$row['id']."'><button class='btn btn-print'>🖨️ فاتورة</button></a>
                  </td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='9'>لا توجد طلبات</td></tr>";
    }
    ?>
  </tbody>
</table>
<?php if($role === 'admin'): ?>
<div class="card">
  <h2>👥 إدارة المستخدمين</h2>
  <form method="POST" class="user-form">
      <h3>➕ إضافة مستخدم جديد</h3>
      <div class="form-group">
        <input type="text" name="username" placeholder="اسم المستخدم" required>
      </div>
      <div class="form-group">
        <input type="password" name="password" placeholder="كلمة المرور" required>
      </div>
      <div class="form-group">
        <select name="role" required>
            <option value="">اختر الصلاحية</option>
            <option value="admin">Admin</option>
            <option value="manager">Manager</option>
        </select>
      </div>
      <button type="submit" name="add_user" class="btn neon-btn">إضافة مستخدم</button>
  </form>
</div>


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
<a href="orders.php?delete_user=<?= urlencode($uname) ?>" class="btn delete" onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑 حذف</a>

            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>

</body>
<script>
function showToast(message) {
  let toast = document.getElementById("toast");
  toast.textContent = message;
  toast.classList.add("show");
  setTimeout(() => {
    toast.classList.remove("show");
  }, 5000);
}

function checkNewOrders() {
  fetch("check_new_order.php")
    .then(response => response.json())
    .then(data => {
      if (data.newOrder) {
        let sound = document.getElementById("notifySound");
        sound.play().catch(err => console.log("⚠️ الصوت محجوب:", err));
        showToast("📢 تم استقبال أوردر جديد!");
      }
    })
    .catch(err => console.error("خطأ:", err));
}

// ✅ السماح بالصوت بعد أول كليك فقط
document.body.addEventListener("click", function enableSound() {
  let sound = document.getElementById("notifySound");
  sound.play().catch(() => {}); // محاولة تشغيل عشان المتصفح يسمح
  sound.pause(); // نوقفه فورًا
  sound.currentTime = 0; // يرجع لأول الصوت
  document.body.removeEventListener("click", enableSound);
});

// يتشيك كل 10 ثواني
setInterval(checkNewOrders, 10000);
</script>
</html>
<?php $conn->close(); ?>   

