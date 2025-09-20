<?php
session_start();
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uname = trim($_POST['username']);
    $pass  = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
    $stmt->bind_param("s", $uname);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // التحقق من كلمة المرور
        if (password_verify($pass, $row['password'])) {
            $_SESSION['admin'] = $row['username'];
            $_SESSION['admin_name'] = $row['username'];
            $_SESSION['role'] = $row['role']; // حفظ الدور (admin/manager)

            header("Location: orders.php");
            exit;
        } else {
            $error = "❌ كلمة المرور غير صحيحة";
        }
    } else {
        $error = "❌ اسم المستخدم غير موجود";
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
    body {
      margin: 0;
      padding: 0;
      font-family: 'Cairo', sans-serif;
      background: linear-gradient(135deg, #0d1117, #1a1f2c, #12151c);
      color: #fff;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
    }

    /* خلفية متحركة */
    body::before {
      content: "";
      position: absolute;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(0,255,234,0.2), transparent 70%),
                  radial-gradient(circle, rgba(187,0,255,0.2), transparent 70%);
      background-size: 50% 50%;
      animation: bgMove 8s linear infinite alternate;
      z-index: 0;
    }

    @keyframes bgMove {
      from { transform: translate(0, 0); }
      to { transform: translate(-20%, -20%); }
    }

    .login-box {
      position: relative;
      background: rgba(18, 21, 28, 0.95);
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 0 25px rgba(0, 255, 234, 0.3),
                  0 0 50px rgba(187, 0, 255, 0.2);
      width: 350px;
      z-index: 1;
      animation: fadeIn 1.2s ease;
    }

    .login-box h2 {
      text-align: center;
      color: #00ffea;
      margin-bottom: 25px;
      font-size: 1.8rem;
      text-shadow: 0 0 10px #00ffea, 0 0 20px #00ffea;
      animation: neonGlow 1.5s infinite alternate;
    }

    @keyframes neonGlow {
      0% { text-shadow: 0 0 8px #00ffea, 0 0 20px #00ffea; }
      100% { text-shadow: 0 0 20px #bb00ff, 0 0 40px #bb00ff; }
    }

    .login-box label {
      font-weight: bold;
      color: #cfd8dc;
      display: block;
      margin-bottom: 5px;
    }

    .login-box input {
      width: 100%;
      padding: 12px;
      margin-bottom: 20px;
      border: none;
      border-radius: 10px;
      background: #1b1f27;
      color: #00ffea;
      font-size: 1rem;
      outline: none;
      box-shadow: inset 0 0 8px rgba(0,255,234,0.4);
      transition: all 0.3s ease;
    }

    .login-box input:focus {
      box-shadow: 0 0 12px #00ffea, 0 0 25px #00ffea;
      transform: scale(1.02);
    }

    .login-box button {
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

    .login-box button:hover {
      transform: scale(1.05);
      box-shadow: 0 0 20px #00ffea, 0 0 40px #bb00ff;
    }

    .error {
      color: #ff3d00;
      text-align: center;
      margin-bottom: 15px;
      font-weight: bold;
      text-shadow: 0 0 8px #ff3d00;
      animation: shake 0.3s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes shake {
      0% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      50% { transform: translateX(5px); }
      75% { transform: translateX(-5px); }
      100% { transform: translateX(0); }
    }
  </style>
</head>
<body>
  <div class="login-box">
    <h2>تسجيل الدخول</h2>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
      <label>اسم المستخدم</label>
      <input type="text" name="username" required>

      <label>كلمة المرور</label>
      <input type="password" name="password" required>

      <button type="submit">🚀 دخول</button>
    </form>
  </div>
</body>
</html>
