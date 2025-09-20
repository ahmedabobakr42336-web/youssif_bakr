<?php
session_start();
require 'db.php';
// ---------- التحقق إذا المستخدم مسجل دخول ----------
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin.php");
    exit;
}

// ---------- تسجيل الدخول ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // استعلام للبحث عن المستخدم
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_name'] = $user['username'];
        $_SESSION['admin_role'] = $user['role'];
        header("Location: admin.php");
        exit;
    } else {
        $error = "❌ اسم المستخدم أو كلمة المرور غير صحيحة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل الدخول</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Cairo', sans-serif; }
body { background: linear-gradient(135deg, #f1e8d9, #d6c1a3); height: 100vh; display:flex; justify-content:center; align-items:center; overflow:hidden; position: relative; animation: fadeIn 1.2s ease; }
@keyframes fadeIn { from{opacity:0;} to{opacity:1;} }
body::before { content:''; position:absolute; top:0; left:0; width:100%; height:100%; background: radial-gradient(circle at 20% 30%, rgba(107,142,35,0.25), transparent 40%), radial-gradient(circle at 80% 70%, rgba(193,154,107,0.2), transparent 40%); z-index:-1; animation: bgMove 14s infinite alternate ease-in-out; }
@keyframes bgMove { from { background-position:0 0,0 0; } to { background-position:200px 200px, -200px -200px; } }
.login-box { background: rgba(255,255,255,0.97); padding: 40px 30px; border-radius: 18px; width: 380px; text-align:center; box-shadow: 0 15px 35px rgba(0,0,0,0.2); animation: slideUp 1s ease forwards; border:2px solid #c2a97f; }
@keyframes slideUp { from { transform:translateY(50px) scale(0.95); opacity:0;} to { transform:translateY(0) scale(1); opacity:1;} }
.login-box h2 { margin-bottom: 25px; font-size: 26px; color: #5f4b32; font-weight:bold; position: relative; }
.login-box h2::after { content:'🌿'; display:block; font-size:24px; margin-top:8px; color:#6b8e23; animation: leafSwing 3s infinite ease-in-out; }
@keyframes leafSwing { 0%,100% { transform: rotate(0deg);} 50% { transform: rotate(10deg);} }
input { width:100%; padding:12px 15px; margin:15px 0; border:1px solid #c2a97f; border-radius:10px; transition: all 0.3s ease; font-size:16px; background:#fffefc; }
input:focus { border-color:#6b8e23; box-shadow:0 0 10px rgba(107,142,35,0.3); outline:none; }
button { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg, #6b8e23, #a3c76e); color:#fff; font-size:18px; font-weight:bold; cursor:pointer; margin-top:10px; transition: all 0.35s ease; }
button:hover { background:linear-gradient(135deg, #56751c, #89ad52); transform: translateY(-3px) scale(1.02); box-shadow:0 8px 20px rgba(0,0,0,0.25); }
.error { color:#b33c2f; margin-top:15px; font-weight:bold; animation: shake 0.5s; }
@keyframes shake { 0%,100% { transform:translateX(0);} 20%,60% { transform:translateX(-8px);} 40%,80% { transform:translateX(8px);} }
</style>
</head>
<body>
<div class="login-box">
    <h2>🔑 تسجيل الدخول</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="👤 اسم المستخدم" required>
        <input type="password" name="password" placeholder="🔒 كلمة المرور" required>
        <button type="submit">دخول</button>
        <?php if (!empty($error)): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>
    </form>
</div>
</body>
</html>
